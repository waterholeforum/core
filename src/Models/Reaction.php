<?php

declare(strict_types=1);

namespace Waterhole\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Notification;
use Waterhole\Models\Concerns\NotificationContent;
use Waterhole\Notifications\Reaction as ReactionNotification;

/**
 * @property int $id
 * @property-read ReactionType $reactionType
 * @property-read User $user
 * @property-read null|Post|Comment $content
 */
class Reaction extends Model
{
    use NotificationContent;

    protected static function booted(): void
    {
        static::created(function (self $reaction) {
            $reaction->deliverCreatedNotification();
        });
    }

    protected function deliverCreatedNotification(): void
    {
        $recipient = $this->content?->user;

        if ($recipient?->isNot($this->user)) {
            Notification::send($recipient, new ReactionNotification($this));
        }
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<ReactionType, $this>
     */
    public function reactionType(): BelongsTo
    {
        return $this->belongsTo(ReactionType::class);
    }

    /**
     * @return MorphTo<\Illuminate\Database\Eloquent\Model, $this>
     */
    public function content(): MorphTo
    {
        return $this->morphTo();
    }

    public function isVisibleTo(?User $user): bool
    {
        return (bool) $this->content?->isVisibleTo($user);
    }
}
