<?php

namespace App\View\Components\Home;

use App\Support\Cms\HowItWorksContent;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class HowItWorks extends Component
{
    public array $how;

    public function __construct(HowItWorksContent $content, string $page = 'home')
    {
        $this->how = $content->resolve($page);
    }

    public function shouldRender(): bool
    {
        return $this->how['steps'] !== [];
    }

    public function render(): View
    {
        return view('components.home.how-it-works');
    }
}