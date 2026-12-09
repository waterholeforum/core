<?php

declare(strict_types=1);

namespace Waterhole\Actions;

use Illuminate\Support\Collection;
use Waterhole\Models\Model;
use Waterhole\Models\Page;
use Waterhole\Models\StructureHeading;
use Waterhole\Models\StructureLink;

/**
 * @extends Delete<Page|StructureHeading|StructureLink>
 */
class DeleteStructure extends Delete
{
    public function confirm(Collection $models): string
    {
        $message = parent::confirm($models);
        $node = $models[0]->structure()->firstOrFail();

        return $node->children()->withoutGlobalScopes()->exists()
            ? $message . ' ' . __('waterhole::cp.delete-structure-children-promoted-message')
            : $message;
    }

    protected function resource(Model $model): string
    {
        return 'structure';
    }
}
