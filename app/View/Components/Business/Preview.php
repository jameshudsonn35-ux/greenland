<?php

namespace App\View\Components\Business;

use App\Models\Page;
use App\Support\Cms\BusinessPageContent;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Preview extends Component
{
    public ?Page $page;

    /** @var array<string,array<string,mixed>> */
    public array $sections;

    public function __construct(BusinessPageContent $content, ?Page $page = null)
    {
        $this->page = $page;
        $this->sections = $content->resolve($page?->slug ?? 'business');
    }

    public function render(): View
    {
        return view('components.business.preview');
    }
}
