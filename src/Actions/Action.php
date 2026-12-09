<?php

declare(strict_types=1);

namespace Waterhole\Actions;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Illuminate\View\AnonymousComponent;
use Illuminate\View\ComponentAttributeBag;
use Waterhole\Models\Model;
use Waterhole\Models\User;
use Waterhole\Ui\KeyboardShortcut;

/**
 * Base class for an Action.
 *
 * Actions are a mechanism for performing tasks on one or more models – for
 * example, deleting comments, or locking a post. Each item's context menu is
 * made up of a list of Actions.
 *
 * To define a new action, extend this class, and override and implement methods
 * as required. Use the `Waterhole\Extend\Core\Actions` extender to register an
 * action class for a model.
 *
 * @template TModel of Model
 */
abstract class Action
{
    public const TYPE_BUTTON = 'button';
    public const TYPE_ICON = 'icon';
    public const TYPE_MENU_ITEM = 'menu-item';

    protected string $renderType = self::TYPE_BUTTON;

    /**
     * Whether the action can be applied to multiple models at once.
     */
    public bool $bulk = false;

    /**
     * Whether the action requires confirmation or user input before it is run.
     */
    public bool $confirm = false;

    /**
     * Whether the action is destructive, and should have a red appearance.
     */
    public bool $destructive = false;

    /**
     * Whether the action can logically be applied to the given model.
     */
    public function appliesTo(Model $model): bool
    {
        return true;
    }

    /**
     * Whether a user is allowed to apply the action to the given model.
     *
     * By default, the action can be applied if the user is logged-in.
     *
     * @param TModel $model
     */
    public function authorize(?User $user, Model $model): bool
    {
        return (bool) $user;
    }

    /**
     * Whether the action should be listed in a menu for the given models.
     *
     * @param Collection<int, TModel> $models
     */
    public function shouldRender(Collection $models, ?string $context = null): bool
    {
        return true;
    }

    /**
     * Whether the action should present a confirmation step for these models.
     *
     * @param Collection<int, TModel> $models
     */
    public function shouldConfirm(Collection $models): bool
    {
        return $this->confirm;
    }

    /**
     * The label to be displayed in the action button.
     *
     * @param Collection<int, TModel> $models
     */
    abstract public function label(Collection $models): string;

    /**
     * The name of an icon to be displayed in the action button.
     *
     * @see \Waterhole\View\Components\Icon
     *
     * @param Collection<int, TModel> $models
     */
    public function icon(Collection $models): ?string
    {
        return null;
    }

    /**
     * Any extra attributes for the action button.
     *
     * @param Collection<int, TModel> $models
     */
    public function attributes(Collection $models): array
    {
        return [];
    }

    public function shortcut(): ?KeyboardShortcut
    {
        return null;
    }

    public function withRenderType(string $type): static
    {
        $clone = clone $this;
        $clone->renderType = $type;

        return $clone;
    }

    protected function renderType(): string
    {
        return $this->renderType;
    }

    /**
     * Render the action button.
     *
     * @param Collection<int, TModel> $models
     */
    public function render(Collection $models, array $attributes): HtmlString
    {
        // If the action requires confirmation, we will override the form's
        // method and action to take the user to the confirmation route.
        if ($confirm = $this->shouldConfirm($models)) {
            $defaultAttributes = ['data-turbo-frame' => 'modal'];
        }

        $attributes = (new ComponentAttributeBag($this->attributes($models)))
            ->merge($defaultAttributes ?? [])
            ->merge($attributes)
            ->merge($this->shortcutAttributes());

        if ($this->destructive) {
            $attributes = $attributes->class('color-danger');
        }

        $attributes = $attributes->except(['name', 'value'])->merge([
            'name' => $attributes->get('name', 'action_class'),
            'value' => (string) $attributes->get('value', static::class),
        ]);

        $content = $this->renderContent($models, $confirm);

        return new HtmlString(<<<html
                <button type="submit" $attributes>$content</button>
            html);
    }

    /**
     * Render the content of the action button.
     *
     * @param Collection<int, TModel> $models
     */
    protected function renderContent(Collection $models, bool $confirm = false): HtmlString
    {
        $type = $this->renderType();
        $label = e($this->label($models));
        $icon = ($iconName = $this->icon($models))
            ? svg($iconName, 'icon icon-' . $iconName)->toHtml()
            : '';

        $shortcut = $this->shortcut();

        if ($type === self::TYPE_MENU_ITEM) {
            $shortcutLabel = $shortcut
                ? Blade::renderComponent((new AnonymousComponent('waterhole::components.shortcut-label', [
                    'shortcut' => $shortcut,
                ]))->withAttributes([
                    'class' => 'menu-item__shortcut',
                ]))
                : '';

            $ellipsis = $confirm ? '...' : '';

            return new HtmlString("$icon <span>$label$ellipsis</span> $shortcutLabel");
        }

        $shortcutLabel = $shortcut
            ? Blade::renderComponent(
                new AnonymousComponent('waterhole::components.shortcut-label', [
                    'shortcut' => $shortcut,
                ]),
            )
            : '';
        $tooltip = "<ui-tooltip>$label $shortcutLabel</ui-tooltip>";

        if ($type === self::TYPE_ICON) {
            return new HtmlString($icon . $tooltip);
        }

        return new HtmlString("$icon <span>$label</span>" . ($shortcut ? $tooltip : ''));
    }

    protected function shortcutAttributes(): array
    {
        if ($shortcut = $this->shortcut()) {
            return ['data-shortcut-trigger' => $shortcut->id];
        }

        return [];
    }

    /**
     * Confirmation message or view to prompt the user with before the action
     * is run.
     *
     * @param Collection<int, TModel> $models
     */
    public function confirm(Collection $models): string|array|HtmlString|View|null
    {
        return null;
    }

    /**
     * Label to be displayed on the confirmation button.
     *
     * @param Collection<int, TModel> $models
     */
    public function confirmButton(Collection $models): string
    {
        return 'Confirm';
    }

    /**
     * Run the action on the given models.
     *
     * You can optionally return a response, such as a redirect or a file
     * download. If you don't return anything, Waterhole will keep the user on
     * the current page.
     *
     * @param Collection<int, TModel> $models
     */
    public function run(Collection $models)
    {
        return null;
    }

    /**
     * Stream partial updates to the page via Turbo Streams.
     *
     * Return an array of <turbo-stream> elements. The default implementation
     * gets streams from the model's `streamRemoved` method if the action is
     * destructive, and the `streamUpdated` method if it isn't.
     *
     * @see \Waterhole\View\TurboStream
     *
     * @param TModel $model
     */
    public function stream(Model $model): array
    {
        $method = $this->destructive ? 'streamRemoved' : 'streamUpdated';

        if (method_exists($model, $method)) {
            return $model->$method();
        }

        return [];
    }
}
