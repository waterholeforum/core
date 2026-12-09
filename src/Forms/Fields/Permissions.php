<?php

declare(strict_types=1);

namespace Waterhole\Forms\Fields;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Waterhole\Forms\Field;
use Waterhole\Models\Concerns\Structurable;
use Waterhole\Models\Model;
use Waterhole\Models\Structure;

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
    }

    public function saved(FormRequest $request): void
    {
        // @phpstan-ignore method.notFound (the model uses HasPermissions)
        $this->model->savePermissions($request->validated('permissions'));

        // Remove any permissions that a parent cancels out.
        if ($this->isStructurable()) {
            Structure::pruneHiddenPermissions();
        }
    }

    private function isStructurable(): bool
    {
        return (
            $this->model && in_array(Structurable::class, class_uses_recursive($this->model), true)
        );
    }

    private function resolveParent(): ?Structure
    {
        if (!$this->isStructurable()) {
            return null;
        }

        $parentId = $this->model->exists
            // @phpstan-ignore property.notFound (the model is Structurable)
            ? $this->model->structure?->parent_id
            : request()->integer('parent_id');

        return $parentId
            ? Structure::withoutGlobalScopes()->with('content')->find($parentId)
            : null;
    }
}
