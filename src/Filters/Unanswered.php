<?php

declare(strict_types=1);

namespace Waterhole\Filters;

use Illuminate\Database\Eloquent\Builder;
use Waterhole\Models\Channel;
use Waterhole\Models\Post;

/**
 * A filter that shows unanswered posts, ordered by newest first.
 *
 * @extends Filter<Post>
 */
class Unanswered extends Filter
{
    public function label(): string
    {
        return __('waterhole::forum.filter-unanswered');
    }

    public function availableFor(?Channel $channel = null): bool
    {
        return !$channel || $channel->answerable;
    }

    public function apply(Builder $query): void
    {
        $query
            ->whereRelation('channel', 'answerable', true)
            ->whereNull('posts.answer_id')
            ->latest('posts.created_at');
    }
}
