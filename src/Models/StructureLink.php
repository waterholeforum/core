<?php

declare(strict_types=1);

namespace Waterhole\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Waterhole\Models\Concerns\HasIcon;
use Waterhole\Models\Concerns\HasPermissions;
use Waterhole\Models\Concerns\Structurable;
use Waterhole\Models\Concerns\UsesFormatter;

/**
 * @property int $id
 * @property string $name
 * @property ?string $description
 * @property-read ?string $description_text
 * @property string $href
 * @property-read string $edit_url
 */
class StructureLink extends Model
{
    use HasIcon;
    use HasPermissions, Structurable {
        Structurable::permissionScope insteadof HasPermissions;
    }
    use UsesFormatter;

    public $timestamps = false;

    protected function editUrl(): Attribute
    {
        return Attribute::make(get: fn() => route('waterhole.cp.structure.links.edit', [
            'link' => $this,
        ]))->shouldCache();
    }
}
