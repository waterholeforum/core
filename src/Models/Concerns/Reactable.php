<?php

declare(strict_types=1);

namespace Waterhole\Models\Concerns;

use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Auth;
use Waterhole\Models\Reaction;
use Waterhole\Models\ReactionSet;
use Waterhole\Models\ReactionType;

/**
 * Methods to manage reactions on a model.
 */
trait Reactable
{
    /**
     * Relationship with the reactions for this model.
     *
     * @return MorphMany<Reaction, $this>
     */
    public function reactions(): MorphMany
    {
        return $this->morphMany(Reaction::class, 'content')->inverse('content');
    }

    /**
     * Relationship with the reaction types for this model, including the
     * count for each type and whether the current user has reacted.
     *
     * @return HasManyThrough<ReactionType, Reaction, $this>
     */
    public function reactionCounts(): HasManyThrough
    {
        $relation = $this
            ->hasManyThrough(
                ReactionType::class,
                Reaction::class,
                'content_id',
                'id',
                'id',
                'reaction_type_id',
            )
            ->where('reactions.content_type', $this->getMorphClass())
            ->select('reaction_types.*', 'reactions.content_type', 'reactions.content_id')
            ->selectRaw('count(*) as count')
            // MariaDB does not infer functional dependencies for ONLY_FULL_GROUP_BY.
            ->groupBy([
                'reaction_types.id',
                'reaction_types.reaction_set_id',
                'reaction_types.name',
                'reaction_types.icon',
                'reaction_types.score',
                'reaction_types.position',
                'reaction_types.created_at',
                'reaction_types.updated_at',
                'reactions.content_type',
                'reactions.content_id',
            ]);

        if ($user = Auth::user()) {
            $userId = $relation->getGrammar()->wrap('reactions.user_id');
            $relation->selectRaw("count(case when $userId = ? then 1 end) as user_reacted", [
                $user->id,
            ]);
        } else {
            $relation->selectRaw('0 as user_reacted');
        }

        return $relation;
    }

    /**
     * Get the reaction set that applies to this model.
     */
    abstract public function reactionSet(): ?ReactionSet;

    /**
     * Recalculate the score from the reactions.
     */
    public function recalculateScore(): static
    {
        $this->score = (int) $this
            ->reactions()
            ->join('reaction_types', 'reaction_types.id', '=', 'reaction_type_id')
            ->sum('reaction_types.score');

        return $this;
    }
}
