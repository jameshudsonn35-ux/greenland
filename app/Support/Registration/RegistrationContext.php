<?php

namespace App\Support\Registration;

use App\Services\Registration\ReferralService;
use Illuminate\Http\Request;

final class RegistrationContext
{
    public function __construct(
        public readonly string $ip,
        public readonly string $ipHash,
        public readonly string $subnetHash,
        public readonly string $userAgent,
        public readonly string $userAgentHash,
        public readonly ?string $countryHint,
        public readonly ?string $referralCookie,
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        $ip = (string) ($request->ip() ?? '0.0.0.0');
        if (preg_match('/^::ffff:(\d+\.\d+\.\d+\.\d+)$/i', $ip, $m)) {
            $ip = $m[1];                                   // IPv4-mapped IPv6
        }

        $ua = mb_substr(trim((string) $request->userAgent()), 0, 255);

        $hint = strtoupper((string) $request->header('CF-IPCountry'));
        $hint = (preg_match('/^[A-Z]{2}$/', $hint) && ! in_array($hint, ['XX', 'T1'], true)) ? $hint : null;

        return new self(
            $ip,
            Fingerprint::hash($ip),
            Fingerprint::hash(Fingerprint::subnet($ip)),
            $ua,
            Fingerprint::hash($ua),
            $hint,
            ReferralService::normalize($request->cookie((string) config('registration.referral_cookie'))),
        );
    }
}