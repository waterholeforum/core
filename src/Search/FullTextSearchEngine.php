<?php

declare(strict_types=1);

namespace Waterhole\Search;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Waterhole\Models\Comment;
use Waterhole\Models\Post;

class FullTextSearchEngine extends DatabaseSearchEngine
{
    protected function matching(string $q, array $in): Builder
    {
        $terms = $this->terms($q);
        $options = $this->isPgsql() ? ['mode' => 'raw'] : [];

        $query = Post::where(function (Builder $query) use ($in, $terms, $options) {
            if (in_array('title', $in)) {
                $query->orWhereFullText('posts.title', $terms, $options);
            }
            if (in_array('body', $in)) {
                $query->orWhereFullText('posts.body', $terms, $options);
            }
            if (in_array('comments', $in)) {
                $query->orWhereFullText('comments.body', $terms, $options);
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
        $terms = $this->terms($q);

        if (in_array('title', $in)) {
            $sql = $this->scoreSql($grammar->wrap('posts.title'));
            $query->selectRaw("$sql * 10 as tscore", [$terms]);
        } else {
            $query->selectRaw('0 as tscore');
        }

        if (in_array('body', $in)) {
            $sql = $this->scoreSql($grammar->wrap('posts.body'));
            $query->selectRaw("$sql as pscore", [$terms]);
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
                    [$terms],
                )
                ->selectRaw("$sql as cscore", [$terms]);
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

    /**
     * Get the query to match against. MySQL's natural language mode already
     * matches any of the words and ranks posts that match more of them
     * higher; on PostgreSQL, build a query that does the same.
     */
    private function terms(string $q): string
    {
        if (!$this->isPgsql()) {
            return $q;
        }

        preg_match_all('/[\p{L}\p{M}\p{N}]+/u', $q, $words);

        return implode(' | ', $words[0]);
    }

    private function scoreSql(string $column): string
    {
        if (!$this->isPgsql()) {
            return "MATCH ($column) AGAINST (?)";
        }

        $dictionary = match (config('app.locale')) {
            'es' => 'spanish',
            'fr' => 'french',
            'de' => 'german',
            'it' => 'italian',
            'pt', 'pt-br' => 'portuguese',
            'nl' => 'dutch',
            'ru' => 'russian',
            default => 'english',
        };

        // Untitled posts and the left join's missing comments score NULL,
        // which would otherwise sort first on PostgreSQL.
        return "COALESCE(ts_rank(to_tsvector('$dictionary', $column), to_tsquery('$dictionary', ?)), 0)";
    }
}
