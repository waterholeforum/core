<?php

declare(strict_types=1);

namespace Waterhole\Search;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Waterhole\Extend\Query\PostFeedQuery;
use Waterhole\Models\Channel;
use Waterhole\Models\Post;

class Searcher
{
    public function __construct(
        protected EngineInterface $engine,
    ) {}

    public function search(
        string $q,
        int $limit,
        int $offset = 0,
        ?string $sort = null,
        array $channelIds = [],
        array $in = ['title', 'body', 'comments'],
        bool $counts = true,
    ): Results {
        // Every engine can filter by channel ID, so apply channel permissions
        // before the engine counts and paginates matches.
        if (!is_null($permitted = Channel::allPermitted(Auth::user()))) {
            $channelIds = $channelIds
                ? array_values(array_intersect($channelIds, $permitted))
                : $permitted;

            if (!$channelIds) {
                return new Results(hits: [], total: 0, exhaustiveTotal: true);
            }
        }

        $results = $this->engine->search(
            q: $q,
            limit: $limit,
            offset: $offset,
            sort: $sort,
            channelIds: $channelIds,
            in: $in,
            counts: $counts,
        );

        if (!is_null($permitted)) {
            $results->channelHits = Arr::only($results->channelHits, $permitted);
        }

        // Engines can't apply visibility rules beyond channels (see EngineInterface).
        $postsById = resolve(PostFeedQuery::class)
            ->apply(Post::searchable()->whereIn('id', collect($results->hits)->map->postId))
            ->get()
            ->keyBy('id');

        foreach ($results->hits as $k => $hit) {
            if ($hit->post = $postsById[$hit->postId] ?? null) {
                $hit->post->title = $hit->title;
            } else {
                unset($results->hits[$k]);
            }
        }

        return $results;
    }
}
