<?php

namespace App\Http\Controllers\Page;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class StatusController extends Controller
{
    public function __invoke(): View
    {
        return view('status');
    }
}
