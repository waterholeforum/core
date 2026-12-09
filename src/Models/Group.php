<?php

declare(strict_types=1);

namespace Waterhole\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Waterhole\Models\Concerns\HasIcon;
use Waterhole\Models\Concerns\ReceivesPermissions;
use Waterhole\Models\Concerns\ValidatesData;
use Waterhole\Models\Enums\Mentionable;

/**
 * @property int $id
 * @property string $name
 * @property bool $is_public
 * @property bool $auto_assign
 * @property null|array $rules
 * @property null|\Waterhole\Models\Enums\Mentionable $mentionable
 * @property null|string $color
 * @property string $edit_url
 * @property-read \Illuminate\Database\Eloquent\Collection<int, User> $users
 */
class Group extends Model
{
    use HasIcon;
    use ReceivesPermissions;
    use ValidatesData;

    public const GUEST_ID = 1;
    public const MEMBER_ID = 2;
    public const ADMIN_ID = 3;

    public $timestamps = false;

    protected $casts = [
        'is_public' => 'bool',
        'auto_assign' => 'bool',
        'mentionable' => Mentionable::class,
        'rules' => 'array',
    ];

    /**
     * Relationship with the group's users.
     *
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    /**
     * Whether this group is the Guest group.
     */
    public function isGuest(): bool
    {
        return $this->getKey() === static::GUEST_ID;
    }

    /**
     * Whether this group is the Member group.
     */
    public function isMember(): bool
    {
        return $this->getKey() === static::MEMBER_ID;
    }

    /**
     * Whether this group is the Admin group.
     */
    public function isAdmin(): bool
    {
        return $this->getKey() === static::ADMIN_ID;
    }

    /**
     * Whether this group is a custom (user-defined) group.
     */
    public function isCustom(): bool
    {
        return !$this->isGuest() && !$this->isMember() && !$this->isAdmin();
    }

    /**
     * Get an instance of the Guest group.
     */
    public static function guest(): self
    {
        return once(fn() => static::findOrFail(static::GUEST_ID));
    }

    /**
     * Get an instance of the Member group.
     */
    public static function member(): self
    {
        return once(fn() => static::findOrFail(static::MEMBER_ID));
    }

    /**
     * Get an instance of the Admin group.
     */
    public static function admin(): self
    {
        return once(fn() => static::findOrFail(static::ADMIN_ID));
    }

    /**
     * Get only custom (user-defined) groups.
     *
     * @param Builder<self> $query
     */
    #[Scope]
    protected function custom(Builder $query)
    {
        $query->whereKeyNot([static::GUEST_ID, static::MEMBER_ID, static::ADMIN_ID]);
    }

    /**
     * Get only groups that can be selected for users (admin + custom groups).
     *
     * @param Builder<self> $query
     */
    #[Scope]
    protected function selectable(Builder $query)
    {
        $query->whereKeyNot([static::GUEST_ID, static::MEMBER_ID]);
    }

    protected function editUrl(): Attribute
    {
        return Attribute::make(get: fn() => route('waterhole.cp.groups.edit', [
            'group' => $this,
        ]))->shouldCache();
    }

    protected function usersUrl(): Attribute
    {
        return Attribute::make(get: fn() => route('waterhole.cp.users.index', [
            'q' => $this->isMember()
                ? null
                : 'group:'
                . (str_contains($this->name, ' ') ? '"' . $this->name . '"' : $this->name),
        ]))->shouldCache();
    }
}
