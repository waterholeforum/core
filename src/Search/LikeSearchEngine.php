<?php

declare(strict_types=1);

namespace Waterhole\Search;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Waterhole\Models\Comment;
use Waterhole\Models\Post;

use function Waterhole\like_sql;

/**
 * A fallback for databases without full-text search, such as SQLite. Each
 * word adds unindexed LIKE clauses, so prefer `FullTextSearchEngine` on
 * MySQL and PostgreSQL.
 */
class LikeSearchEngine extends DatabaseSearchEngine
{
    protected function matching(string $q, array $in): Builder
    {
        $terms = $this->terms($q);

        return Post::where(function (Builder $query) use ($terms, $in) {
            foreach ($terms as $term) {
                foreach (array_intersect(['title', 'body'], $in) as $column) {
                    $query->orWhereRaw(...like_sql($query, "posts.$column", $term, '%', '%'));
                }
            }

            if (in_array('comments', $in)) {
                $query->orWhereHas('comments', fn(Builder $query) => $this->matchingComments(
                    $query,
                    $terms,
                ));
            }
        });
    }

    protected function rows(Builder $query, string $q, array $in): QueryBuilder
    {
        $terms = $this->terms($q);

        // Score each post by how many of the words it matches.
        $scores = ['0'];
        $bindings = [];
        $weights = array_intersect_key([
            'title' => self::TITLE_WEIGHT,
            'body' => 1,
        ], array_flip($in));

        foreach ($terms as $term) {
            foreach ($weights as $column => $weight) {
                [$sql, $binding] = like_sql($query, "posts.$column", $term, '%', '%');
                $scores[] = "(case when $sql then $weight else 0 end)";
                array_push($bindings, ...$binding);
            }
        }

        $query->selectRaw('(' . implode(' + ', $scores) . ') as relevance', $bindings);

        // Show the first matching comment as the excerpt.
        if (in_array('comments', $in)) {
            $query->selectSub(
                $this
                    ->matchingComments(Comment::select('body'), $terms)
                    ->whereColumn('comments.post_id', 'posts.id')
                    ->oldest('comments.id')
                    ->limit(1),
                'comment_body',
            );
        }

        return $query->toBase();
    }

    protected function relevance(): ?string
    {
        return 'relevance';
    }

    /**
     * Split the query into the unique words to match, without surrounding
     * sentence punctuation. Like MySQL's full-text search, ignore words
     * shorter than three characters, unless there are no others.
     *
     * @return string[]
     */
    private function terms(string $q): array
    {
        $words = preg_split('/\s+/', $q, -1, PREG_SPLIT_NO_EMPTY);

        // Fall back to the words as typed if they're only punctuation.
        $terms = array_filter(
            array_map(fn($word) => trim($word, '.,:;!?()[]{}"\''), $words),
            fn($term) => $term !== '',
        ) ?: $words;

        // LIKE ignores case, so the duplicate check should too.
        $terms = array_intersect_key($terms, array_unique(array_map('mb_strtolower', $terms)));

        // Each term adds several LIKE clauses, so only use the first few.
        return array_slice(
            array_filter($terms, fn($term) => mb_strlen($term) >= 3) ?: $terms,
            0,
            10,
        );
    }

    /**
     * @param Builder<Comment> $query
     * @return Builder<Comment>
     */
    private function matchingComments(Builder $query, array $terms): Builder
    {
        return $query
            ->withoutGlobalScope('visible')
            ->searchable()
            ->where(function (Builder $query) use ($terms) {
                foreach ($terms as $term) {
                    $query->orWhereRaw(...like_sql($query, 'comments.body', $term, '%', '%'));
                }
            });
    }
}
