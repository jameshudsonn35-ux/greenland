<?php

namespace App\Http\Controllers\Page;

use Illuminate\Contracts\View\View;

class HomeController extends PublicPageController
{
    public function __invoke(): View
    {
        $page = $this->publishedPage('home');

        return view('welcome', [
            'page' => $page,
            'meta' => $this->metadata($page, []),
        ]);
    }
}
