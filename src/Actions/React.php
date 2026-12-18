<?php

declare(strict_types=1);

namespace Waterhole\Actions;

use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Waterhole\Models\Comment;
use Waterhole\Models\Model;
use Waterhole\Models\Post;
use Waterhole\Models\User;
use Waterhole\View\Components\PostListItemReaction;
use Waterhole\View\Components\Reactions;
use Waterhole\View\Components\ReactionsCondensed;
use Waterhole\View\TurboStream;

/**
 * @extends Action<Post|Comment>
 */
class React extends Action
{
    public function authorize(?User $user, Model $model): bool
    {
        return (bool) $user?->can(
            'waterhole.' . strtolower(class_basename($model)) . '.react',
            $model,
        );
    }

    public function shouldRender(Collection $models, ?string $context = null): bool
    {
        return false;
    }

    public function label(Collection $models): string
    {
        return 'React';
    }

    public function icon(Collection $models): string
    {
        return 'tabler-mood-smile';
    }

    public function run(Collection $models)
    {
        $model = $models->first();
        $userId = request()->user()->id;

        $model
            ->getConnection()
            ->transaction(function () use ($model, $userId) {
                $item = $model->newModelQuery()->lockForUpdate()->findOrFail($model->getKey());
                $set = $item->reactionSet();
                abort_unless($set?->exists, 403);

                $typeIds = $set->reactionTypes()->pluck('id');
                $typeId = request()->validate([
                    'reaction_type_id' => ['required', 'integer', 'numeric', Rule::in($typeIds)],
                ])['reaction_type_id'];

                $current = $item
                    ->reactions()
                    ->where('user_id', $userId)
                    ->whereIn('reaction_type_id', $set->allow_multiple ? [$typeId] : $typeIds)
                    ->get();

                $current->each->delete();

                if (!$current->contains('reaction_type_id', $typeId)) {
                    $item->reactions()->create([
                        'user_id' => $userId,
                        'reaction_type_id' => $typeId,
                    ]);
                }

                $item->recalculateScore()->save();
            });
    }

    public function stream(Model $model): array
    {
        // Don't use `fresh` because we want global scopes to apply.
        $model = $model::findOrFail($model->getKey());

        $streams = [TurboStream::replace(new Reactions($model))];

        if ($model instanceof Post) {
            $streams[] = TurboStream::replace(new PostListItemReaction($model));
            $streams[] = TurboStream::replace(
                new ReactionsCondensed($model, $model->listReactionType()),
            );
        }

        return $streams;
    }
}
