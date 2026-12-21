<?php

declare(strict_types=1);

namespace Waterhole\View\Components;

use Illuminate\View\Component;

use function Waterhole\internal_url;
use function Waterhole\return_url;

class Cancel extends Component
{
    public string $url;

    public function __construct(?string $default = null)
    {
        $this->url = internal_url(old('return')) ?? return_url($default);
    }

    public function render()
    {
        return $this->view('waterhole::components.cancel');
    }
}
