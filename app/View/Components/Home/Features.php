<?php

namespace App\View\Components\Home;

use App\Support\Cms\FeaturesContent;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Features extends Component
{
    public array $section;

    public function __construct(FeaturesContent $content, string $page = 'home')
    {
        $this->section = $content->resolve($page);
    }

    public function shouldRender(): bool
    {
        return $this->section['features'] !== [] || $this->section['services'] !== [];
    }

    public function render(): View
    {
        return view('components.home.features');
    }
}
