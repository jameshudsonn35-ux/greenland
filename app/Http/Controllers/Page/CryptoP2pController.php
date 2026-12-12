<?php

namespace App\Http\Controllers\Page;

use App\Support\Cms\CryptoP2pContent;
use Illuminate\Contracts\View\View;

class CryptoP2pController extends PublicPageController
{
    public function __invoke(CryptoP2pContent $content): View
    {
        $page = $this->publishedPage('crypto-p2p');

        return view('crypto-p2p', [
            'page' => $page,
            'meta' => $this->metadata($page, (array) config('greenland.crypto_p2p.meta', [])),
            'sections' => $content->resolve(),
        ]);
    }
}
