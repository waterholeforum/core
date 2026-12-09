<?php

declare(strict_types=1);

namespace Waterhole\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property bool $is_default_posts
 * @property bool $is_default_comments
 * @property bool $allow_multiple
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ReactionType> $reactionTypes
 * @property-read string $edit_url
 */
class ReactionSet extends Model
{
    protected $casts = [
        'is_default_posts' => 'bool',
        'is_default_comments' => 'bool',
        'allow_multiple' => 'bool',
        'allow_custom' => 'bool',
    ];

    /**
     * @return HasMany<ReactionType, $this>
     */
    public function reactionTypes(): HasMany
    {
        return $this->hasMany(ReactionType::class)->inverse('reactionSet')->orderBy('position');
    }

    protected function editUrl(): Attribute
    {
        return Attribute::make(get: fn() => route('waterhole.cp.reaction-sets.edit', [
            'reactionSet' => $this,
        ]))->shouldCache();
    }

    /**
     * @return Collection<int, static>
     */
    private static function defaults(): Collection
    {
        return once(
            fn() => static::query()
                ->where('is_default_posts', true)
                ->orWhere('is_default_comments', true)
                ->get(),
        );
    }

    public static function defaultPosts(): ?static
    {
        return self::defaults()->firstWhere('is_default_posts', true);
    }

    public static function defaultComments(): ?static
    {
        return self::defaults()->firstWhere('is_default_comments', true);
    }
}
