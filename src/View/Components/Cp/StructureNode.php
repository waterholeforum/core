<?php

declare(strict_types=1);

namespace Waterhole\View\Components\Cp;

use Illuminate\Support\Collection;
use Illuminate\View\Component;
use Waterhole\Models\Group;
use Waterhole\Models\Structure;
use Waterhole\Waterhole;

class StructureNode extends Component
{
    public bool $isPublic;
    public bool $isMembersOnly;

    /**
     * The custom groups that can view the node, taking its parents into account.
     *
     * @var Collection<int, Group>
     */
    public Collection $groups;

    public function __construct(
        public Structure $node,
    ) {
        $node->content->setRelation('structure', $node);

        $permissions = Waterhole::permissions();
        $this->isPublic = $node->isPublic();
        $this->isMembersOnly =
            !$this->isPublic && $permissions->can(Group::member(), 'view', $node);
        $this->groups = self::customGroups()
            ->filter(fn(Group $group) => $permissions->can($group, 'view', $node));
    }

    public function render()
    {
        return $this->view('waterhole::components.cp.structure-node');
    }

    /**
     * Memoized once per request rather than per component instance.
     *
     * @return Collection<int, Group>
     */
    private static function customGroups(): Collection
    {
        return once(fn() => Group::custom()->get());
    }
}
