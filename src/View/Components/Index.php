<?php

declare(strict_types=1);

namespace Waterhole\View\Components;

use Illuminate\Support\Collection;
use Illuminate\View\Component;
use Waterhole\Models\Model;
use Waterhole\Models\Structure;

class Index extends Component
{
    public Collection $breadcrumbs;
    public ?Model $content;

    public function __construct(
        public ?Structure $activeNode = null,
    ) {
        $this->content = $this->activeNode?->content;

        $this->breadcrumbs = $this->activeNode?->breadcrumbs() ?? collect();
    }

    public function render()
    {
        return $this->view('waterhole::components.index');
    }
}
