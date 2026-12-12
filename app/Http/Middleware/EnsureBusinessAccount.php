<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBusinessAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        if ($user->activeSellerSubscription() === null || ! $user->sellerProfile()->exists()) {
            return redirect()->route('seller.onboarding');
        }

        if (! $user->is_seller) {
            $user->forceFill(['is_seller' => true])->save();
        }

        $request->session()->put('app.workspace', 'business');

        return $next($request);
    }
}
