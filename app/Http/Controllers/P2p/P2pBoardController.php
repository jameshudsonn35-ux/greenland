<?php

namespace App\Http\Controllers\P2p;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

final class P2pBoardController extends Controller
{
    public function __invoke(): Response
    {
        abort_unless(setting_bool('p2p.enabled', false), 404);

        return response()->view('p2p.index')
            ->withHeaders(['Cache-Control' => 'private, no-cache, must-revalidate', 'Vary' => 'Cookie']);
    }
}
