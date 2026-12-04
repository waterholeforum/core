<?php

declare(strict_types=1);

namespace Waterhole\View\Components;

use Illuminate\Support\Collection;
use Illuminate\View\Component;
use Waterhole\Models\Post;

class PostBreadcrumbs extends Component
{
    public Collection $breadcrumbs;

    public function __construct(
        public Post $post,
    ) {
        $this->breadcrumbs = $post->channel->structure->breadcrumbs();
    }

    public function render()
    {
        return $this->view('waterhole::components.post-breadcrumbs');
    }
}
