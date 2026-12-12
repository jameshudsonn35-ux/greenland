<?php

namespace App\View\Components\ServicesPage;

use App\Models\Page;
use App\Support\Cms\ServicesPageContent;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Preview extends Component
{
    public ?Page $page;

    /** @var array<string,array<string,mixed>> */
    public array $sections;

    public function __construct(ServicesPageContent $content, ?Page $page = null)
    {
        $this->page = $page;
        $this->sections = $content->resolve($page?->slug ?? 'services');
    }

    public function render(): View
    {
        return view('components.services-page.preview');
    }
}
