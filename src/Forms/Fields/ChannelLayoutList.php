<?php

declare(strict_types=1);

namespace Waterhole\Forms\Fields;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Waterhole\Forms\Field;

class ChannelLayoutList extends Field
{
    public function __construct(
        public object $model,
    ) {}

    public function render()
    {
        return <<<'blade'
                <div class="stack dividers">
                    <div class="stack gap-sm">
                        <label class="choice">
                            <input type="hidden" name="layout_config_list[show_excerpt]" value="0">
                            <input type="checkbox" name="layout_config_list[show_excerpt]" value="1" @checked($model->show_excerpt ?? false)>
                            {{ __('waterhole::cp.channel-layout-show-excerpt-label') }}
                        </label>
                        <label class="choice">
                            <input type="hidden" name="layout_config_list[show_reaction]" value="0">
                            <input type="checkbox" name="layout_config_list[show_reaction]" value="1" @checked($model->show_reaction ?? false)>
                            {{ __('waterhole::cp.channel-layout-show-reaction-label') }}
                        </label>
                    </div>
                </div>
            blade;
    }

    public function validating(Validator $validator): void
    {
        $validator->addRules([
            'layout_config_list.show_excerpt' => ['nullable', 'boolean'],
            'layout_config_list.show_reaction' => ['nullable', 'boolean'],
        ]);
    }

    public function saving(FormRequest $request): void
    {
        $this->model->show_excerpt = $request->boolean('layout_config_list.show_excerpt');
        $this->model->show_reaction = $request->boolean('layout_config_list.show_reaction');
    }
}
