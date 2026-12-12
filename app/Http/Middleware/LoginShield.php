<?php

namespace App\Http\Middleware;

use App\Services\Login\LoginGuard;
use App\Support\Login\LoginSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Runs the pre-password checks on POST /login only. */
class LoginShield
{
    public function __construct(private LoginGuard $guard, private LoginSettings $settings)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('POST') || ! $request->routeIs('login.store')) {
            return $next($request);
        }

        $message = $this->guard->inspect($request);

        if ($message !== null) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => $message]);
        }

        if (! $this->settings->allowRemember()) {
            $request->request->remove('remember');
        }

        return $next($request);
    }
}