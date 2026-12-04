<?php

declare(strict_types=1);

namespace Waterhole\Search;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Waterhole\Models\Comment;
use Waterhole\Models\Post;

use function Waterhole\like_sql;

class LikeSearchEngine extends DatabaseSearchEngine
{
    protected function matching(string $q, array $in): Builder
    {
        return Post::where(function (Builder $query) use ($q, $in) {
            if (in_array('title', $in)) {
                $query->orWhereRaw(...like_sql($query, 'posts.title', $q, '%', '%'));
            }
            if (in_array('body', $in)) {
                $query->orWhereRaw(...like_sql($query, 'posts.body', $q, '%', '%'));
            }
            if (in_array('comments', $in)) {
                $query->orWhereHas('comments', fn(Builder $query) => $query->whereRaw(...like_sql(
                    $query,
                    'comments.body',
                    $q,
                    '%',
                    '%',
                )));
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
                    ->whereRaw(...like_sql($query, 'comments.body', $q, '%', '%'))
                    ->oldest('comments.id')
                    ->limit(1),
                'comment_body',
            );
        }

        return $query->toBase();
    }
}
