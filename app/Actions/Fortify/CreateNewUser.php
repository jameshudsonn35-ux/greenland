<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Rules\Registration\HumanName;
use App\Rules\Registration\StrongPassword;
use App\Rules\Registration\Username;
use App\Rules\Registration\ValidEmailAddress;
use App\Services\Registration\ReferralService;
use App\Services\Registration\RegistrationAttemptLog;
use App\Services\Registration\UserRegistrar;
use App\Support\Registration\EmailPolicy;
use App\Support\Registration\RegistrationContext;
use App\Support\Registration\RegistrationSettings;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    public function __construct(
        private RegistrationSettings $settings,
        private UserRegistrar $registrar,
        private ReferralService $referrals,
        private RegistrationAttemptLog $attempts,
    ) {
    }

    /**
     * Validate and create a newly registered user.
     * The bot and abuse checks already ran in the RegistrationShield middleware.
     *
     * @param  array<string, mixed>  $input
     */
    public function create(array $input): User
    {
        $ctx = RegistrationContext::fromRequest(request());
        $input = $this->normalize($input);

        try {
            $validated = Validator::make($input, $this->rules($input), $this->messages(), $this->attributes())->validate();
            $user = $this->registrar->register($validated, $ctx);
        } catch (ValidationException $e) {
            $this->attempts->record($ctx, 'rejected', 'validation', $input['email'] ?? null);

            throw $e;
        }

        $this->attempts->record($ctx, 'success', null, $user->email);

        return $user;
    }

    /** Clean everything BEFORE validating, and keep only what we expect. */
    private function normalize(array $input): array
    {
        $username = mb_strtolower(trim((string) ($input['username'] ?? '')));

        return [
            'name'                  => $this->cleanText($input['name'] ?? '', 200),
            'username'              => mb_substr($username, 0, 60),
            'email'                 => mb_substr(EmailPolicy::normalize((string) ($input['email'] ?? '')), 0, 300),
            'password'              => is_string($input['password'] ?? null) ? $input['password'] : '',
            'password_confirmation' => is_string($input['password_confirmation'] ?? null) ? $input['password_confirmation'] : '',
            'country_code'          => strtoupper(trim((string) ($input['country_code'] ?? ''))),
            'referral_code'         => ReferralService::normalize($input['referral_code'] ?? null),
            'terms'                 => $input['terms'] ?? null,
            'privacy'               => $input['privacy'] ?? null,
            'age_confirmation'      => $input['age_confirmation'] ?? null,
            'marketing'             => filter_var($input['marketing'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ];
    }

    /** Removes control, zero-width and bidi-override characters, normalises Unicode, collapses spaces. */
    private function cleanText(mixed $value, int $limit): string
    {
        $value = is_string($value) ? $value : '';
        $value = preg_replace('/[\p{Cc}\x{200B}\x{200E}\x{200F}\x{202A}-\x{202E}\x{2060}-\x{206F}\x{FEFF}]/u', '', $value) ?? '';

        if (class_exists(\Normalizer::class)) {
            $value = \Normalizer::normalize($value, \Normalizer::FORM_C) ?: $value;
        }

        return Str::squish(mb_substr($value, 0, $limit));
    }

    private function rules(array $input): array
    {
        $s = $this->settings;

        $emailLocal = Str::before((string) $input['email'], '@');

        $password = [
            'required', 'string', 'confirmed',
            new StrongPassword($s->passwordMin(), [$input['name'], $input['username'], $emailLocal]),
        ];
        if (app()->isProduction() && $s->checkBreached()) {
            // Sends only the first 5 characters of a hash to the breach database.
            $password[] = Password::min($s->passwordMin())->uncompromised(3);
        }

        $rules = [
            'name'         => ['required', 'string', new HumanName()],
            'email'        => ['required', 'string', new ValidEmailAddress()],
            'password'     => $password,
            'country_code' => ['required', 'string', 'size:2', Rule::exists('countries', 'iso2')->where(function ($query) use ($s) {
                $query->where('is_active', true)->where('risk_level', '!=', 'blocked');
                if ($s->countryPolicy() === 'allowlist') {
                    $query->where('allow_registration', true);
                }
            })],
            'privacy'      => ['accepted'],
            'marketing'    => ['sometimes', 'boolean'],
        ];

        if ($s->collectUsername()) {
            $rules['username'] = ['required', 'string', new Username()];
        }
        if ($s->requireTerms()) {
            $rules['terms'] = ['accepted'];
        }
        if ($s->requireAgeConfirmation()) {
            $rules['age_confirmation'] = ['accepted'];
        }
        if ($this->referrals->enabled()) {
            $rules['referral_code'] = ['nullable', 'string', function (string $attribute, mixed $value, \Closure $fail) {
                if ($value !== null && $this->referrals->findUsable((string) $value) === null) {
                    $fail(__('That referral code is not valid.'));
                }
            }];
        }

        return $rules;
    }

    private function messages(): array
    {
        return [
            'privacy.accepted'          => __('You must accept the Privacy Policy to create an account.'),
            'terms.accepted'            => __('You must accept the Terms of Service to create an account.'),
            'age_confirmation.accepted' => __('You must confirm that you meet the minimum age to use Greenland.'),
            'country_code.exists'       => __('Sign-up is not available for that country.'),
            'password.confirmed'        => __('The password confirmation does not match.'),
        ];
    }

    private function attributes(): array
    {
        return ['country_code' => __('country'), 'age_confirmation' => __('age confirmation')];
    }
}