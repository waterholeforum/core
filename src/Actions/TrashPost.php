<?php

declare(strict_types=1);

namespace Waterhole\Actions;

use Illuminate\Support\Collection;
use Waterhole\Actions\Concerns\RemovesContent;
use Waterhole\Models\Model;
use Waterhole\Models\Post;
use Waterhole\Models\User;

/**
 * @extends Action<Post>
 */
class TrashPost extends Action
{
    use RemovesContent;

    public function appliesTo($model): bool
    {
        return $model instanceof Post && !$model->trashed();
    }

    public function authorize(?User $user, Model $model): bool
    {
        return $user && $user->can('waterhole.post.delete', $model);
    }

    public function label(Collection $models): string
    {
        return __('waterhole::forum.move-to-trash-button');
    }

    public function icon(Collection $models): string
    {
        return 'tabler-trash';
    }

    public function confirmButton(Collection $models): string
    {
        return __('waterhole::forum.move-to-trash-button');
    }
}
