<?php

declare(strict_types=1);

namespace Waterhole\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Waterhole\Events\FlagReceived;
use Waterhole\Models\Support\MorphTypeCache;
use Waterhole\Notifications\NewFlag;

/**
 * @property int $id
 * @property string $subject_type
 * @property int $subject_id
 * @property string $reason
 * @property null|int $created_by
 * @property null|int $resolved_by
 * @property null|\Carbon\Carbon $resolved_at
 * @property null|string $note
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property-read null|Post|Comment $subject
 * @property-read null|User $createdBy
 * @property-read null|User $resolvedBy
 */
class Flag extends Model
{
    protected $casts = [
        'resolved_at' => 'datetime',
    ];

    protected static function booting(): void
    {
        static::addGlobalScope('subjectPresent', function ($query) {
            $query->whereHasMorph(
                'subject',
                MorphTypeCache::forTrait(Concerns\Flaggable::class),
                // @phpstan-ignore method.notFound (flaggable models are soft-deletable)
                fn($query) => $query->withoutTrashed(),
            );
        });

        static::addGlobalScope('visible', function ($query) {
            $query->visible(Auth::user());
        });

        static::created(function (self $flag) {
            if (empty($moderators = $flag->subject->channel->usersWithAbility('moderate'))) {
                return;
            }

            $moderators->each(fn(User $user) => event(new FlagReceived($user)));

            Notification::send(
                $moderators->except(array_filter([$flag->created_by])),
                new NewFlag($flag),
            );
        });
    }

    /**
     * @return MorphTo<\Illuminate\Database\Eloquent\Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function isVisibleTo(?User $user): bool
    {
        return $this->newQuery()->visible($user)->whereKey($this->getKey())->exists();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /**
     * @param Builder<self> $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->whereNull('resolved_at');
    }

    /**
     * @param Builder<self> $query
     */
    #[Scope]
    protected function visible(Builder $query, ?User $user): void
    {
        // Remove the default visible global scope which scopes for the
        // currently authenticated user.
        $query->withoutGlobalScope('visible');

        if (is_null($channelIds = Channel::allPermitted($user, 'moderate'))) {
            return;
        }

        if (empty($channelIds)) {
            $query->whereRaw('1 = 0');
            return;
        }

        $query->whereHasMorph(
            'subject',
            '*',
            fn($query) => $query->whereHas('channel', fn($query) => $query->whereKey($channelIds)),
        );
    }
}
