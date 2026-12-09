<?php

declare(strict_types=1);

namespace Waterhole\Search;

interface EngineInterface
{
    /**
     * Search posts, and their comments, in the `searchable()` scope.
     *
     * Results must be the same regardless of who is searching, as with an
     * external index. `Searcher` limits `channelIds` to the channels the user
     * can see and applies other visibility rules when it loads the posts, so
     * matches hidden by those rules still count towards `total` and
     * `channelHits` and can leave a page short. `channelHits` covers all
     * channels with a match, even when `channelIds` is given. Engines may
     * skip computing `total` and `channelHits` when `$counts` is false.
     */
    public function search(
        string $q,
        int $limit,
        int $offset = 0,
        ?string $sort = null,
        array $channelIds = [],
        array $in = ['title', 'body', 'comments'],
        bool $counts = true,
    ): Results;
}
