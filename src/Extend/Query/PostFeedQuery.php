<?php

declare(strict_types=1);

namespace Waterhole\Extend\Query;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Waterhole\Extend\Support\Set;
use Waterhole\Models\Post;

/**
 * Base post feed query callbacks.
 *
 * Use this extender to eager load relations or constrain feed results globally.
 *
 * @extends Set<Closure(Builder<Post>): void>
 */
class PostFeedQuery extends Set
{
    public function __construct()
    {
        $this->add(function ($query) {
            $query->with([
                'user.groups',
                'channel.postsReactionSet.reactionTypes',
                'lastComment.user',
                'tags',
                'reactionCounts',
            ]);

            if (Auth::check()) {
                $query->with([
                    'userState',
                    'channel.userState',
                    'bookmark',
                ])->withUnreadCommentsCount();
            }
        });
    }

    /**
     * Apply the callbacks to a post query.
     *
     * @param Builder<Post> $query
     * @return Builder<Post>
     */
    public function apply(Builder $query): Builder
    {
        foreach ($this->values() as $scope) {
            $scope($query);
        }

        return $query;
    }
}
