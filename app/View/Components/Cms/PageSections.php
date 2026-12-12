<?php

namespace App\View\Components\Cms;

use App\Models\Page;
use App\Support\Cms\PageSectionRenderer;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class PageSections extends Component
{
    /** @var array<int, array<string, mixed>> */
    public array $sections;

    /**
     * @param  array<string, mixed>  $content
     */
    public function __construct(
        PageSectionRenderer $renderer,
        ?Page $page = null,
        string $template = 'default',
        array $content = [],
    ) {
        $this->sections = $renderer->render($page, $template, $content);
    }

    public function render(): View
    {
        return view('components.cms.page-sections');
    }
}
