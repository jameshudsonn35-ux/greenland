<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmailIsVerifiedWhenRequired
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! ($user instanceof MustVerifyEmail) || ! setting_bool('auth.email_verification_required', true)) {
            return $next($request);
        }

        if ($user->hasVerifiedEmail()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'error' => 'EMAIL_NOT_VERIFIED',
                'message' => __('Your email address is not verified.'),
                'verify_url' => route('verification.notice'),
            ], 403);
        }

        return redirect()
            ->route('verification.notice')
            ->with('status', __('Please verify your email address to continue.'));
    }
}
