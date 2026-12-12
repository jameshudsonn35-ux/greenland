<?php

namespace App\View\Components\Crypto;

use App\Models\Page;
use App\Support\Cms\CryptoP2pContent;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Preview extends Component
{
    public ?Page $page;

    /** @var array<string,mixed> */
    public array $sections;

    public function __construct(CryptoP2pContent $content, ?Page $page = null)
    {
        $this->page = $page;
        $this->sections = $content->resolve($page?->slug ?? 'crypto-p2p');
    }

    public function render(): View
    {
        return view('components.crypto.preview');
    }
}
