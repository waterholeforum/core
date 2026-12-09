<?php

declare(strict_types=1);

namespace Waterhole\Search;

use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Waterhole\Models\Channel;
use Waterhole\Models\Post;

use function Waterhole\remove_formatting;

/**
 * Base class for search engines that query posts directly in the database.
 */
abstract class DatabaseSearchEngine implements EngineInterface
{
    protected const TITLE_WEIGHT = 10;

    /**
     * Build a query for the posts that match the search query.
     *
     * @return Builder<Post>
     */
    abstract protected function matching(string $q, array $in): Builder;

    /**
     * Add any engine-specific columns to the matching query, which already
     * selects `post_id`, `title`, `post_body`, `created_at`, and `score`, and
     * return a query for one row per post. Rows may include a `comment_body`.
     */
    abstract protected function rows(Builder $query, string $q, array $in): QueryBuilder;

    /**
     * An SQL expression to sort rows by relevance, if the engine scores them.
     */
    protected function relevance(): ?string
    {
        return null;
    }

    /**
     * Choose the text to show as a row's excerpt.
     */
    protected function excerpt(object $row): ?string
    {
        return $row->comment_body ?? $row->post_body;
    }

    /**
     * An error message to show alongside the results.
     */
    protected function error(string $q): ?string
    {
        return null;
    }

    protected function isPgsql(): bool
    {
        return (new Post())->getConnection()->getDriverName() === 'pgsql';
    }

    public function search(
        string $q,
        int $limit,
        int $offset = 0,
        ?string $sort = null,
        array $channelIds = [],
        array $in = ['title', 'body', 'comments'],
        bool $counts = true,
    ): Results {
        // Search the same content regardless of who is searching, like an
        // external index would. Callers limit results to the channels the
        // user can see, and apply any other visibility rules afterwards.
        $query = $this->matching($q, $in)->withoutGlobalScope('visible')->searchable();

        // Get a breakdown of each channel and how many hits were found within
        // them. Even if we're filtering by certain channels, we still report
        // the number of hits in all channels so that they can be displayed
        // in the sidebar. Like the hits, these ignore who is searching.
        $channels = $counts
            ? Channel::withoutGlobalScope('visible')
                ->select('id')
                ->selectSub(
                    $query
                        ->clone()
                        // Joins can return a post more than once.
                        ->selectRaw(
                            $query->getQuery()->joins
                                ? 'count(distinct ' . $query->getGrammar()->wrap('posts.id') . ')'
                                : 'count(*)',
                        )
                        ->whereColumn('posts.channel_id', 'channels.id'),
                    'hits',
                )
                ->get()
            : null;

        if ($channelIds) {
            $query->whereIntegerInRaw('posts.channel_id', $channelIds);
        }

        $rows = $this->rows(
            $query->select([
                'posts.id as post_id',
                'posts.title',
                'posts.body as post_body',
                'posts.created_at',
                'posts.score',
            ]),
            $q,
            $in,
        );
        $relevance = $this->relevance();

        if ($sort === 'top') {
            $rows->orderByDesc('score');
        } elseif ($sort === 'latest' || !$relevance) {
            $rows->orderByDesc('created_at');
        } else {
            $rows->orderByRaw("$relevance desc");
        }

        // Break ties so that pagination is stable.
        $rows->orderByDesc('post_id');

        $highlighter = new Highlighter($q);

        $hits = $rows
            ->take($limit)
            ->skip($offset)
            ->get()
            ->map(function ($row) use ($highlighter) {
                try {
                    $body = $highlighter->highlight($highlighter->truncate(remove_formatting(
                        $this->excerpt($row) ?? '',
                    )));
                } catch (Exception) {
                    $body = '';
                }

                return new Hit($row->post_id, $highlighter->highlight($row->title ?? ''), $body);
            });

        return new Results(
            hits: $hits->all(),
            // Rather than running an additional COUNT query to get the total number
            // of search results, we can sum together the channel breakdown numbers.
            total: ($channelIds ? $channels?->find($channelIds) : $channels)?->sum('hits'),
            exhaustiveTotal: $counts,
            channelHits: $channels?->pluck('hits', 'id')->all() ?? [],
            error: $this->error($q),
        );
    }
}
