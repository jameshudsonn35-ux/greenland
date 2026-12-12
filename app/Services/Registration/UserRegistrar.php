<?php

namespace App\Services\Registration;

use App\Models\ReferralCode;
use App\Models\Setting;
use App\Models\User;
use App\Support\Registration\EmailPolicy;
use App\Support\Registration\RegistrationContext;
use App\Support\Registration\RegistrationSettings;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Throwable;

/** Creates the user and everything attached to it in ONE transaction. */
class UserRegistrar
{
    public function __construct(private RegistrationSettings $settings, private ReferralService $referrals)
    {
    }

    public function register(array $data, RegistrationContext $ctx): User
    {
        try {
            return DB::transaction(fn () => $this->create($data, $ctx));
        } catch (UniqueConstraintViolationException) {
            // Two requests raced past validation. The database is the final referee.
            throw ValidationException::withMessages([
                'email' => __('This email address or username is already in use.'),
            ]);
        }
    }

    private function create(array $data, RegistrationContext $ctx): User
    {
        $s = $this->settings;
        $now = now();

        $referral = null;
        if ($this->referrals->enabled() && filled($data['referral_code'] ?? null)) {
            $referral = ReferralCode::query()->with('user')->where('code', $data['referral_code'])->lockForUpdate()->first();
            if ($referral && ! $this->referrals->isUsable($referral)) {
                $referral = null;
            }
        }

        $marketing = (bool) ($data['marketing'] ?? false);
        $termsAccepted = $s->requireTerms();

        $user = new User();
        $user->forceFill([
            'name'                     => $data['name'],
            'username'                 => $data['username'] ?? null,
            'email'                    => EmailPolicy::normalize($data['email']),
            'email_canonical'          => EmailPolicy::canonical($data['email']),
            'password'                 => Hash::make($data['password']),
            'country_code'             => $data['country_code'],
            'locale'                   => mb_substr((string) app()->getLocale(), 0, 10),
            'display_currency'         => (string) Setting::get('currency.default_display', 'USD'),
            'theme'                    => in_array(Setting::get('theme.default_mode'), ['light', 'dark', 'system'], true)
                ? Setting::get('theme.default_mode') : 'system',
            'status'                   => 'active',
            'is_seller'                => false,
            'referral_code'            => $this->referrals->newCode(),
            'registration_ip'          => $ctx->ip,
            'registration_ip_hash'     => $ctx->ipHash,
            'registration_subnet_hash' => $ctx->subnetHash,
            'registration_user_agent'  => $ctx->userAgent,
            'registration_country'     => $ctx->countryHint,
            'terms_accepted_at'        => $termsAccepted ? $now : null,
            'terms_version'            => $termsAccepted ? $s->termsVersion() : null,
            'privacy_accepted_at'      => $now,
            'privacy_version'          => $s->privacyVersion(),
            'marketing_consent_at'     => $marketing ? $now : null,
        ])->save();

        // Proof of consent (append-only).
        $consents = [['privacy', $s->privacyVersion()]];
        if ($termsAccepted) {
            $consents[] = ['terms', $s->termsVersion()];
        }
        if ($s->requireAgeConfirmation()) {
            $consents[] = ['age_confirmation', (string) $s->minAge()];
        }
        if ($marketing) {
            $consents[] = ['marketing', null];
        }

        DB::table('user_consents')->insert(array_map(fn ($c) => [
            'user_id'     => $user->id,
            'type'        => $c[0],
            'version'     => $c[1],
            'granted'     => true,
            'source'      => 'registration',
            'ip_address'  => $ctx->ip,
            'user_agent'  => $ctx->userAgent,
            'recorded_at' => $now,
        ], $consents));

        // Notification preferences. Marketing mail only with consent. Security mail is always on.
        $prefs = [];
        foreach ($s->notificationCategories() as $category) {
            $isMarketing = in_array($category, ['promo', 'marketing'], true);
            $prefs[] = [
                'notifiable_type' => $user->getMorphClass(),
                'notifiable_id'   => $user->id,
                'category'        => $category,
                'database'        => true,
                'mail'            => $isMarketing ? $marketing : true,
                'sms'             => false,
                'push'            => false,
                'created_at'      => $now,
                'updated_at'      => $now,
            ];
        }
        if ($prefs) {
            DB::table('notification_preferences')->insert($prefs);
        }

        // The user's own shareable referral code.
        ReferralCode::create(['user_id' => $user->id, 'code' => $user->referral_code]);

        // Who referred them (if anyone).
        if ($referral) {
            $source = ($ctx->referralCookie !== null && $ctx->referralCookie === $referral->code) ? 'link' : 'manual';
            $attribution = $this->referrals->attribute($user, $referral, $ctx, $source);

            if ($attribution->status === 'attributed') {
                $user->forceFill(['referred_by' => $referral->user_id])->save();
            }
        }

        try {
            activity('registration')->performedOn($user)
                ->withProperties(['country' => $user->country_code, 'referred' => (bool) $referral])
                ->log('registered');
        } catch (Throwable $e) {
            report($e);   // an audit-log hiccup must not undo a valid registration
        }

        return $user;
    }
}