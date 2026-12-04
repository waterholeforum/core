<?php

namespace Waterhole\Search;

use Waterhole\Models\Channel;
use Waterhole\Models\Comment;
use Waterhole\Models\Post;

use function Waterhole\remove_formatting;

class LikeSearchEngine implements EngineInterface
{
    public function search(
        string $q,
        int $limit,
        int $offset = 0,
        ?string $sort = null,
        array $channelIds = [],
        array $in = ['title', 'body', 'comments'],
    ): Results {
        // LIKE is case-sensitive on PostgreSQL, unlike MySQL and SQLite.
        $like = (new Post())->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $matchingComments = fn($query) => $query->where('comments.body', $like, "%$q%");

        $query = Post::query()->where(function ($query) use ($in, $q, $like, $matchingComments) {
            if (in_array('title', $in, true)) {
                $query->orWhere('posts.title', $like, "%$q%");
            }
            if (in_array('body', $in, true)) {
                $query->orWhere('posts.body', $like, "%$q%");
            }
            if (in_array('comments', $in, true)) {
                $query->orWhereHas('comments', $matchingComments);
            }
        });

        $channels = Channel::query()
            ->select('id')
            ->selectSub(
                $query
                    ->clone()
                    ->selectRaw('count(*)')
                    ->whereColumn('posts.channel_id', 'channels.id'),
                'hits',
            )
            ->get();

        if ($channelIds) {
            $query->whereIn('channel_id', $channelIds);
            $total = $channels->find($channelIds)->sum('hits');
        } else {
            $total = $channels->sum('hits');
        }

        $query
            ->orderByDesc($sort === 'top' ? 'posts.score' : 'posts.created_at')
            ->orderByDesc('posts.id')
            ->select(['posts.id as post_id', 'posts.title', 'posts.body as post_body']);

        if (in_array('comments', $in, true)) {
            $query->selectSub(
                Comment::select('body')
                    ->whereColumn('comments.post_id', 'posts.id')
                    ->where($matchingComments)
                    ->oldest('comments.id')
                    ->limit(1),
                'comment_body',
            );
        } else {
            $query->selectRaw('null as comment_body');
        }

        $rows = $query->take($limit)->skip($offset)->get();

        $highlighter = new Highlighter($q);

        $hits = $rows->map(
            fn($row) => new Hit(
                $row->post_id,
                $highlighter->highlight($row->title ?? ''),
                $highlighter->highlight($highlighter->truncate(remove_formatting(
                    $row->comment_body ?? $row->post_body ?? '',
                ))),
            ),
        )->all();

        return new Results(
            hits: $hits,
            total: $total,
            exhaustiveTotal: true,
            channelHits: $channels->pluck('hits', 'id')->toArray(),
        );
    }
}
