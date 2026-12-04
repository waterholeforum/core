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
        return Post::where(function (Builder $query) use ($q, $in) {
            if (in_array('title', $in)) {
                $query->orWhere(fn($query) => $this->whereContains($query, 'posts.title', $q));
            }
            if (in_array('body', $in)) {
                $query->orWhere(fn($query) => $this->whereContains($query, 'posts.body', $q));
            }
            if (in_array('comments', $in)) {
                $query->orWhereHas('comments', fn(Builder $query) => $this->whereContains(
                    $query,
                    'comments.body',
                    $q,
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
                    ->where(fn(Builder $query) => $this->whereContains($query, 'comments.body', $q))
                    ->oldest('comments.id')
                    ->limit(1),
                'comment_body',
            );
        }

        return $query->toBase();
    }

    /**
     * Match rows where the column contains the search query literally.
     */
    private function whereContains(Builder $query, string $column, string $q): Builder
    {
        // LIKE is case-sensitive on PostgreSQL, unlike MySQL and SQLite.
        $operator = $this->isPgsql() ? 'ilike' : 'like';

        // Escape wildcards so they match literally. SQLite has no default
        // escape character, so specify one that is portable.
        $pattern = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';

        return $query->whereRaw(
            $query->getGrammar()->wrap($column) . " $operator ? escape '!'",
            [$pattern],
        );
    }
}
