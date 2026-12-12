<?php

namespace App\Http\Middleware;

use App\Services\Registration\ReferralService;
use App\Support\Registration\RegistrationSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Remembers ?ref=CODE for the attribution window. The code is verified again at sign-up. */
class CaptureReferral
{
    public function __construct(private RegistrationSettings $settings)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethod('GET') || ! $request->query->has('ref') || ! $this->settings->referralsEnabled()) {
            return $response;
        }

        $code = ReferralService::normalize($request->query('ref'));

        if ($code !== null) {
            $response->headers->setCookie(cookie(
                (string) config('registration.referral_cookie'),
                $code,
                $this->settings->attributionDays() * 1440,
                '/',
                null,
                $request->isSecure(),
                true,      // HttpOnly
                false,
                'lax'
            ));
        }

        return $response;
    }
}