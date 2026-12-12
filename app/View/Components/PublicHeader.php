<?php

namespace App\View\Components;

use App\Support\Navigation\PublicNavigation;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class PublicHeader extends Component
{
    /** @param string|null $current id of the nav item to mark as current; null = detect from the URL */
    public function __construct(public ?string $current = null)
    {
    }

    public function render(): View
    {
        return view('components.public-header', [
            'header' => app(PublicNavigation::class)->header($this->current),
        ]);
    }
}