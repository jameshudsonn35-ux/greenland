<?php

namespace App\Http\Middleware;

use App\Services\Registration\RegistrationGuard;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Runs the anti-abuse checks on POST /register only. */
class RegistrationShield
{
    public function __construct(private RegistrationGuard $guard)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('POST') || ! $request->routeIs('register.store')) {
            return $next($request);
        }

        $message = $this->guard->inspect($request);

        if ($message !== null) {
            return back()
                ->withInput($request->except([
                    'password', 'password_confirmation', (string) config('registration.honeypot_field'),
                    (string) config('registration.challenge_field'),
                    'cf-turnstile-response', 'h-captcha-response', 'g-recaptcha-response',
                ]))
                ->withErrors(['registration' => $message]);
        }

        return $next($request);
    }
}