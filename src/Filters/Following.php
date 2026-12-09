<?php

declare(strict_types=1);

namespace Waterhole\Filters;

use Illuminate\Database\Eloquent\Builder;
use Waterhole\Models\Post;

/**
 * A filter that shows items that the user is following, with the most recently
 * followed at the top.
 *
 * @extends Filter<Post>
 */
class Following extends Filter
{
    public bool $isSystem = true;
    public ?string $icon = 'tabler-bell';

    public function label(): string
    {
        return __('waterhole::forum.filter-following');
    }

    public function apply(Builder $query): void
    {
        $query
            ->following()
            ->leftJoinRelation('userState')
            ->addSelect('post_user.followed_at')
            ->latest('followed_at');
    }
}
