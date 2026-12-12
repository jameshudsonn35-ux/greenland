<?php

namespace Database\Seeders;

use App\Models\Provider;
use App\Models\ProviderAccount;
use App\Models\ProviderCapability;
use App\Services\Boost\Adapters\SmmPanelV2Adapter;
use App\Services\Captcha\Adapters\HCaptchaAdapter;
use App\Services\Captcha\Adapters\RecaptchaAdapter;
use App\Services\Captcha\Adapters\TurnstileAdapter;
use App\Services\Providers\Bills\Adapters\VtpassBillPaymentAdapter;
use App\Services\Providers\Domains\Adapters\CloudflareRegistrarAdapter;
use App\Services\Providers\Domains\Adapters\DynadotRegistrarAdapter;
use App\Services\Providers\Domains\Adapters\GoDaddyRegistrarAdapter;
use App\Services\Providers\Domains\Adapters\NamecheapRegistrarAdapter;
use App\Services\Providers\Domains\Adapters\NameSiloRegistrarAdapter;
use App\Services\Providers\Domains\Adapters\OpenSrsRegistrarAdapter;
use App\Services\Providers\Domains\Adapters\PorkbunRegistrarAdapter;
use App\Services\Providers\Domains\Adapters\ResellerClubRegistrarAdapter;
use App\Services\Providers\Domains\Adapters\SpaceshipRegistrarAdapter;
use App\Services\Providers\Numbers\Adapters\PvapinsAdapter;
use App\Services\Providers\Proxies\Adapters\IproyalResidentialAdapter;
use Illuminate\Database\Seeder;

/**
 * Catalogue of third-party providers, grouped by what they do. Idempotent and NON-DESTRUCTIVE:
 *  - existing provider rows are never renamed or re-pointed; a newly added adapter enables only its new integration;
 *  - providers WITHOUT an adapter class are seeded DISABLED (they are leads, not integrations);
 *  - providers WITH an adapter are enabled unless they require manual activation, and are skipped at runtime if their .env keys are empty;
 *  - API keys never live here: only the NAMES of the .env variables are stored.
 *
 * To add providers: add rows to a group method below, or create a new group method and list it in definitions().
 */
class ProviderCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $count = 0;

        foreach ($this->definitions() as $definition) {
            $this->sync($definition);
            $count++;
        }

        $this->command?->info("Provider catalogue processed: {$count} providers.");
    }

    /** @param array<string, mixed> $def */
    protected function sync(array $def): void
    {
        $adapter = $def['adapter'] ?? null;
        $requiresManualActivation = (bool) ($def['requires_manual_activation'] ?? false);

        $provider = Provider::firstOrNew(['slug' => $def['slug']]);
        $newIntegration = ! $provider->exists || ($adapter !== null && blank($provider->adapter_class));

        if (! $provider->exists) {
            $provider->forceFill([
                'name' => $def['name'],
                'website_url' => $def['website'] ?? null,
                'docs_url' => $def['docs'] ?? null,
                'adapter_class' => $adapter,
                'notes' => $def['note'] ?? null,
                'is_enabled' => $adapter !== null && ! $requiresManualActivation,
            ])->save();
        } elseif ($adapter !== null && blank($provider->adapter_class)) {
            $attributes = [
                'adapter_class' => $adapter,
                'notes' => $def['note'] ?? $provider->notes,
            ];

            if (! $requiresManualActivation) {
                $attributes['is_enabled'] = true;
            }

            $provider->forceFill($attributes)->save();
        }

        foreach ($def['capabilities'] as $capabilityDefinition) {
            [$capability, $priority] = $capabilityDefinition;
            $countryCode = strtoupper((string) ($capabilityDefinition[2] ?? '*'));

            $row = ProviderCapability::firstOrCreate(
                ['provider_id' => $provider->id, 'capability' => $capability, 'country_code' => $countryCode],
                ['is_enabled' => $adapter !== null && ! $requiresManualActivation, 'priority' => $priority]
            );

            if ($newIntegration && $adapter !== null && ! $requiresManualActivation && ! $row->is_enabled) {
                $row->forceFill(['is_enabled' => true])->save();
            }

            if ($countryCode === '*'
                && $adapter !== null
                && in_array($capability, $def['default'] ?? [], true)
                && $row->is_enabled) {
                $this->ensureDefault($row);
            }
        }

        $accountDefinitions = $def['accounts'] ?? [];

        if ($accountDefinitions === [] && ! empty($def['env'])) {
            $accountDefinitions = ['production' => $def['env']];
        }

        if ($adapter !== null) {
            foreach ($accountDefinitions as $environment => $credentialRefs) {
                if (! is_string($environment) || ! is_array($credentialRefs) || $credentialRefs === []) {
                    continue;
                }

                $account = ProviderAccount::firstOrNew([
                    'provider_id' => $provider->id,
                    'environment' => $environment,
                ]);
                $account->forceFill([
                    'label' => $account->label ?: ucfirst($environment).' API keys',
                    'credential_refs' => $credentialRefs,
                ]);
                if (! $account->exists) {
                    $account->status = 'unverified';
                }
                $account->save();
            }
        }
    }

    /** Becomes the default only if the capability has no default yet. */
    protected function ensureDefault(ProviderCapability $row): void
    {
        $exists = ProviderCapability::where('capability', $row->capability)
            ->where('country_code', '*')->where('is_default', true)->exists();

        if (! $exists) {
            $row->forceFill(['is_default' => true, 'default_slot' => $row->capability.':*'])->save();
        }
    }

    /** @return array<int, array<string, mixed>> */
    protected function definitions(): array
    {
        return array_merge(
            $this->botProtection(),
            $this->emailDelivery(),
            $this->smsVerification(),
            $this->identityVerification(),
            $this->billPaymentCandidates(),
            $this->domainRegistrars(),
            $this->extra(),
        );
    }

    /**
     * One provider row. Capabilities are [key, priority, optional country code] tuples.
     *
     * @param  list<array{0: string, 1: int, 2?: string}>  $capabilities
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    protected function p(string $slug, string $name, ?string $website, ?string $docs, array $capabilities, array $extra = []): array
    {
        return ['slug' => $slug, 'name' => $name, 'website' => $website, 'docs' => $docs, 'capabilities' => $capabilities] + $extra;
    }

    /* ─────────── Bot protection (adapters built) ─────────── */
    /** @return array<int, array<string, mixed>> */
    protected function botProtection(): array
    {
        return [
            $this->p(
                'turnstile',
                'Cloudflare Turnstile',
                'https://www.cloudflare.com/products/turnstile/',
                'https://developers.cloudflare.com/turnstile/',
                [['bot_protection', 10]],
                [
                    'adapter' => TurnstileAdapter::class,
                    'default' => ['bot_protection'],
                    'env' => ['site_key' => 'TURNSTILE_SITE_KEY', 'secret_key' => 'TURNSTILE_SECRET_KEY'],
                    'note' => 'Free, privacy-friendly CAPTCHA alternative. Default bot-protection provider.',
                ]
            ),
            $this->p(
                'hcaptcha',
                'hCaptcha',
                'https://www.hcaptcha.com/',
                'https://docs.hcaptcha.com/',
                [['bot_protection', 20]],
                [
                    'adapter' => HCaptchaAdapter::class,
                    'env' => ['site_key' => 'HCAPTCHA_SITE_KEY', 'secret_key' => 'HCAPTCHA_SECRET_KEY'],
                ]
            ),
            $this->p(
                'recaptcha',
                'Google reCAPTCHA v2',
                'https://www.google.com/recaptcha/about/',
                'https://developers.google.com/recaptcha/',
                [['bot_protection', 30]],
                [
                    'adapter' => RecaptchaAdapter::class,
                    'env' => ['site_key' => 'RECAPTCHA_SITE_KEY', 'secret_key' => 'RECAPTCHA_SECRET_KEY'],
                ]
            ),
        ];
    }

    /* ─────────── Transactional email (leads: adapters not built) ─────────── */
    /** @return array<int, array<string, mixed>> */
    protected function emailDelivery(): array
    {
        $note = 'Lead only: no adapter built. Laravel mail transports can use some of these directly; check config/mail.php.';

        return [
            $this->p('amazon_ses', 'Amazon SES', 'https://aws.amazon.com/ses/', 'https://docs.aws.amazon.com/ses/', [['email', 10]], ['note' => $note]),
            $this->p('postmark', 'Postmark', 'https://postmarkapp.com/', 'https://postmarkapp.com/developer/api/email-api', [['email', 20]], ['note' => $note]),
            $this->p('resend', 'Resend', 'https://resend.com/', 'https://resend.com/docs', [['email', 30]], ['note' => $note]),
            $this->p('mailgun', 'Mailgun', null, 'https://documentation.mailgun.com/', [['email', 40]], ['note' => $note]),
            $this->p('brevo', 'Brevo', null, 'https://developers.brevo.com/', [['email', 50]], ['note' => $note.' Keep transactional and marketing consent separate.']),
            $this->p('sendgrid', 'SendGrid', null, 'https://www.twilio.com/docs/sendgrid', [['email', 60]], ['note' => $note]),
            $this->p('mailjet', 'Mailjet', null, 'https://dev.mailjet.com/', [['email', 70]], ['note' => $note]),
            $this->p('smtp2go', 'SMTP2GO', 'https://www.smtp2go.com/', null, [['email', 80]], ['note' => $note]),
            $this->p('zeptomail', 'ZeptoMail', 'https://www.zoho.com/zeptomail/', null, [['email', 90]], ['note' => $note]),
            $this->p('elastic_email', 'Elastic Email', 'https://elasticemail.com/', 'https://elasticemail.com/developers', [['email', 100]], ['note' => $note]),
        ];
    }

    /* ─────────── Phone verification and SMS (leads) ─────────── */
    /** @return array<int, array<string, mixed>> */
    protected function smsVerification(): array
    {
        $note = 'Lead only: no adapter built. Confirm country coverage, sender-ID rules and anti toll-fraud controls first.';

        return [
            $this->p('twilio_verify', 'Twilio Verify', 'https://www.twilio.com/', 'https://www.twilio.com/docs/verify', [['sms_verify', 10], ['sms_notify', 20]], ['note' => $note]),
            $this->p('vonage_verify', 'Vonage Verify', 'https://www.vonage.com/', 'https://developer.vonage.com/', [['sms_verify', 20], ['sms_notify', 30]], ['note' => $note]),
            $this->p('termii', 'Termii', null, 'https://developer.termii.com/', [['sms_verify', 30], ['sms_notify', 10]], ['note' => $note.' Nigeria/Africa focus.']),
            $this->p('africas_talking', "Africa's Talking", null, 'https://developers.africastalking.com/', [['sms_notify', 40]], ['note' => $note]),
            $this->p('infobip', 'Infobip', null, 'https://www.infobip.com/docs', [['sms_verify', 40], ['sms_notify', 50]], ['note' => $note]),
            $this->p('sinch', 'Sinch', null, 'https://developers.sinch.com/', [['sms_verify', 50]], ['note' => $note]),
            $this->p('plivo', 'Plivo', null, 'https://www.plivo.com/docs', [['sms_notify', 60]], ['note' => $note]),
            $this->p('bird', 'Bird', null, 'https://docs.bird.com/', [['sms_notify', 70]], ['note' => $note]),
            $this->p('telnyx_sms', 'Telnyx (messaging)', null, 'https://developers.telnyx.com/', [['sms_notify', 80]], ['note' => $note.' First-party messaging only, not a number-rental provider.']),
            $this->p('sendchamp', 'Sendchamp', 'https://sendchamp.com/', null, [['sms_notify', 90]], ['note' => $note]),
            $this->p('clicksend', 'ClickSend', null, 'https://developers.clicksend.com/', [['sms_notify', 100]], ['note' => $note]),
            $this->p('koolsend', 'KoolSend', null, 'https://docs.koolsend.com/', [['sms_notify', 110]], ['note' => $note]),
        ];
    }

    /* ─────────── Identity (KYC) verification (leads) ─────────── */
    /** @return array<int, array<string, mixed>> */
    protected function identityVerification(): array
    {
        $note = 'Lead only: no adapter built. Confirm API scope, pricing, data-processing terms, webhook signing and sandbox support. Never trust browser redirects as proof.';

        return [
            $this->p('toden', 'Toden', null, 'https://docs.toden.co/api-reference/overview', [['kyc', 10]], ['note' => $note.' Initial candidate requested for Greenland.']),
            $this->p('persona', 'Persona', 'https://withpersona.com/', null, [['kyc', 20]], ['note' => $note]),
            $this->p('sumsub', 'Sumsub', 'https://sumsub.com/', null, [['kyc', 30]], ['note' => $note]),
            $this->p('veriff', 'Veriff', 'https://www.veriff.com/', null, [['kyc', 40]], ['note' => $note]),
            $this->p('smile_id', 'Smile ID', 'https://usesmileid.com/', null, [['kyc', 50]], ['note' => $note.' African coverage: verify per country.']),
            $this->p('stripe_identity', 'Stripe Identity', 'https://stripe.com/identity', null, [['kyc', 60]], ['note' => $note]),
            $this->p('entrust_identity', 'Entrust Identity Verification', 'https://www.entrust.com/', null, [['kyc', 70]], ['note' => $note]),
        ];
    }

    /* ─────────── Bill payments and mobile top-up (candidate integrations) ─────────── */
    /** @return array<int, array<string, mixed>> */
    protected function billPaymentCandidates(): array
    {
        $note = 'Candidate only: no bill-payment adapter is implemented. Keep disabled until official API documentation, commercial approval, Nigeria coverage, sandbox testing and production credentials are verified.';

        return [
            $this->p('vtpass', 'VTpass', 'https://vtpass.com/', 'https://vtpass.com/documentation/introduction/', [
                ['bill_airtime', 10, 'NG'],
                ['bill_data', 10, 'NG'],
                ['bill_electricity', 10, 'NG'],
                ['bill_cable_tv', 10, 'NG'],
                ['bill_education', 20, 'NG'],
            ], [
                'adapter' => VtpassBillPaymentAdapter::class,
                'requires_manual_activation' => true,
                'accounts' => [
                    'production' => [
                        'api_key' => 'BILL_VTPASS_API_KEY',
                        'public_key' => 'BILL_VTPASS_PUBLIC_KEY',
                        'secret_key' => 'BILL_VTPASS_SECRET_KEY',
                    ],
                    'sandbox' => [
                        'api_key' => 'BILL_VTPASS_SANDBOX_API_KEY',
                        'public_key' => 'BILL_VTPASS_SANDBOX_PUBLIC_KEY',
                        'secret_key' => 'BILL_VTPASS_SANDBOX_SECRET_KEY',
                    ],
                ],
                'note' => 'Adapter implemented for airtime, data, electricity and cable TV from the official API. Keep disabled until sandbox testing, commercial approval and production credentials are verified.',
            ]),
            $this->p('interswitch_quickteller', 'Interswitch Quickteller', 'https://www.interswitchgroup.com/', 'https://docs.interswitchgroup.com/docs/bills-payment-1', [
                ['bill_airtime', 20, 'NG'],
                ['bill_data', 20, 'NG'],
                ['bill_electricity', 20, 'NG'],
                ['bill_cable_tv', 20, 'NG'],
                ['bill_internet', 20, 'NG'],
                ['bill_education', 20, 'NG'],
                ['bill_insurance', 30, 'NG'],
                ['bill_tax', 30, 'NG'],
                ['bill_water', 30, 'NG'],
            ], ['note' => $note.' Commercial onboarding and terminal credentials must be confirmed.']),
            $this->p('flutterwave_bills', 'Flutterwave Bills', 'https://flutterwave.com/', 'https://developer.flutterwave.com/docs/bill-payments', [
                ['bill_airtime', 30, 'NG'],
                ['bill_data', 30, 'NG'],
                ['bill_electricity', 30, 'NG'],
                ['bill_cable_tv', 30, 'NG'],
                ['bill_internet', 30, 'NG'],
            ], ['note' => $note.' Confirm source-balance, KYC and IP-allowlisting requirements.']),
            $this->p('baxi', 'Baxi', 'https://baxi.xyz/', null, [
                ['bill_airtime', 40, 'NG'],
                ['bill_data', 40, 'NG'],
                ['bill_electricity', 40, 'NG'],
                ['bill_cable_tv', 40, 'NG'],
            ], ['note' => $note.' Obtain and verify current partner API documentation and product coverage.']),
            $this->p('clubkonnect', 'ClubKonnect', 'https://www.clubkonnect.com/', null, [
                ['bill_airtime', 50, 'NG'],
                ['bill_data', 50, 'NG'],
                ['bill_electricity', 50, 'NG'],
                ['bill_cable_tv', 50, 'NG'],
            ], ['note' => $note.' Obtain and verify current API documentation and reseller terms.']),
            $this->p('reloadly', 'Reloadly', 'https://www.reloadly.com/', 'https://docs.reloadly.com/', [
                ['topup', 20],
                ['bill_airtime', 60, 'NG'],
                ['bill_data', 60, 'NG'],
            ], ['note' => $note.' Confirm exact Nigeria products and whether bill-payment APIs cover them.']),
            $this->p('dt_one', 'DT One', 'https://www.dtone.com/', 'https://developers.dtone.com/reference/overview', [
                ['topup', 30],
                ['bill_airtime', 70, 'NG'],
                ['bill_data', 70, 'NG'],
                ['bill_electricity', 70, 'NG'],
                ['bill_internet', 70, 'NG'],
                ['bill_epin', 80, 'NG'],
                ['bill_esim', 80, 'NG'],
            ], ['note' => $note.' Confirm exact Nigeria products and contracted market access.']),
            $this->p('ding', 'Ding', 'https://www.ding.com/', null, [
                ['topup', 10],
                ['bill_airtime', 90, 'NG'],
            ], ['note' => $note.' International top-up candidate; verify Nigeria API eligibility and commercial access.']),
        ];
    }

    /* ─────────── Domain availability (read-only adapters; checkout remains disabled) ─────────── */
    /** @return array<int, array<string, mixed>> */
    protected function domainRegistrars(): array
    {
        $readOnly = 'Availability adapter only. Registration, renewal and transfer are not enabled.';

        return [
            $this->p('cloudflare_registrar', 'Cloudflare Registrar', 'https://www.cloudflare.com/products/registrar/', 'https://developers.cloudflare.com/registrar/', [['domain_registration', 10]], [
                'adapter' => CloudflareRegistrarAdapter::class,
                'env' => ['account_id' => 'CLOUDFLARE_ACCOUNT_ID', 'api_token' => 'CLOUDFLARE_API_TOKEN'],
                'note' => $readOnly.' Requires a Registrar-scoped API token and a configured Cloudflare account.',
            ]),
            $this->p('namecheap', 'Namecheap', 'https://www.namecheap.com/', 'https://www.namecheap.com/support/api/', [['domain_registration', 20]], [
                'adapter' => NamecheapRegistrarAdapter::class,
                'default' => ['domain_registration'],
                'env' => [
                    'api_user' => 'NAMECHEAP_API_USER',
                    'api_key' => 'NAMECHEAP_API_KEY',
                    'username' => 'NAMECHEAP_USERNAME',
                    'client_ip' => 'NAMECHEAP_CLIENT_IP',
                ],
                'note' => $readOnly.' Namecheap API access and the server IPv4 allowlist must be enabled.',
            ]),
            $this->p('porkbun', 'Porkbun', 'https://porkbun.com/', 'https://porkbun.com/api/json/v3/documentation', [['domain_registration', 30]], [
                'adapter' => PorkbunRegistrarAdapter::class,
                'env' => ['api_key' => 'PORKBUN_API_KEY', 'secret_api_key' => 'PORKBUN_SECRET_API_KEY'],
                'note' => $readOnly,
            ]),
            $this->p('spaceship', 'Spaceship', 'https://www.spaceship.com/', 'https://docs.spaceship.dev/', [['domain_registration', 40]], [
                'adapter' => SpaceshipRegistrarAdapter::class,
                'env' => ['api_key' => 'SPACESHIP_API_KEY', 'api_secret' => 'SPACESHIP_API_SECRET'],
                'note' => $readOnly,
            ]),
            $this->p('name_silo', 'NameSilo', 'https://www.namesilo.com/', 'https://www.namesilo.com/api-reference', [['domain_registration', 50]], [
                'adapter' => NameSiloRegistrarAdapter::class,
                'env' => ['api_key' => 'NAMESILO_API_KEY'],
                'note' => $readOnly.' Automated batch availability requests use NameSilo’s apibatch endpoint.',
            ]),
            $this->p('dynadot', 'Dynadot', 'https://www.dynadot.com/', 'https://api.dynadot.com/', [['domain_registration', 60]], [
                'adapter' => DynadotRegistrarAdapter::class,
                'env' => ['api_key' => 'DYNADOT_API_KEY'],
                'note' => $readOnly,
            ]),
            $this->p('opensrs', 'OpenSRS / Tucows', 'https://opensrs.com/', 'https://domains.opensrs.guide/', [['domain_registration', 70]], [
                'adapter' => OpenSrsRegistrarAdapter::class,
                'env' => ['username' => 'OPENSRS_USERNAME', 'api_key' => 'OPENSRS_API_KEY'],
                'note' => $readOnly.' Requires an OpenSRS reseller account.',
            ]),
            $this->p('resellerclub', 'ResellerClub', 'https://resellerclub.com/', 'https://manage.resellerclub.com/kb/answer/744', [['domain_registration', 80]], [
                'adapter' => ResellerClubRegistrarAdapter::class,
                'env' => ['auth_userid' => 'RESELLERCLUB_AUTH_USERID', 'api_key' => 'RESELLERCLUB_API_KEY'],
                'note' => $readOnly.' Requires a ResellerClub reseller account.',
            ]),
            $this->p('godaddy', 'GoDaddy', 'https://www.godaddy.com/', 'https://developer.godaddy.com/doc/endpoint/domains', [['domain_registration', 90]], [
                'adapter' => GoDaddyRegistrarAdapter::class,
                'env' => ['api_token' => 'GODADDY_API_TOKEN'],
                'note' => $readOnly.' Requires an API personal access token with domain availability access.',
            ]),
        ];
    }

    /**
     * ADD NEW PROVIDER GROUPS HERE. Return more rows built with $this->p(...), for example:
     *   $this->p('ipqualityscore', 'IPQualityScore', 'https://www.ipqualityscore.com/', null, [['ip_reputation', 10]], ['note' => 'Lead only.'])
     * Give a row an 'adapter' class and an 'env' map to make it an active integration.
     */
    /** @return array<int, array<string, mixed>> */
    protected function extra(): array
    {
        $lead = 'Lead only: no adapter configured. If this panel speaks SMM API v2, allowlist its adapter and credential environment keys, then confirm WRITTEN resale permission first.';
        $proxyLead = 'Proxy provider lead only: no supported proxy adapter is implemented. Keep disabled until the integration and commercial resale approval are verified.';

        return [
            $this->p(
                'iproyal',
                'IPRoyal',
                'https://iproyal.com/',
                'https://apidocs.iproyal.com/',
                [['proxy', 10]],
                [
                    'adapter' => IproyalResidentialAdapter::class,
                    'default' => ['proxy'],
                    'env' => ['api_token' => 'PROXY_IPROYAL_RESIDENTIAL_API_TOKEN'],
                    'note' => 'Residential traffic API adapter implemented. Production remains unavailable until credentials, a valid provider account, commercial approval and an approved offer are configured.',
                ]
            ),
            $this->p('webshare', 'Webshare', 'https://www.webshare.io/', 'https://proxy.webshare.io/documentation', [['proxy', 20]], ['note' => $proxyLead]),
            $this->p('decodo', 'Decodo', 'https://decodo.com/', 'https://help.decodo.com/', [['proxy', 30]], ['note' => $proxyLead]),
            $this->p('oxylabs', 'Oxylabs', 'https://oxylabs.io/', 'https://developers.oxylabs.io/', [['proxy', 40]], ['note' => $proxyLead]),
            $this->p('brightdata', 'Bright Data', 'https://brightdata.com/', 'https://docs.brightdata.com/', [['proxy', 50]], ['note' => $proxyLead]),
            $this->p('dataimpulse', 'DataImpulse', 'https://dataimpulse.com/', 'https://dataimpulse.com/docs', [['proxy', 60]], ['note' => $proxyLead]),
            $this->p('justanotherpanel', 'JustAnotherPanel', null, 'https://www.justanotherpanel.live/api', [['social_engagement', 10]], [
                'adapter' => SmmPanelV2Adapter::class,
                'default' => ['social_engagement'],
                'env' => ['api_url' => 'BOOST_JAP_API_URL', 'api_key' => 'BOOST_JAP_API_KEY'],
                'note' => 'SMM API v2. Use the endpoint shown in your account dashboard. Confirm written resale permission before selling.',
            ]),
            $this->p('smmkings', 'SMMKings', 'https://smmkings.com/', 'https://smmkings.com/smm-panel-api', [['social_engagement', 20]], ['note' => $lead]),
            $this->p('smmfor', 'SMMFor', 'https://smmfor.com/', 'https://smmfor.com/docs/api', [['social_engagement', 30]], ['note' => $lead]),
            $this->p('smmfollows', 'SMMFollows', 'https://smmfollows.com/', 'https://smmfollows.com/api/v2', [['social_engagement', 40]], ['note' => $lead]),
            $this->p('panelfollows', 'PanelFollows', 'https://panelfollows.com/', 'https://panelfollows.com/en/smm-panel-api', [['social_engagement', 50]], ['note' => $lead.' It also advertises a v3 REST API.']),
            $this->p('bulkfollows', 'BulkFollows', 'https://bulkfollows.com/', null, [['social_engagement', 60]], ['note' => $lead]),
            $this->p('smmpanel_ng', 'SMM Panel Nigeria', 'https://www.smmpanel.ng/', 'https://www.smmpanel.ng/api-docs', [['social_engagement', 70]], ['note' => $lead.' NGN-denominated: check currency handling.']),
            $this->p('peakerr', 'Peakerr', 'https://peakerr.com/', null, [['social_engagement', 80]], ['note' => $lead]),
        ];
    }

    /* ─────────── Temporary numbers ─────────── */
    /** @return array<int, array<string, mixed>> */
    protected function temporaryNumbers(): array
    {
        return [
            $this->p(
                'pvapins',
                'PVAPins',
                'https://pvapins.com/',
                'https://pvapins.com/api_integrate',
                [['temporary_numbers', 10]],
                [
                    'adapter' => PvapinsAdapter::class,
                    'default' => ['temporary_numbers'],
                    'env' => ['api_key' => 'PVAPINS_API_KEY'],
                    'note' => 'Activation numbers over REST v1. Not sellable until commercial_approved_at is set after written resale confirmation.',
                ]
            ),
        ];
    }
}
