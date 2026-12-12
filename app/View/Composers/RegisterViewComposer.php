<?php

namespace App\View\Composers;

use App\Models\Country;
use App\Models\Setting;
use App\Services\Captcha\CaptchaRegistry;
use App\Services\Registration\ReferralService;
use App\Services\Registration\RegistrationChallenge;
use App\Support\Registration\RegistrationSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/** Prepares everything the register page needs, so the Blade file stays presentation-only. */
class RegisterViewComposer
{
    public function __construct(
        private RegistrationSettings $settings,
        private CaptchaRegistry $captcha,
        private RegistrationChallenge $challenge,
        private ReferralService $referrals,
    ) {
    }

    public function compose(View $view): void
    {
        $s = $this->settings;
        $provider = $this->captcha->active();
        $mode = $s->captchaMode();

        $closedMessage = null;
        if (! $s->enabled()) {
            $closedMessage = __('New registrations are paused. Please check back soon.');
        } elseif ($mode === 'required' && $provider === null && ! $this->captcha->bypassed()) {
            $closedMessage = __('Sign-up is temporarily unavailable while we finish a security upgrade. Please try again later.');
        }
        $open = $closedMessage === null;

        $policy = $s->countryPolicy();
        /** @var array<int, array<string, mixed>> $countryAttributes */
        $countryAttributes = Cache::remember("registration.countries.v2.{$policy}", 600, fn (): array => Country::query()
            ->select(['iso2', 'name', 'glyph'])
            ->where('is_active', true)->where('risk_level', '!=', 'blocked')
            ->when($policy === 'allowlist', fn ($q) => $q->where('allow_registration', true))
            ->orderBy('name')
            ->get()
            ->map(static fn (Country $country): array => $country->getAttributes())
            ->all());
        $countries = Country::hydrate($countryAttributes);

        $hint = strtoupper((string) request()->header('CF-IPCountry'));
        $default = $countries->contains('iso2', $hint) ? $hint : strtoupper((string) Setting::get('site.default_country', ''));
        if (! $countries->contains('iso2', $default)) {
            $default = '';
        }

        $refCode = null;
        if ($this->referrals->enabled()) {
            $candidate = ReferralService::normalize(request()->query('ref') ?? request()->cookie((string) config('registration.referral_cookie')));
            $refCode = $this->referrals->findUsable($candidate)?->code;
        }

        $view->with('reg', (object) [
            'open'            => $open,
            'closedMessage'   => $closedMessage,
            'challenge'       => $open ? $this->challenge->issue() : null,
            'captcha'         => ($open && $mode !== 'off') ? $provider : null,
            'honeypot'        => (string) config('registration.honeypot_field'),
            'challengeField'  => (string) config('registration.challenge_field'),
            'countries'       => $countries,
            'defaultCountry'  => $default,
            'collectUsername' => $s->collectUsername(),
            'passwordMin'     => $s->passwordMin(),
            'minAge'          => $s->minAge(),
            'requireTerms'    => $s->requireTerms(),
            'requireAge'      => $s->requireAgeConfirmation(),
            'termsUrl'        => $s->termsUrl(),
            'privacyUrl'      => $s->privacyUrl(),
            'referralEnabled' => $this->referrals->enabled(),
            'referralCode'    => $refCode,
        ]);
    }
}