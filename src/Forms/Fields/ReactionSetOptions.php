<?php

declare(strict_types=1);

namespace Waterhole\Forms\Fields;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Waterhole\Forms\Field;
use Waterhole\Models\ReactionSet;

class ReactionSetOptions extends Field
{
    public function __construct(
        public ?ReactionSet $model,
    ) {}

    public function render(): string
    {
        return <<<'blade'
                <div class="field">
                    <div class="field__label">
                        {{ __('waterhole::cp.reaction-set-options-title') }}
                    </div>

                    <label class="choice">
                        <input type="hidden" name="allow_multiple" value="0">
                        <input type="checkbox" name="allow_multiple" value="1" @checked($model->allow_multiple)>
                        {{ __('waterhole::cp.reaction-set-allow-multiple-label') }}
                    </label>
                </div>
            blade;
    }

    public function validating(Validator $validator): void
    {
        $validator->addRules(['allow_multiple' => ['nullable', 'boolean']]);
    }

    public function saving(FormRequest $request): void
    {
        $this->model->allow_multiple = $request->boolean('allow_multiple');
    }
}
