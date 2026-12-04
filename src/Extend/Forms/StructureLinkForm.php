<?php

declare(strict_types=1);

namespace Waterhole\Extend\Forms;

use Waterhole\Extend\Support\ComponentList;
use Waterhole\Forms\Fields\Icon;
use Waterhole\Forms\Fields\Permissions;
use Waterhole\Forms\Fields\StructureDescription;
use Waterhole\Forms\Fields\StructureLinkName;
use Waterhole\Forms\Fields\StructureLinkUrl;
use Waterhole\Forms\Fields\StructureListing;
use Waterhole\Forms\FormSection;

/**
 * List of fields for the structure link create/edit form.
 *
 * Use this extender to add, remove, or reorder fields when building the form.
 */
class StructureLinkForm extends ComponentList
{
    public ComponentList $details;
    public ComponentList $permissions;

    public function __construct()
    {
        $this->add(
            fn($model) => new FormSection(
                __('waterhole::cp.link-details-title'),
                $this->details->components(compact('model')),
            ),
            'details',
        );

        $this->details = (new ComponentList())
            ->add(StructureLinkName::class, 'name')
            ->add(Icon::class, 'icon')
            ->add(StructureLinkUrl::class, 'url')
            ->add(StructureDescription::class, 'description');

        $this->add(
            fn($model) => new FormSection(
                __('waterhole::cp.link-permissions-title'),
                $this->permissions->components(compact('model')),
                open: false,
            ),
            'permissions',
        );

        $this->permissions = (new ComponentList())
            ->add(Permissions::class, 'permissions')
            ->add(StructureListing::class, 'listing');
    }
}
