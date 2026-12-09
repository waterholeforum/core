<?php

declare(strict_types=1);

namespace Waterhole\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;
use Waterhole\Database\Factories\PageFactory;
use Waterhole\Models\Concerns\HasBody;
use Waterhole\Models\Concerns\HasIcon;
use Waterhole\Models\Concerns\HasPermissions;
use Waterhole\Models\Concerns\Structurable;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property ?string $description
 * @property-read ?string $description_text
 * @property string $url
 * @property string $edit_url
 */
class Page extends Model
{
    use HasFactory;
    use HasBody;
    use HasIcon;
    use HasPermissions, Structurable {
        Structurable::permissionScope insteadof HasPermissions;
    }

    public $timestamps = false;

    protected static function booting(): void
    {
        static::creating(function (self $model) {
            $model->slug ??= Str::slug($model->name);
        });
    }

    protected static function newFactory(): PageFactory
    {
        return PageFactory::new();
    }

    protected function url(): Attribute
    {
        return Attribute::make(get: fn() => route('waterhole.page', [
            'page' => $this,
        ]))->shouldCache();
    }

    protected function editUrl(): Attribute
    {
        return Attribute::make(get: fn() => route('waterhole.cp.structure.pages.edit', [
            'page' => $this,
        ]))->shouldCache();
    }
}
