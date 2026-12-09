<?php

declare(strict_types=1);

namespace Waterhole\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Waterhole\Models\Concerns\HasPermissions;

/**
 * @property int $id
 * @property string $name
 * @property bool $allow_multiple
 * @property bool $is_required
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Tag> $tags
 * @property-read string $edit_url
 */
class Taxonomy extends Model
{
    use HasPermissions;

    /**
     * @return HasMany<Tag, $this>
     */
    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class)->inverse('taxonomy')->orderBy('name');
    }

    protected function editUrl(): Attribute
    {
        return Attribute::make(get: fn() => route('waterhole.cp.taxonomies.edit', [
            'taxonomy' => $this,
        ]))->shouldCache();
    }

    public function abilities(): array
    {
        return ['view', 'assign-tags'];
    }

    public function defaultAbilities(): array
    {
        return ['view'];
    }
}
