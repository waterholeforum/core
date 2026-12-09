<?php

declare(strict_types=1);

namespace Waterhole\Actions;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\URL;
use Waterhole\Models\Model;
use Waterhole\Models\User;

/**
 * Copy Impersonation URL action.
 *
 * @extends Link<User>
 */
class CopyImpersonationUrl extends Link
{
    public function authorize(?User $user, Model $model): bool
    {
        return $user?->isAdmin() && $user->isNot($model);
    }

    public function label(Collection $models): string
    {
        return __('waterhole::user.copy-impersonation-url-button');
    }

    public function icon(Collection $models): string
    {
        return 'tabler-spy';
    }

    public function attributes(Collection $models): array
    {
        return [
            'data-turbo-frame' => '_top',
            'data-turbo-prefetch' => 'false',
            'data-controller' => 'copy-link',
            'data-action' => 'copy-link#copy',
            'data-copy-link-message-value' => __(
                'waterhole::user.impersonation-url-copied-message',
            ),
        ];
    }

    public function url(Model $model): string
    {
        return URL::temporarySignedRoute('waterhole.impersonate', now()->addHour(), [
            'user' => $model,
        ]);
    }
}
