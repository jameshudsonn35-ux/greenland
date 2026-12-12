<?php

namespace App\View\Components\Home;

use App\Support\Cms\ActionsContent;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Actions extends Component
{
    public array $section;

    public function __construct(ActionsContent $content, string $page = 'home')
    {
        $this->section = $content->resolve($page);
    }

    public function shouldRender(): bool
    {
        return $this->section['actions'] !== [];
    }

    public function render(): View
    {
        return view('components.home.actions');
    }
}
