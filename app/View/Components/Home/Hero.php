<?php

namespace App\View\Components\Home;

use App\Support\Cms\HeroContent;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Hero extends Component
{
    public array $hero;

    public function __construct(HeroContent $content, string $page = 'home')
    {
        $this->hero = $content->resolve($page);
    }

    public function shouldRender(): bool
    {
        return $this->hero['slides'] !== [];
    }

    public function render(): View
    {
        return view('components.home.hero');
    }
}