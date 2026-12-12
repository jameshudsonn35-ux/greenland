<?php

namespace App\View\Components\Home;

use App\Support\Cms\ServicesContent;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Services extends Component
{
    /** @var array<string,mixed> */
    public array $section;

    public function __construct(ServicesContent $content, string $page = 'home')
    {
        $this->section = $content->resolve($page);
    }

    public function shouldRender(): bool
    {
        return $this->section['services'] !== [];
    }

    public function render(): View
    {
        return view('components.home.services');
    }
}
