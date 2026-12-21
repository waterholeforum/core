<?php

declare(strict_types=1);

namespace Waterhole\Http\Controllers;

use HotwiredLaravel\TurboLaravel\Http\TurboResponseFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Waterhole\Actions\Action;
use Waterhole\Extend\Core\Actions;
use Waterhole\Models\Model;
use Waterhole\View\Components\Alert;
use Waterhole\View\TurboStream;

use function Waterhole\return_url;

/**
 * Controller for endpoints related to the Actions system.
 */
class ActionsController extends Controller
{
    /**
     * Render the contents of the actions menu for a set of models.
     */
    public function menu(Request $request)
    {
        $models = $this->getModels($request);

        $actions = resolve(Actions::class)
            ->actionsFor($models, context: $request->input('context'))
            ->renderable();

        return view('waterhole::actions.menu', compact('actions', 'models'));
    }

    /**
     * Prompt the user to confirm that they want to run an action.
     *
     * This view displays a dialog with a form containing the action's custom
     * confirmation body, and buttons to confirm the action or go back to the
     * previous page.
     */
    public function confirm(Request $request)
    {
        $models = $this->getModels($request);
        $action = $this->getAction($models, $request);

        abort_unless($action->shouldConfirm($models), 404);

        return view('waterhole::actions.confirm', [
            'action' => $action,
            'actionable' => $request->input('actionable'),
            'models' => $models,
            'returnUrl' => return_url(),
        ]);
    }

    /**
     * Run an action.
     */
    public function run(Request $request)
    {
        $models = $this->getModels($request);
        $action = $this->getAction($models, $request);
        $params = $request->only(['actionable', 'action_class', 'return', 'context', 'id']);
        $confirmationUrl = $action->shouldConfirm($models)
            ? route('waterhole.actions.create', $params)
            : null;

        if ($confirmationUrl && !$request->has('confirmed')) {
            return redirect($confirmationUrl)->withInput();
        }

        try {
            $response = $action->run($models);
        } catch (ValidationException $exception) {
            throw $confirmationUrl ? $exception->redirectTo($confirmationUrl) : $exception;
        }

        // If the client supports Turbo Streams, we will return streams for
        // each of the actioned models from the action class. We will also
        // add on streams for any alerts that the action may have flashed.
        if (
            $request->wantsTurboStream() && ($streams = $models->flatMap(
                fn($item) => $action->stream($item),
            )->all())
        ) {
            foreach (['success', 'warning', 'danger'] as $type) {
                if ($message = session()->get($type)) {
                    $streams[] = TurboStream::append((new Alert($type, $message))->withAttributes([
                        'data-key' => "flash-$type",
                    ]), '#alerts');
                }
            }

            session()->ageFlashData();

            return TurboResponseFactory::makeStream(implode(PHP_EOL, $streams));
        }

        if ($response) {
            return $response;
        }

        return redirect(return_url());
    }

    /**
     * Retrieve the model instances that are to be actioned.
     *
     * The model instances are retrieved based on the model class name in the
     * "actionable" input and the "id" inputs in the form submission.
     *
     * @return Collection<int, Model>
     */
    private function getModels(Request $request): Collection
    {
        $actionable = $request->input('actionable');

        $actions = resolve(Actions::class);

        if (
            !$actionable
            || !class_exists($actionable)
            || !is_subclass_of($actionable, Model::class)
            || !$actions->hasList($actionable)
        ) {
            abort(400, "The actionable [$actionable] does not exist");
        }

        $models = $actionable::findMany((array) $request->input('id'));

        if (!$models->count()) {
            abort(400, 'No models found.');
        }

        return $models;
    }

    /**
     * Get an instance of the action that is to be applied.
     *
     * The action that is to be applied is specified in the "action_class"
     * input. However, before instantiating it, we ensure that it is one of
     * the registered actions that is allowed to be applied to these models.
     */
    private function getAction(Collection $models, Request $request): Action
    {
        $actions = resolve(Actions::class)->actionsFor($models);
        $requestedAction = $request->get('action_class');

        foreach ($actions as $action) {
            if (get_class($action) === $requestedAction) {
                return $action;
            }
        }

        abort(403, 'This action cannot be applied to these models.');
    }
}
