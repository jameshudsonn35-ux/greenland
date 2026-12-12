<?php

namespace App\View\Components\Safety;

use App\Models\Page;
use App\Support\Cms\SafetyPageContent;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Preview extends Component
{
    public ?Page $page;

    /** @var array<string,array<string,mixed>> */
    public array $sections;

    public function __construct(SafetyPageContent $content, ?Page $page = null)
    {
        $this->page = $page;
        $this->sections = $content->resolve($page?->slug ?? 'safety');
    }

    public function render(): View
    {
        return view('components.safety.preview');
    }
}
