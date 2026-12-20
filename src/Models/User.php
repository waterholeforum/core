<?php

declare(strict_types=1);

namespace Waterhole\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Auth\MustVerifyEmail;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Contracts\Auth\MustVerifyEmail as MustVerifyEmailContract;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Casts\ArrayObject;
use Illuminate\Database\Eloquent\Casts\AsArrayObject;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Query\Expression;
use Illuminate\Foundation\Auth\Access\Authorizable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Str;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\Interfaces\ImageInterface;
use Laravel\Sanctum\HasApiTokens;
use Waterhole\Auth\AuthenticatesWaterhole;
use Waterhole\Database\Factories\UserFactory;
use Waterhole\Extend\Core\NotificationTypes;
use Waterhole\Models\Attributes\FileAttribute;
use Waterhole\Models\Concerns\HasFileAttributes;
use Waterhole\Models\Concerns\ReceivesPermissions;
use Waterhole\Models\Concerns\UsesFormatter;
use Waterhole\Notifications\ResetPassword;
use Waterhole\Notifications\VerifyEmail;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property null|\Carbon\Carbon $email_verified_at
 * @property null|string $password
 * @property null|string $remember_token
 * @property null|string $locale
 * @property null|string $headline
 * @property null|string $bio
 * @property null|string $location
 * @property null|string $website
 * @property null|string $avatar
 * @property null|\Carbon\Carbon $created_at
 * @property null|\Carbon\Carbon $last_seen_at
 * @property null|\Carbon\Carbon $suspended_until
 * @property bool $show_online
 * @property null|\Illuminate\Database\Eloquent\Casts\ArrayObject $notification_channels
 * @property null|\Carbon\Carbon $notifications_read_at
 * @property bool $follow_on_comment
 * @property-read string $url
 * @property-read string $edit_url
 * @property-read string $avatar_url
 * @property-read int $unread_notification_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Post> $posts
 * @property-read \Illuminate\Database\Eloquent\Collection<int, PostDraft> $drafts
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Comment> $comments
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Group> $groups
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Notification> $notifications
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Bookmark> $bookmarks
 */
