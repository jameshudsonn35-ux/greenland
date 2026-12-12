<?php

namespace App\Http\Controllers\Page;

use App\Support\Cms\SafetyPageContent;
use Illuminate\Contracts\View\View;

class SafetyController extends PublicPageController
{
    public function __invoke(SafetyPageContent $content): View
    {
        $page = $this->publishedPage('safety');

        return view('safety', [
            'page' => $page,
            'meta' => $this->metadata($page, (array) config('greenland.safety_page.meta', [])),
            'sections' => $content->resolve(),
        ]);
    }
}
