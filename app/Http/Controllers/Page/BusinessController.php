<?php

namespace App\Http\Controllers\Page;

use App\Support\Cms\BusinessPageContent;
use Illuminate\Contracts\View\View;

class BusinessController extends PublicPageController
{
    public function __invoke(BusinessPageContent $content): View
    {
        $page = $this->publishedPage('business');

        return view('business', [
            'page' => $page,
            'meta' => $this->metadata($page, (array) config('greenland.business_page.meta', [])),
            'sections' => $content->resolve(),
        ]);
    }
}
