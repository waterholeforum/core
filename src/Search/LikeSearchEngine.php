<?php

namespace Waterhole\Search;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Waterhole\Models\Comment;
use Waterhole\Models\Post;

class LikeSearchEngine extends DatabaseSearchEngine
{
    protected function matching(string $q, array $in): Builder
    {
        // LIKE is case-sensitive on PostgreSQL, unlike MySQL and SQLite.
        $like = $this->isPgsql() ? 'ilike' : 'like';

        return Post::where(function (Builder $query) use ($q, $in, $like) {
            if (in_array('title', $in)) {
                $query->orWhere('posts.title', $like, "%$q%");
            }
            if (in_array('body', $in)) {
                $query->orWhere('posts.body', $like, "%$q%");
            }
            if (in_array('comments', $in)) {
                $query->orWhereHas('comments', fn($query) => $query->where(
                    'comments.body',
                    $like,
                    "%$q%",
                ));
            }
        });
    }

    protected function rows(Builder $query, string $q, array $in): QueryBuilder
    {
        // Show the first matching comment as the excerpt.
        if (in_array('comments', $in)) {
            $query->selectSub(
                Comment::select('body')
                    ->whereColumn('comments.post_id', 'posts.id')
                    ->where('comments.body', $this->isPgsql() ? 'ilike' : 'like', "%$q%")
                    ->oldest('comments.id')
                    ->limit(1),
                'comment_body',
            );
        }

        return $query->toBase();
    }
}
