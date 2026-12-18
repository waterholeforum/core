<?php

declare(strict_types=1);

namespace Waterhole\View\Components;

use Illuminate\Support\Collection;
use Illuminate\View\Component;
use Waterhole\Models\Model;
use Waterhole\Models\ReactionType;
use Waterhole\View\Components\Concerns\Streamable;

class ReactionsCondensed extends Component
{
    use Streamable;

    public Model $model;
    public Collection $reactionTypes;
    public int $count;
    protected Collection $reactionCounts;

    public function __construct(Model $model, ?ReactionType $except = null)
    {
        $this->model = $model;
        // @phpstan-ignore property.notFound (any model using Reactable)
        $this->reactionCounts = $model->reactionCounts->keyBy('id');
        $this->reactionTypes = new Collection();
        // @phpstan-ignore method.notFound (any model using Reactable)
        $reactionSet = $model->reactionSet();

        if ($reactionSet?->exists) {
            $this->reactionTypes = $reactionSet
                ->reactionTypes
                ->filter(
                    fn(ReactionType $type) => !$type->is($except) && $this->reactionCount($type),
                )
                ->sortByDesc($this->reactionCount(...));
        }

        $this->count = $this->reactionTypes->sum($this->reactionCount(...));
    }

    public function shouldRender(): bool
    {
        return (bool) count($this->reactionTypes);
    }

    public function reactionCount(ReactionType $reactionType): int
    {
        return $this->reactionCounts->get($reactionType->id)->count ?? 0;
    }

    public function render()
    {
        return $this->view('waterhole::components.reactions-condensed');
    }
}
