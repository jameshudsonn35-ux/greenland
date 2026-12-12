<?php

namespace App\Http\Controllers\Marketplace;

use App\Http\Controllers\Controller;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class SellerStoreController extends Controller
{
    public function owner(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $merchant = $user->sellerProfile()
            ->with('user:id,name,avatar')
            ->firstOrFail();

        return response()->view('marketplace.store', ['merchant' => $merchant])
            ->withHeaders([
                'Cache-Control' => 'private, no-cache, must-revalidate',
                'Vary' => 'Cookie',
            ]);
    }

    public function show(Request $request, string $slug): Response|RedirectResponse
    {
        abort_unless(setting_bool('services.marketplace_listings.enabled', true), 404);

        if ($request->user() === null && ! setting_bool('catalog.public_browsing', true)) {
            return redirect()->guest(route('login'));
        }

        $merchant = SellerProfile::query()
            ->with('user:id,name,avatar')
            ->where('slug', $slug)
            ->whereHas('user')
            ->firstOrFail();

        $isOwner = $request->user()?->getKey() === $merchant->user_id;

        abort_unless($merchant->status === 'active' || $isOwner, 404);

        return response()->view('marketplace.store', ['merchant' => $merchant])
            ->withHeaders([
                'Cache-Control' => 'private, no-cache, must-revalidate',
                'Vary' => 'Cookie',
            ]);
    }
}
