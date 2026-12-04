<?php

declare(strict_types=1);

namespace Waterhole\Forms\Fields;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Waterhole\Forms\Field;
use Waterhole\Models\Channel;

class ChannelSubchannels extends Field
{
    public function __construct(
        public ?Channel $model,
    ) {}

    public function render(): string
    {
        return <<<'blade'
                <div role="group" class="field">
                    <div class="field__label">
                        {{ __('waterhole::cp.channel-subchannels-label') }}
                    </div>
                    <div>
                        <input type="hidden" name="include_subchannels" value="0">
                        <label class="choice">
                            <input
                                type="checkbox"
                                name="include_subchannels"
                                value="1"
                                @checked(old('include_subchannels', $model->include_subchannels ?? true))
                            >
                            <span class="stack gap-xxs">
                                <span>{{ __('waterhole::cp.channel-include-subchannels-label') }}</span>
                                <small class="field__description">{{ __('waterhole::cp.channel-include-subchannels-description') }}</small>
                            </span>
                        </label>
                    </div>
                </div>
            blade;
    }

    public function validating(Validator $validator): void
    {
        $validator->addRules(['include_subchannels' => ['nullable', 'boolean']]);
    }

    public function saving(FormRequest $request): void
    {
        $this->model->include_subchannels = $request->validated('include_subchannels', true);
    }
}
