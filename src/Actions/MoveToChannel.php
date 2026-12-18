<?php

declare(strict_types=1);

namespace Waterhole\Actions;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Waterhole\Models\Channel;
use Waterhole\Models\Model;
use Waterhole\Models\Post;
use Waterhole\Models\User;

/**
 * @extends Action<Post>
 */
class MoveToChannel extends Action
{
    public bool $confirm = true;

    public function authorize(?User $user, Model $model): bool
    {
        return $user && $user->can('waterhole.post.move', $model);
    }

    public function label(Collection $models): string
    {
        return __('waterhole::forum.move-to-channel-button');
    }

    public function icon(Collection $models): string
    {
        return 'tabler-arrow-right';
    }

    public function confirm(Collection $models): View
    {
        return view('waterhole::posts.move-to-channel', ['posts' => $models]);
    }

    public function confirmButton(Collection $models): string
    {
        return __('waterhole::system.save-changes-button');
    }

    public function run(Collection $models)
    {
        $data = request()->validate([
            'channel_id' => ['required', Rule::exists(Channel::class, 'id')],
        ]);

        $channel = Channel::findOrFail($data['channel_id']);

        Gate::authorize('waterhole.channel.post', $channel);

        $models->each(fn(Post $post) => $post->channel()->associate($channel)->save());
    }
}
