<?php

declare(strict_types=1);

namespace Waterhole\Filters;

use Illuminate\Database\Eloquent\Builder;
use Waterhole\Models\Post;

/**
 * A filter that shows items that the user is ignoring, with the most recently
 * ignored at the top.
 *
 * @extends Filter<Post>
 */
class Ignoring extends Filter
{
    public const EXCLUDE_IGNORED_SCOPE = 'excludeIgnored';

    public bool $isSystem = true;
    public ?string $icon = 'tabler-eye-off';

    public function label(): string
    {
        return __('waterhole::forum.filter-ignoring');
    }

    public function apply(Builder $query): void
    {
        $query
            ->withoutGlobalScope(static::EXCLUDE_IGNORED_SCOPE)
            ->ignoring()
            ->leftJoinRelation('userState');
    }
}
