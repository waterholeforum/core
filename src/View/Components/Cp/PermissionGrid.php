<?php

declare(strict_types=1);

namespace Waterhole\View\Components\Cp;

use Illuminate\View\Component;
use Waterhole\Models\Group;
use Waterhole\Models\Model;
use Waterhole\Models\Structure;
use Waterhole\Waterhole;

class PermissionGrid extends Component
{
    public function __construct(
        public array $abilities,
        public ?Model $scope,
        public array $defaults = [],
        public ?Structure $parent = null,
    ) {}

    /**
     * Whether a group is prevented from receiving permissions because it
     * cannot view the parent structure node.
     */
    public function blockedByParent(Group $group): bool
    {
        return $this->parent && !Waterhole::permissions()->can($group, 'view', $this->parent);
    }

    public function render()
    {
        return $this->view('waterhole::components.cp.permission-grid');
    }
}
