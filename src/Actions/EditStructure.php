<?php

declare(strict_types=1);

namespace Waterhole\Actions;

use Waterhole\Models\Model;
use Waterhole\Models\Page;
use Waterhole\Models\StructureHeading;
use Waterhole\Models\StructureLink;

/**
 * @extends Edit<Page|StructureHeading|StructureLink>
 */
class EditStructure extends Edit
{
    protected function resource(Model $model): string
    {
        return 'structure';
    }
}
