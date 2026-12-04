<?php

namespace Waterhole\Search;

use Exception;
use Waterhole\Models\Channel;
use Waterhole\Models\Comment;
use Waterhole\Models\Post;

use function Waterhole\remove_formatting;

class FullTextSearchEngine implements EngineInterface
{
    public function search(
        string $q,
        int $limit,
        int $offset = 0,
        ?string $sort = null,
        array $channelIds = [],
        array $in = ['title', 'body', 'comments'],
    ): Results {
        // Build a query that finds posts that match the search query, or that
        // contain comments that match the search query. This will form the
        // basis of both the search results, and the channel hit breakdown.
        $query = Post::where(function ($query) use ($in, $q) {
            if (in_array('title', $in)) {
                $query->orWhereFullText('posts.title', $q);
            }
            if (in_array('body', $in)) {
                $query->orWhereFullText('posts.body', $q);
            }
            if (in_array('comments', $in)) {
                $query->orWhereFullText('comments.body', $q);
            }
        });

        // Only join comments that are visible to the user, so that hidden
        // comments can't be found or shown as snippets.
        if (in_array('comments', $in)) {
            $query->leftJoin('comments', fn($join) => $join->on(
                'comments.post_id',
                '=',
                'posts.id',
            )->whereIn('comments.id', Comment::select('comments.id')));
        }

        // Get a breakdown of each channel and how many hits were found within
        // them. Even if we're filtering by certain channels, we still report
        // the number of hits in all channels so that they can be displayed
        // in the sidebar.
        $connection = $query->getConnection();
        $grammar = $query->getGrammar();
        $isPgsql = $connection->getDriverName() === 'pgsql';

        $channels = Channel::query()
            ->select('id')
            ->selectSub(
                $query
                    ->clone()
                    ->selectRaw('count(distinct ' . $grammar->wrap('posts.id') . ')')
                    ->whereColumn('posts.channel_id', 'channels.id'),
                'hits',
            )
            ->get();

        // Rather than running an additional COUNT query to get the total number
        // of search results, we can sum together the channel breakdown numbers.
        if ($channelIds) {
            $query->whereIn('channel_id', $channelIds);
            $total = $channels->find($channelIds)->sum('hits');
        } else {
            $total = $channels->sum('hits');
        }

        // Now it's time to set up the query to actually get the search result
        // information we need. We will wrap a final "outer" query around this
        // to ensure that we only get one result per post, even if it contains
        // multiple relevant comments inside.
        $query->select([
            'posts.id as post_id',
            'posts.title',
            'posts.body as post_body',
            'posts.created_at',
            'posts.score',
        ]);
        $score = [];

        if (in_array('title', $in)) {
            $score[] = 'tscore';
            $sql = $this->getScoreSql($isPgsql, $grammar->wrap('posts.title'));
            $query->selectRaw("$sql * 10 as tscore", [$q]);
        }

        if (in_array('body', $in)) {
            $score[] = 'pscore';
            $sql = $this->getScoreSql($isPgsql, $grammar->wrap('posts.body'));
            $query->selectRaw("$sql as pscore", [$q]);
        }

        if (in_array('comments', $in)) {
            $score[] = 'cscore';
            $sql = $this->getScoreSql($isPgsql, $grammar->wrap('comments.body'));
            $query
                ->addSelect('comments.id as comment_id')
                ->addSelect('comments.body as comment_body')
                ->selectRaw(
                    'ROW_NUMBER() OVER (PARTITION BY '
                    . $grammar->wrap('posts.id')
                    . " ORDER BY $sql DESC) as r",
                    [$q],
                )
                // Posts without comments have a NULL score from the left join,
                // which would otherwise sort first on PostgreSQL.
                ->selectRaw("COALESCE($sql, 0) as cscore", [$q]);
        } else {
            $query->selectRaw('1 as r');
        }

        // Sort in the outer query, where the score aliases are real columns
        // that can be combined in an expression on every database.
        $results = $connection->table($query, 'p')->where('r', 1);

        switch ($sort) {
            case 'latest':
                $results->orderByDesc('created_at');
                break;

            case 'top':
                $results->orderByDesc('score');
                break;

            default:
                if ($score) {
                    $results->orderByRaw(implode(' + ', $score) . ' desc');
                }
        }

        // Break ties so that pagination is stable.
        $results->orderByDesc('post_id');

        // Finally we get the query results and map them into Hit instances.
        // For each hit we highlight the relevant words and truncate the body
        // to the most relevant part.
        $highlighter = new Highlighter($q);

        $hits = $results
            ->take($limit)
            ->skip($offset)
            ->get()
            ->map(function ($row) use ($highlighter) {
                $title = $highlighter->highlight($row->title);

                try {
                    $body = $highlighter->highlight($highlighter->truncate(remove_formatting(
                        ($row->cscore ?? 0) > ($row->pscore ?? 0)
                            ? $row->comment_body
                            : $row->post_body,
                    )));
                } catch (Exception) {
                    $body = '';
                }

                return new Hit($row->post_id, $title, $body);
            });

        if (!$isPgsql && $this->containsShortWords($q)) {
            $error = __('waterhole::forum.search-keywords-too-short-message');
        }

        return new Results(
            hits: $hits->all(),
            total: $total,
            exhaustiveTotal: true,
            channelHits: $channels->pluck('hits', 'id')->toArray(),
            error: $error ?? null,
        );
    }

    private function containsShortWords(string $q): bool
    {
        preg_match_all('/\w+/', $q, $matches);

        return collect($matches[0])->some(fn($word) => strlen($word) < 3);
    }

    private function getScoreSql(bool $isPgsql, string $column): string
    {
        if ($isPgsql) {
            $dictionary = match (config('app.locale')) {
                'es' => 'spanish',
                'fr' => 'french',
                'de' => 'german',
                'it' => 'italian',
                'pt', 'pt-br' => 'portuguese',
                'nl' => 'dutch',
                'ru' => 'russian',
                default => 'english',
            };

            return "ts_rank(to_tsvector('$dictionary', $column), plainto_tsquery('$dictionary', ?))";
        }

        return "MATCH ($column) AGAINST (?)";
    }
}
