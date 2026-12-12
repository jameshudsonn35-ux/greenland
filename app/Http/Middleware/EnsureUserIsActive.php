<?php

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! ($user instanceof User)) {
            return $next($request);
        }

        $rawStatus = $user->getRawOriginal('status');
        $status = is_string($rawStatus)
            ? UserStatus::tryFrom(strtolower(trim($rawStatus)))
            : null;

        if ($status === UserStatus::Active) {
            return $next($request);
        }

        $reason = match ($status) {
            UserStatus::Suspended => __('Your account is suspended. Contact support for assistance.'),
            UserStatus::Banned => __('Your account has been permanently banned.'),
            default => __('Your account cannot access this area.'),
        };

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json([
                'error' => 'ACCOUNT_NOT_ACTIVE',
                'message' => $reason,
            ], 403);
        }

        return redirect()
            ->route('login')
            ->with('status', $reason);
    }
}
