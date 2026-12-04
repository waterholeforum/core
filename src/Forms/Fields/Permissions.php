<?php

declare(strict_types=1);

namespace Waterhole\Forms\Fields;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Waterhole\Forms\Field;
use Waterhole\Models\Concerns\Structurable;
use Waterhole\Models\Group;
use Waterhole\Models\Model;
use Waterhole\Models\Structure;
use Waterhole\Waterhole;

class Permissions extends Field
{
    /**
     * The structure node that this model sits beneath, if any. Groups that
     * cannot view the parent cannot be granted permissions here.
     */
    public ?Structure $parent;

    public function __construct(
        public ?Model $model,
    ) {
        $this->parent = $this->resolveParent();
    }

    public function render(): string
    {
        return <<<'blade'
                <x-waterhole::cp.permission-grid
                    :abilities="$model->abilities()"
                    :scope="$model->exists ? $model : null"
                    :defaults="$model->defaultAbilities()"
                    :parent="$parent"
                />
            blade;
    }

    public function validating(Validator $validator): void
    {
        $validator->addRules(['permissions' => ['array']]);

        if (!$this->parent) {
            return;
        }

        $validator->after(function (Validator $validator) {
            foreach (Group::all() as $group) {
                $key = "permissions.{$group->getMorphClass()}:{$group->getKey()}.view";

                if (
                    data_get($validator->getData(), $key)
                    && !Waterhole::permissions()->can($group, 'view', $this->parent)
                ) {
                    $validator->errors()->add(
                        $key,
                        __('waterhole::cp.permission-parent-required-message', [
                            'parent' => $this->parent->content?->name,
                        ]),
                    );
                }
            }
        });
    }

    public function saved(FormRequest $request): void
    {
        $this->model->savePermissions($request->validated('permissions'));

        // Remove descendants' permissions that this node now cancels out.
        if ($this->isStructurable()) {
            Structure::pruneHiddenPermissions();
        }
    }

    private function isStructurable(): bool
    {
        return $this->model && in_array(Structurable::class, class_uses_recursive($this->model), true);
    }

    private function resolveParent(): ?Structure
    {
        if (!$this->isStructurable()) {
            return null;
        }

        $parentId = $this->model->exists
            ? $this->model->structure?->parent_id
            : request()->integer('parent_id');

        return $parentId
            ? Structure::withoutGlobalScopes()->with('content')->find($parentId)
            : null;
    }
}
