<?php

declare(strict_types=1);

namespace Waterhole\Forms\Fields;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Waterhole\Forms\Field;
use Waterhole\Models\Channel;

class ChannelRelatedPosts extends Field
{
    public function __construct(
        public ?Channel $model,
    ) {}

    public function render(): string
    {
        return <<<'blade'
                <div role="group" class="field">
                    <div class="field__label">
                        {{ __('waterhole::cp.channel-related-posts-title') }}
                    </div>
                    <div>
                        <input type="hidden" name="show_related_posts" value="0">
                        <label class="choice">
                            <input
                                type="checkbox"
                                name="show_related_posts"
                                value="1"
                                @checked(old('show_related_posts', $model->show_related_posts ?? false))
                            >
                            <span class="stack gap-xxs">
                                <span>{{ __('waterhole::cp.channel-show-related-posts-label') }}</span>
                                <small class="field__description">{{ __('waterhole::cp.channel-show-related-posts-description') }}</small>
                            </span>
                        </label>
                    </div>
                </div>
            blade;
    }

    public function validating(Validator $validator): void
    {
        $validator->addRules(['show_related_posts' => ['nullable', 'boolean']]);
    }

    public function saving(FormRequest $request): void
    {
        $this->model->show_related_posts = $request->validated('show_related_posts');
    }
}
