<?php

namespace App\Http\Controllers\Page;

use App\Support\Cms\ServicesPageContent;
use Illuminate\Contracts\View\View;

class ServicesController extends PublicPageController
{
    public function __invoke(ServicesPageContent $content): View
    {
        $page = $this->publishedPage('services');

        return view('services', [
            'page' => $page,
            'meta' => $this->metadata($page, (array) config('greenland.services_page.meta', [])),
            'sections' => $content->resolve(),
        ]);
    }
}