class User extends Model implements
    AuthenticatableContract,
    AuthorizableContract,
    MustVerifyEmailContract,
    CanResetPasswordContract,
    HasLocalePreference
{
    use HasFactory;
    use Authenticatable;
    use Authorizable;
    use CanResetPassword;
    use HasFileAttributes;
    use MustVerifyEmail;
    use Notifiable;
    use ReceivesPermissions;
    use UsesFormatter;
    use HasApiTokens;

    public const UPDATED_AT = null;

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_seen_at' => 'datetime',
        'show_online' => 'boolean',
        'notification_channels' => AsArrayObject::class,
        'notifications_read_at' => 'datetime',
        'follow_on_comment' => 'boolean',
        'suspended_until' => 'datetime',
    ];

    protected ?AuthenticatesWaterhole $originalUser = null;

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            $user->follow_on_comment ??= true;
            $user->notification_channels ??= new ArrayObject(
                collect(resolve(NotificationTypes::class)->values())
                    ->mapWithKeys(fn($type) => [$type => $type::channels()])
                    ->all(),
            );
        });
    }

    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
    }

    /**
     * Relationship with the user's posts.
     *
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /**
     * Relationship with the user's post drafts.
     *
     * @return HasMany<PostDraft, $this>
     */
    public function drafts(): HasMany
    {
        return $this->hasMany(PostDraft::class);
    }

    /**
     * Whether the user has a saved post draft.
     */
    public function hasDraft(): bool
    {
        if ($this->relationLoaded('drafts')) {
            return $this->drafts->isNotEmpty();
        }

        if (!array_key_exists('drafts_exists', $this->getAttributes())) {
            $this->loadExists('drafts');
        }

        return (bool) $this->getAttribute('drafts_exists');
    }

    /**
     * Relationship with the user's comments.
     *
     * @return HasMany<Comment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /**
     * Relationship with the user's selected groups.
     *
     * @return BelongsToMany<Group, $this>
     */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class)->orderBy('name');
    }

    /**
     * Relationship with the user's notifications.
     *
     * @return MorphMany<Notification, $this>
     */
    public function notifications(): MorphMany
    {
        return $this->morphMany(Notification::class, 'notifiable');
    }

    /**
     * Relationship with the user's reactions.
     *
     * @return HasMany<Reaction, $this>
     */
    public function reactions(): HasMany
    {
        return $this->hasMany(Reaction::class);
    }

    /**
     * Relationship with the user's bookmarks.
     *
     * @return HasMany<Bookmark, $this>
     */
    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    /**
     * Relationship with the user's external authentication providers.
     *
     * @return HasMany<AuthProvider, $this>
     */
    public function authProviders(): HasMany
    {
        return $this->hasMany(AuthProvider::class);
    }

    /**
     * Relationship with the user's file uploads.
     *
     * @return HasMany<Upload, $this>
     */
    public function uploads(): HasMany
    {
        return $this->hasMany(Upload::class);
    }

    /**
     * Mark the user's notifications about a specific subject as read.
     */
    public function markNotificationsRead(Model $model): static
    {
        $this
            ->unreadNotifications()
            ->where(
                fn($query) => $query->whereMorphedTo('group', $model)->orWhereMorphedTo(
                    'content',
                    $model,
                ),
            )
            ->update(['read_at' => now()]);

        return $this;
    }

    /**
     * Get the user's preferred locale.
     */
    public function preferredLocale(): ?string
    {
        return $this->locale;
    }

    /**
     * Upload a new avatar.
     */
    public function uploadAvatar(ImageInterface $image): static
    {
        $this->avatarFile()->uploadImage($image);

        return $this;
    }

    /**
     * Remove the user's avatar.
     */
    public function removeAvatar(): static
    {
        $this->avatarFile()->remove();

        return $this;
    }

    public function avatarFile(): FileAttribute
    {
        return $this->fileAttribute(
            attribute: 'avatar',
            directory: 'avatars',
            encodeImage: fn(ImageInterface $image) => $image
                ->cover(200, 200)
                ->encode(new WebpEncoder(90)),
        );
    }

    /**
     * Send an email verification notification to the user.
     */
    public function sendEmailVerificationNotification(): void
    {
        NotificationFacade::route('mail', $this->email)->notify(
            new VerifyEmail($this, $this->email),
        );
    }

    /**
     * Only send notification emails to a verified address.
     */
    public function routeNotificationForMail(): ?string
    {
        return $this->hasVerifiedEmail() ? $this->email : null;
    }

    /**
     * Send a password reset notification to the user.
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPassword($token));
    }

    /**
     * Determine whether this user is an admin.
     */
    public function isAdmin(): bool
    {
        return $this->groups->contains(Group::ADMIN_ID);
    }

    /**
     * Determine whether this user is the root admin.
     */
    public function isRootAdmin(): bool
    {
        return $this->id === 1;
    }

    public function requiresApproval(): bool
    {
        return $this->groups->some(fn(Group $group) => $group->rules['requires_approval'] ?? false);
    }

    /**
     * Determine whether the user is online (active in the last 5 minutes).
     */
    public function isOnline(): bool
    {
        return $this->show_online && $this->last_seen_at?->isAfter(now()->subMinutes(5));
    }

    public function isSuspended(): bool
    {
        return (bool) $this->suspended_until?->isFuture();
    }

    protected function url(): Attribute
    {
        return Attribute::make(get: fn() => route('waterhole.users.show', [
            'user' => $this,
        ]))->shouldCache();
    }

    protected function editUrl(): Attribute
    {
        return Attribute::make(get: fn() => route('waterhole.cp.users.edit', [
            'user' => $this,
        ]))->shouldCache();
    }

    protected function website(): Attribute
    {
        return Attribute::get(fn(?string $value) => Str::isUrl($value, ['http', 'https'])
            ? $value
            : null);
    }

    protected function avatarUrl(): Attribute
    {
        return Attribute::make(get: fn() => $this->avatarFile()->url())->shouldCache();
    }

    protected function unreadNotificationCount(): Attribute
    {
        return Attribute::make(get: function () {
            $query = $this->unreadNotifications();

            if ($this->notifications_read_at) {
                $query->where('notifications.created_at', '>', $this->notifications_read_at);
            }

            return $query
                ->distinct()
                ->count(
                    new Expression(
                        "CONCAT_WS('\x1f', type, group_type, group_id, CASE WHEN group_id IS NULL THEN id END)",
                    ),
                );
        })->shouldCache();
    }

    public function broadcastChannelRoute(): string
    {
        return 'Waterhole.Models.User.{user}';
    }

    public function broadcastChannel(): string
    {
        return 'Waterhole.Models.User.' . $this->getKey();
    }

    /**
     * Get the original user that was used to authenticate this Waterhole request.
     */
    public function originalUser(): ?AuthenticatesWaterhole
    {
        return $this->originalUser;
    }

    public function setOriginalUser(AuthenticatesWaterhole $user): static
    {
        $this->originalUser = $user;

        return $this;
    }
}
