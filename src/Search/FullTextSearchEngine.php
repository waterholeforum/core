<?php

declare(strict_types=1);

namespace Waterhole\Search;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Waterhole\Models\Comment;
use Waterhole\Models\Post;

class FullTextSearchEngine extends DatabaseSearchEngine
{
    // Let PostgreSQL parse compound terms like email addresses as it does
    // when indexing. Change only the AND operators it inserts to OR so
    // matching and ranking consider posts containing any of the terms.
    private const PG_QUERY = "replace(plainto_tsquery('english', ?)::text, ' & ', ' | ')::tsquery";

    protected function matching(string $q, array $in): Builder
    {
        $query = Post::where(function (Builder $query) use ($in, $q) {
            $columns = [
                'title' => 'posts.title',
                'body' => 'posts.body',
                'comments' => 'comments.body',
            ];

            foreach ($columns as $field => $column) {
                if (!in_array($field, $in)) {
                    continue;
                }

                if ($this->isPgsql()) {
                    $column = $query->getGrammar()->wrap($column);
                    $query->orWhereRaw(
                        "to_tsvector('english', $column) @@ " . self::PG_QUERY,
                        [$q],
                    );
                } else {
                    $query->orWhereFullText($column, $q);
                }
            }
        });

        // Only join searchable comments, so that hidden comments can't be found
        // or shown as snippets.
        if (in_array('comments', $in)) {
            $query->leftJoin('comments', fn($join) => $join->on(
                'comments.post_id',
                '=',
                'posts.id',
            )->whereIn(
                'comments.id',
                Comment::withoutGlobalScope('visible')->select('comments.id')->searchable(),
            ));
        }

        return $query;
    }

    protected function rows(Builder $query, string $q, array $in): QueryBuilder
    {
        $grammar = $query->getGrammar();

        if (in_array('title', $in)) {
            $sql = $this->scoreSql($grammar->wrap('posts.title'));
            $query->selectRaw("$sql * 10 as tscore", [$q]);
        } else {
            $query->selectRaw('0 as tscore');
        }

        if (in_array('body', $in)) {
            $sql = $this->scoreSql($grammar->wrap('posts.body'));
            $query->selectRaw("$sql as pscore", [$q]);
        } else {
            $query->selectRaw('0 as pscore');
        }

        // Number each post's comments from most to least relevant, so that the
        // outer query can keep only the most relevant one.
        if (in_array('comments', $in)) {
            $sql = $this->scoreSql($grammar->wrap('comments.body'));
            $postId = $grammar->wrap('posts.id');
            $commentId = $grammar->wrap('comments.id');
            $query
                ->addSelect('comments.body as comment_body')
                ->selectRaw(
                    "ROW_NUMBER() OVER (PARTITION BY $postId ORDER BY $sql DESC, $commentId) as r",
                    [$q],
                )
                ->selectRaw("$sql as cscore", [$q]);
        } else {
            $query->selectRaw('0 as cscore')->selectRaw('1 as r');
        }

        // Sort in the outer query, where the score aliases are real columns
        // that can be combined in an expression on every database.
        return $query->getConnection()->table($query->toBase(), 'p')->where('r', 1);
    }

    protected function relevance(): ?string
    {
        return 'tscore + pscore + cscore';
    }

    protected function excerpt(object $row): ?string
    {
        return $row->cscore > $row->pscore ? $row->comment_body : $row->post_body;
    }

    protected function error(string $q): ?string
    {
        // PostgreSQL has no minimum word length.
        if ($this->isPgsql()) {
            return null;
        }

        preg_match_all('/\w+/', $q, $matches);

        if (collect($matches[0])->some(fn($word) => strlen($word) < 3)) {
            return __('waterhole::forum.search-keywords-too-short-message');
        }

        return null;
    }

    private function scoreSql(string $column): string
    {
        if (!$this->isPgsql()) {
            return "MATCH ($column) AGAINST (?)";
        }

        // Use the same English dictionary as Laravel's full-text indexes and queries.
        // Untitled posts and the left join's missing comments score NULL,
        // which would otherwise sort first on PostgreSQL.
        return "COALESCE(ts_rank(to_tsvector('english', $column), " . self::PG_QUERY . '), 0)';
    }
}
