<?php

declare(strict_types=1);

namespace Waterhole\Filters;

use Illuminate\Database\Eloquent\Builder;
use Waterhole\Models\Post;

/**
 * A filter that shows posts with a saved draft comment for the current user.
 *
 * @extends Filter<Post>
 */
class Drafts extends Filter
{
    public bool $isSystem = true;
    public ?string $icon = 'tabler-pencil';

    public function label(): string
    {
        return __('waterhole::forum.filter-drafts');
    }

    public function apply(Builder $query): void
    {
        $draftBody = $query->getModel()->userState()->getRelated()->qualifyColumn('draft_body');

        $query
            ->leftJoinRelation('userState')
            ->whereNotNull($draftBody)
            ->where($draftBody, '!=', '')
            ->latest('draft_saved_at');
    }
}
