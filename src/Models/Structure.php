<?php

declare(strict_types=1);

namespace Waterhole\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;
use Staudenmeir\LaravelAdjacencyList\Eloquent\HasRecursiveRelationships;
use Waterhole\Models\Concerns\HasPermissions;
use Waterhole\Permissions\PermissionRepository;
use Waterhole\Waterhole;

/**
 * @property int $id
 * @property ?int $parent_id
 * @property int $position
 * @property string $content_type
 * @property int $content_id
 * @property bool $is_listed
 * @property-read null|Channel|Page|StructureLink|StructureHeading $content
 */
class Structure extends Model
{
    use HasPermissions;
    use HasRecursiveRelationships;

    protected $table = 'structure';

    public $timestamps = false;

    protected $casts = [
        'is_listed' => 'bool',
    ];

    protected static function booting()
    {
        $flushPermissions = fn() => app()->resolved(PermissionRepository::class)
            ? app(PermissionRepository::class)->flush()
            : null;

        static::saved($flushPermissions);
        static::deleted($flushPermissions);

        static::saving(function (self $node) {
            $node->validateParent();
        });

        static::deleting(function (self $node) {
            if ($node->children()->withoutGlobalScopes()->exists()) {
                throw new LogicException('Cannot delete a structure node with children.');
            }
        });
    }

    /**
     * @return MorphTo<\Illuminate\Database\Eloquent\Model, $this>
     */
    public function content(): MorphTo
    {
        return $this->morphTo();
    }

    public function enableCycleDetection(): bool
    {
        return true;
    }

    /**
     * @param Builder<self> $query
     */
    #[Scope]
    protected function inSiblingOrder(Builder $query): void
    {
        $query->orderBy('position')->orderBy($this->getQualifiedKeyName());
    }

    /**
     * @param Builder<self> $query
     */
    #[Scope]
    protected function listed(Builder $query): void
    {
        // Exclude every node within an unlisted subtree. MariaDB doesn't support
        // correlated recursive subqueries, so we avoid whereDoesntHave('ancestors').
        $query->whereNotIn(
            'id',
            self::query()
                ->withoutGlobalScopes()
                ->treeOf(fn(Builder $query) => $query->where('is_listed', false))
                ->select('id'),
        );
    }

    public function isListed(): bool
    {
        return (
            $this->is_listed
            && !$this->ancestors()->withoutGlobalScopes()->where('is_listed', false)->exists()
        );
    }

    public function canHaveChildren(): bool
    {
        return in_array(
            $this->content_type,
            [
                (new Channel())->getMorphClass(),
                (new Page())->getMorphClass(),
            ],
            true,
        );
    }

    /**
     * Get the nodes from the root down to this node.
     */
    public function breadcrumbs(): Collection
    {
        return $this
            ->ancestorsAndSelf()
            ->withoutGlobalScopes()
            ->with('content')
            ->orderBy('depth')
            ->get();
    }

    public static function flattenTree(Collection $tree): Collection
    {
        $nodes = collect();
        $flatten = function (Collection $children) use (&$flatten, $nodes) {
            foreach ($children as $child) {
                $nodes->push($child);
                $flatten($child->children);
            }
        };
        $flatten($tree);

        return $nodes;
    }

    public static function nextPosition(?int $parentId): int
    {
        $position = static::withoutGlobalScopes()->where('parent_id', $parentId)->max('position');

        return $position === null ? 0 : $position + 1;
    }

    public function promoteChildren(): void
    {
        DB::transaction(function () {
            $children = $this->children()->withoutGlobalScopes()->inSiblingOrder()->get();

            if ($children->isEmpty()) {
                return;
            }

            static::withoutGlobalScopes()
                ->where('parent_id', $this->parent_id)
                ->where('position', '>', $this->position)
                ->increment('position', $children->count() - 1);

            $position = $this->position;

            $children->each(function (self $child) use (&$position) {
                $child->update([
                    'parent_id' => $this->parent_id,
                    'position' => $position++,
                ]);
            });
        });
    }

    /**
     * Remove permissions that have no effect because their recipient cannot
     * view the parent of the node they apply to.
     *
     * A Guest or Member permission also applies to the groups beneath it, so
     * it is narrowed to whichever of those groups can view the parent rather
     * than removed outright.
     */
    public static function pruneHiddenPermissions(): void
    {
        $nodes = static::withoutGlobalScopes()
            ->whereNotNull('parent_id')
            ->with(['parent' => fn($query) => $query->withoutGlobalScopes(), 'content'])
            ->get();

        $customGroups = Group::all()->filter->isCustom();

        foreach ($nodes as $node) {
            $canView = fn($recipient) => Waterhole::permissions()->can(
                $recipient,
                'view',
                $node->parent,
            );
            $permissions = $node->permissions()->with('recipient')->get();

            if ($node->content && method_exists($node->content, 'permissions')) {
                $permissions = $permissions->concat(
                    $node->content->permissions()->with('recipient')->get(),
                );
            }

            $hidden = $permissions->filter(
                fn(Permission $permission) => (
                    $permission->recipient && !$canView($permission->recipient)
                ),
            );

            foreach ($hidden as $permission) {
                $permission->delete();
                $recipient = $permission->recipient;

                if (!$recipient instanceof Group || $recipient->isCustom()) {
                    continue;
                }

                $narrowed = $recipient->isGuest() && $canView(Group::member())
                    ? [Group::member()]
                    : $customGroups->filter($canView);

                foreach ($narrowed as $group) {
                    Permission::firstOrCreate([
                        ...$permission->only('scope_type', 'scope_id', 'ability'),
                        'recipient_type' => $group->getMorphClass(),
                        'recipient_id' => $group->getKey(),
                    ]);
                }
            }
        }
    }

    private function validateParent(): void
    {
        if ($this->parent_id === null) {
            return;
        }

        $parent = static::withoutGlobalScopes()->find($this->parent_id);

        if (
            !$parent?->canHaveChildren()
            || $this->exists
            && $this
                ->descendantsAndSelf()
                ->withoutGlobalScopes()
                ->whereKey($parent->getKey())
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'parent_id' => __('validation.exists', ['attribute' => 'parent']),
            ]);
        }
    }
}
