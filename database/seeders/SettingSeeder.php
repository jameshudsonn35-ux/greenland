<?php

namespace Database\Seeders;

use App\Enums\SettingType;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->definitions() as $group => $settings) {
            $order = 0;

            foreach ($settings as $definition) {
                $this->sync($group, $definition, ++$order * 10);
            }
        }

        Setting::flush();

        $this->command?->info('Settings seeded: '.Setting::query()->count());
    }

    /**
     * Create the setting if missing. For existing ones only the metadata is refreshed,
     * so a value an admin has changed is never reset by re-running the seeder.
     */
    protected function sync(string $group, array $definition, int $order): void
    {
        /** @var SettingType $type */
        $type = $definition['type'];
        $default = $this->store($type, $definition['value'] ?? null);

        $setting = Setting::query()->firstOrNew(['key' => $definition['key']]);
        $isNew = ! $setting->exists;

        $setting->fill([
            'group' => $group,
            'label' => $definition['label'],
            'description' => $definition['description'] ?? null,
            'type' => $type,
            'is_public' => $definition['is_public'] ?? false,      // private unless explicitly public
            'is_sensitive' => $definition['is_sensitive'] ?? false,
            'is_locked' => $definition['is_locked'] ?? false,
            'sort_order' => $order,
            'options' => $definition['options'] ?? null,
            'rules' => $definition['rules'] ?? null,
            'default_value' => $default,
        ]);

        if ($isNew) {
            $setting->value = $default;
        } elseif ($definition['key'] === 'site.logo_icon' && $setting->value === 'sparkle') {
            // Migrate the former default; all other existing icon choices remain untouched.
            $setting->value = $default;
        }

        $setting->save();
    }

    /** Turn a PHP value into the stored string. Secrets are never seeded. */
    protected function store(SettingType $type, mixed $value): ?string
    {
        if ($type === SettingType::Encrypted) {
            return null;
        }

        return $value === null ? null : $type->serialize($value);
    }

    /** Colour palettes copied from the HTML prototype's :root and .dark blocks. */
    protected function palette(): array
    {
        return [
            'light' => [
                'primary' => '#16a34a',
                'primary_hover' => '#15803d',
                'primary_soft' => '#dcfce7',
                'secondary' => '#0f172a',
                'accent' => '#22c55e',
                'success' => '#22c55e',
                'warning' => '#f59e0b',
                'danger' => '#ef4444',
                'info' => '#0ea5e9',
                'background' => '#f6f8fb',
                'surface' => '#ffffff',
                'surface_alt' => '#f1f5f9',
                'text' => '#0f172a',
                'muted' => '#64748b',
                'border' => '#e5eaf1',
            ],
            'dark' => [
                'primary' => '#22c55e',
                'primary_hover' => '#16a34a',
                'primary_soft' => '#0b2e1b',
                'secondary' => '#e2e8f0',
                'accent' => '#4ade80',
                'success' => '#22c55e',
                'warning' => '#fbbf24',
                'danger' => '#f87171',
                'info' => '#38bdf8',
                'background' => '#080e18',
                'surface' => '#101a2b',
                'surface_alt' => '#16233a',
                'text' => '#e9eff8',
                'muted' => '#93a3b8',
                'border' => '#1d2c44',
            ],
        ];
    }

    /** @return array<string, array<int, array<string, mixed>>> */
    protected function definitions(): array
    {
        $text = SettingType::Text;
        $area = SettingType::Textarea;
        $num = SettingType::Number;
        $dec = SettingType::Decimal;
        $bool = SettingType::Boolean;
        $select = SettingType::Select;
        $json = SettingType::Json;
        $color = SettingType::Color;
        $image = SettingType::Image;
        $email = SettingType::Email;
        $url = SettingType::Url;

        // Flag shortcuts. Merge with "+": e.g. $P + ['description' => '...']
        $P = ['is_public' => true];                                    // safe to expose to the browser
        $S = ['is_sensitive' => true];                                 // needs settings.edit-sensitive + a reason
        $L = ['is_sensitive' => true, 'is_locked' => true];           // read-only in the admin UI (code/deploy only)

        $d = fn (string $key, string $label, SettingType $type, mixed $value, array $extra = []) => ['key' => $key, 'label' => $label, 'type' => $type, 'value' => $value] + $extra;

        // Theme colour settings are generated from the prototype palette.
        $theme = [
            $d('theme.default_mode', 'Default Theme', $select, 'light', $P + ['options' => ['light' => 'Light', 'dark' => 'Dark', 'system' => 'Follow device']]),
            $d('theme.allow_user_switch', 'Let Users Switch Theme', $bool, true, $P),
            $d('theme.font_family', 'Font Family', $select, 'Plus Jakarta Sans', $P + [
                'options' => ['Plus Jakarta Sans' => 'Plus Jakarta Sans', 'Inter' => 'Inter', 'system-ui' => 'System font'],
                'description' => 'Only allowlisted fonts. Verify colour contrast in both themes after any colour change.',
            ]),
        ];
        foreach ($this->palette() as $mode => $colors) {
            foreach ($colors as $stem => $hex) {
                $suffix = $mode === 'dark' ? '_dark' : '';
                $label = ucwords(str_replace('_', ' ', $stem)).($mode === 'dark' ? ' (Dark)' : ' (Light)');
                $theme[] = $d("theme.{$stem}_color{$suffix}", $label.' Colour', $color, $hex, $P);
            }
        }

        $serviceDisclaimerSocial = 'Social platforms may restrict purchased followers, likes or views. Only order services that comply with the rules of the relevant platform. Results, speed and permanence are not guaranteed, and nothing here is presented as organic growth. Never share your account password, session cookies or 2FA codes.';
        $serviceDisclaimerNumbers = 'Temporary numbers are for lawful verification and testing only. Using them for fraud, spam, mass account creation, ban evasion or unauthorised access is prohibited and may lead to account suspension and reporting.';
        $serviceDisclaimerProxies = 'Proxies must be used lawfully. They must not be used to commit fraud, evade bans, abuse other services or attack systems. Abuse reports are investigated and accounts may be suspended.';

        return [

            /* ══════════════ GENERAL ══════════════ */
            'general' => [
                $d('site.name', 'Site Name', $text, 'Greenland', $P),
                $d('site.tagline', 'Tagline', $text, 'One marketplace for global digital services.', $P),
                $d('site.description', 'Site Description', $area, 'Greenland: buy and sell digital services, social marketing, proxies, eSIM, gift cards, domains and more.', $P),
                $d('site.company_legal_name', 'Company Legal Name', $text, '', $P),
                $d('site.company_registration_number', 'Company Registration Number', $text, '', $P),
                $d('site.company_address', 'Company Address', $area, '', $P),
                $d('site.company_country', 'Country of Incorporation (ISO code)', $text, '', ['rules' => 'nullable|string|size:2', 'description' => 'Open decision in the blueprint. Drives which payment and KYC providers are eligible.']),
                $d('site.support_email', 'Support Email', $email, '', $P + ['description' => 'Public email displayed in the Help Center and in-app support when configured.']),
                $d('site.support_phone', 'Support Phone', $text, '', $P + ['description' => 'Public phone displayed in the Help Center and in-app support when configured.']),
                $d('site.default_language', 'Default Language', $select, 'en', $P + ['options' => ['en' => 'English (US)', 'en_GB' => 'English (UK)', 'fr' => 'Français', 'de' => 'Deutsch', 'es' => 'Español', 'pt' => 'Português', 'ar' => 'العربية']]),
                $d('site.default_timezone', 'Default Timezone', $text, 'UTC', ['description' => 'Keep UTC for storage. This is only a display default.']),
                $d('site.default_country', 'Default Country (ISO code)', $text, 'NG', $P + ['rules' => 'string|size:2', 'description' => 'Pre-selected on registration and address forms. Change to your main market.']),
                $d('site.footer_copyright', 'Footer Copyright', $text, '© {year} {site_name}. All rights reserved.', $P + ['description' => 'Supports {year} and {site_name} placeholders.']),
                $d('site.show_demo_notice', 'Show Demo Notice', $bool, false, $P + ['description' => 'Shows "demo data" labels while the site still uses mock content.']),
            ],

            /* ══════════════ BRANDING ══════════════ */
            'branding' => [
                $d('site.logo_light', 'Logo (Light Theme)', $image, '', $P),
                $d('site.logo_dark', 'Logo (Dark Theme)', $image, '', $P),
                $d('site.favicon', 'Favicon', $image, '', $P),
                $d('site.apple_touch_icon', 'Apple Touch Icon', $image, '', $P),
                $d('site.og_default_image', 'Default Social Share Image', $image, '', $P),
                $d('site.logo_icon', 'Logo Icon Name', $select, 'store', $P + [
                    'options' => [
                        'store' => 'Marketplace',
                        'globe' => 'Global services',
                        'shopping-bag' => 'Shopping bag',
                        'package' => 'Digital products',
                    ],
                    'description' => 'Icon shown beside the site name when no logo image is uploaded.',
                ]),
            ],

            /* ══════════════ THEME (design tokens) ══════════════ */
            'theme' => $theme,

            /* ══════════════ NAVIGATION & SOCIAL ══════════════ */
            'navigation' => [
                $d('nav.show_search', 'Show Search In Header', $bool, true, $P),
                $d('nav.show_country_selector', 'Show Country Selector', $bool, true, $P),
                $d('nav.show_language_selector', 'Show Language Selector', $bool, true, $P),
                $d('nav.show_theme_toggle', 'Show Theme Toggle', $bool, true, $P),
                $d('nav.show_bottom_nav_mobile', 'Show Mobile Bottom Navigation', $bool, true, $P),
                $d('social.facebook', 'Facebook URL', $url, '', $P),
                $d('social.x', 'X (Twitter) URL', $url, '', $P),
                $d('social.instagram', 'Instagram URL', $url, '', $P),
                $d('social.linkedin', 'LinkedIn URL', $url, '', $P),
                $d('social.youtube', 'YouTube URL', $url, '', $P),
                $d('social.telegram', 'Telegram URL', $url, '', $P),
                $d('social.tiktok', 'TikTok URL', $url, '', $P),
            ],

            /* ══════════════ FOOTER ══════════════ */
            'footer' => [
                $d('footer.show_social_links', 'Show Social Links In Footer', $bool, true, $P),
                $d('footer.about', 'Footer About Text', $area, '', $P + ['description' => 'Leave blank to use the site description.']),
                $d('footer.risk_notice', 'Footer Risk Notice', $area, '', $P),
            ],

            /* ══════════════ SEO ══════════════ */
            'seo' => [
                $d('seo.title_template', 'Page Title Template', $text, '{page} | {site_name}', $P + ['description' => 'Supports {page} and {site_name}.']),
                $d('seo.default_description', 'Default Meta Description', $area, 'Buy and sell digital services securely on Greenland.', $P),
                $d('seo.default_robots', 'Default Robots', $select, 'index,follow', $P + ['options' => ['index,follow' => 'Index and follow', 'noindex,nofollow' => 'Do not index']]),
                $d('seo.sitemap_enabled', 'Generate Sitemap', $bool, true),
                $d('seo.google_site_verification', 'Google Site Verification Token', $text, '', $P + ['description' => 'The token value only, never a script.']),
                $d('seo.twitter_handle', 'X (Twitter) Handle', $text, '', $P),
            ],

            /* ══════════════ MAINTENANCE ══════════════ */
            'maintenance' => [
                $d('maintenance.enabled', 'Maintenance Mode', $bool, false, $P + $S),
                $d('maintenance.message', 'Maintenance Message', $area, 'We are making improvements and will be back shortly.', $P),
                $d('maintenance.retry_after_minutes', 'Retry After (minutes)', $num, 30, ['rules' => 'integer|min:1|max:1440']),
                $d('maintenance.allowed_ips', 'IPs Allowed During Maintenance', $json, [], $S),
            ],

            /* ══════════════ AUTHENTICATION & SECURITY ══════════════ */
            'security' => [
                $d('auth.registration_enabled', 'Allow New Registrations', $bool, true, $P),
                $d('auth.email_verification_required', 'Require Email Verification', $bool, true, $P),
                $d('auth.phone_verification_required', 'Require Phone Verification', $bool, false, $P),
                $d('auth.password_min_length', 'Minimum Password Length', $num, 10, $P + ['rules' => 'integer|min:8|max:64']),
                $d('auth.max_login_attempts', 'Max Failed Logins Before Lockout', $num, 5, $S + ['rules' => 'integer|min:3|max:20']),
                $d('auth.lockout_minutes', 'Lockout Duration (minutes)', $num, 15, $S + ['rules' => 'integer|min:1|max:1440']),
                $d('auth.session_lifetime_minutes', 'Customer Session Lifetime (minutes)', $num, 120, $S + ['rules' => 'integer|min:15|max:43200']),
                $d('auth.two_factor_enabled', 'Offer Two-Factor Authentication', $bool, true, $P),
                $d('auth.two_factor_required_for_sellers', 'Require 2FA For Sellers', $bool, true, $P + $S),
                $d('auth.new_login_alerts', 'Notify Users Of New Sign-ins', $bool, true, $P),
                $d('admin.two_factor_required', 'Require 2FA For Admins', $bool, true, $L + ['description' => 'Locked: blueprint requires MFA for privileged admins.']),
                $d('admin.session_lifetime_minutes', 'Admin Session Lifetime (minutes)', $num, 30, $S + ['rules' => 'integer|min:5|max:480']),
                $d('admin.allowed_ips', 'Admin Panel IP Allowlist', $json, [], $S + ['description' => 'Empty means no IP restriction. Prefer a private network (e.g. Tailscale) in production.']),
                $d('security.login_rate_limit_per_minute', 'Login Attempts Per Minute (per IP)', $num, 10, $S + ['rules' => 'integer|min:1|max:120']),
                $d('security.api_rate_limit_per_minute', 'API Requests Per Minute (per user)', $num, 60, $S + ['rules' => 'integer|min:10|max:1200']),
                $d('security.step_up_required_for_payout_changes', 'Require Re-authentication To Change Payout Account', $bool, true, $S),
            ],

            /* ══════════════ CURRENCY & FX ══════════════ */
            'currency' => [
                $d('currency.default_display', 'Default Display Currency', $text, 'USD', $P + ['rules' => 'string|size:3']),
                $d('currency.accounting', 'Accounting Currency', $text, 'USD', $S + ['rules' => 'string|size:3', 'description' => 'Change only if this matches the approved financial and legal model.']),
                $d('currency.allow_user_display_currency', 'Let Users Pick A Display Currency', $bool, true, $P + ['description' => 'Display only. It never moves money or changes a balance.']),
                $d('currency.show_rate_source', 'Show Rate Source And Time', $bool, true, $P),
                $d('fx.base_currency', 'FX Base Currency', $text, 'USD', $S + ['rules' => 'string|size:3']),
                $d('fx.max_staleness_minutes', 'Maximum Rate Age (minutes)', $num, 1560, $S + ['rules' => 'integer|min:5|max:10080', 'description' => 'A rate older than this is flagged stale.']),
                $d('fx.max_jump_percent', 'Suspect Rate Jump (%)', $num, 20, $S + ['rules' => 'numeric|min:1|max:100']),
                $d('fx.quote_ttl_seconds', 'Transaction Quote Lifetime (seconds)', $num, 300, $S + ['rules' => 'integer|min:30|max:3600']),
                $d('fx.display_markup_percent', 'Displayed FX Markup (%)', $dec, '0', $S + ['rules' => 'numeric|min:0|max:20', 'description' => 'Must be disclosed to users.']),
                $d('fx.transaction_rates_enabled', 'Use Stored Reference Rates For Real Transactions', $bool, false, $S + ['description' => 'Keep OFF. Reference rates are not executable prices (blueprint section 14).']),
            ],

            /* ══════════════ FEES & TAX ══════════════ */
            'fees' => [
                $d('fees.buyer_service_fee_percent', 'Buyer Service Fee (%)', $dec, '10', $S + ['rules' => 'numeric|min:0|max:50', 'description' => 'Demo value from the prototype. Confirm before launch.']),
                $d('fees.platform_commission_percent', 'Default Seller Commission (%)', $dec, '10', $S + ['rules' => 'numeric|min:0|max:50', 'description' => 'Fallback only. A seller plan commission takes precedence and is snapshotted on each subscription.']),
                $d('fees.rounding_mode', 'Fee Rounding', $select, 'half_up', $S + ['options' => ['half_up' => 'Half up', 'down' => 'Down', 'up' => 'Up']]),
                $d('fees.listing_fee_usd', 'Listing Fee (USD)', $dec, '0.50', $S + ['rules' => 'numeric|min:0|max:100', 'description' => 'Prototype value. Set 0 to disable.']),
                $d('tax.enabled', 'Charge Tax', $bool, false, $S),
                $d('tax.label', 'Tax Label', $text, 'VAT', $P),
                $d('tax.default_rate_percent', 'Default Tax Rate (%)', $dec, '0', $S + ['rules' => 'numeric|min:0|max:50']),
                $d('tax.prices_include_tax', 'Prices Include Tax', $bool, false, $S),
            ],

            /* ══════════════ PAYMENTS & DEPOSITS ══════════════ */
            'payments' => [
                $d('payments.checkout_enabled', 'Checkout Enabled', $bool, false, $P + $S + ['description' => 'Master switch for real payments. Keep OFF until a provider has approved the exact model in writing.']),
                $d('payments.sandbox_mode', 'Payment Sandbox Mode', $bool, true, $S),
                $d('payments.wallet_enabled', 'Wallet Enabled', $bool, false, $P + $S),
                $d('deposits.enabled', 'Deposits Enabled', $bool, false, $P + $S),
                $d('deposits.minimum_usd', 'Minimum Deposit (USD equivalent)', $dec, '10', $P + $S + ['rules' => 'numeric|min:0']),
                $d('deposits.maximum_usd', 'Maximum Deposit (USD equivalent)', $dec, '5000', $P + $S + ['rules' => 'numeric|min:0']),
                $d('payments.pending_expiry_minutes', 'Unpaid Payment Expiry (minutes)', $num, 30, $S + ['rules' => 'integer|min:5|max:1440']),
                $d('payments.webhook_replay_window_seconds', 'Webhook Replay Window (seconds)', $num, 300, $S + ['rules' => 'integer|min:30|max:3600']),
                $d('payments.idempotency_ttl_hours', 'Idempotency Key Lifetime (hours)', $num, 24, $S + ['rules' => 'integer|min:1|max:168']),
                $d('payments.allow_auto_failover', 'Auto-switch Payment Provider After An Unclear Result', $bool, false, $L + ['description' => 'Locked OFF: never switch providers blindly after an ambiguous payment outcome.']),
            ],

            /* ══════════════ WITHDRAWALS & PAYOUTS ══════════════ */
            'payouts' => [
                $d('withdrawals.enabled', 'Withdrawals Enabled', $bool, false, $P + $S),
                $d('withdrawals.minimum_usd', 'Minimum Withdrawal (USD equivalent)', $dec, '20', $P + $S + ['rules' => 'numeric|min:0']),
                $d('withdrawals.daily_limit_usd', 'Daily Withdrawal Limit (USD equivalent)', $dec, '5000', $P + $S + ['rules' => 'numeric|min:0']),
                $d('withdrawals.manual_review_threshold_usd', 'Manual Review Above (USD)', $dec, '1000', $S + ['rules' => 'numeric|min:0']),
                $d('withdrawals.dual_approval_threshold_usd', 'Two-Person Approval Above (USD)', $dec, '5000', $S + ['rules' => 'numeric|min:0']),
                $d('withdrawals.auto_approve_enabled', 'Auto-approve Small Withdrawals', $bool, false, $S),
                $d('withdrawals.new_account_cooling_off_hours', 'Cooling-off For New Payout Accounts (hours)', $num, 24, $S + ['rules' => 'integer|min:0|max:720']),
                $d('withdrawals.processing_note', 'Withdrawal Note Shown To Users', $text, 'Withdrawals are reviewed for security before processing.', $P),
                $d('payouts.max_accounts_per_user', 'Max Payout Accounts Per User', $num, 5, $S + ['rules' => 'integer|min:1|max:20']),
            ],

            /* ══════════════ ORDERS & ORDER PROTECTION ══════════════ */
            'orders' => [
                $d('orders.number_prefix', 'Order Number Prefix', $text, 'GL-', ['rules' => 'string|max:6']),
                $d('orders.protection_enabled', 'Order Protection Enabled', $bool, false, $P + $S + ['description' => 'Turn on only after the provider and legal structure for holding funds are approved.']),
                $d('orders.protection_mechanism', 'Order Protection Mechanism', $select, 'none', $S + ['options' => ['none' => 'None', 'provider_hold' => 'Provider-supported hold', 'delayed_payout' => 'Delayed seller payout', 'internal_restricted' => 'Internal restricted liability (needs legal approval)']]),
                $d('orders.protection_label', 'Label Shown To Buyers', $text, 'Order protection', $P + $S + ['description' => 'Use "escrow" only if legal.allow_escrow_wording is on.']),
                $d('orders.seller_deadline_hours', 'Seller Delivery Deadline (hours)', $num, 24, $P + $S + ['rules' => 'integer|min:1|max:720']),
                $d('orders.grace_hours', 'Grace Period After Deadline (hours)', $num, 6, $S + ['rules' => 'integer|min:0|max:168']),
                $d('orders.auto_refund_on_timeout', 'Start Refund When Delivery Times Out', $bool, false, $S),
                $d('orders.auto_release_enabled', 'Auto-release Funds After Buyer Silence', $bool, false, $S),
                $d('orders.auto_release_after_hours', 'Auto-release After (hours)', $num, 72, $S + ['rules' => 'integer|min:1|max:720']),
                $d('orders.dispute_window_days', 'Dispute Window (days)', $num, 7, $P + $S + ['rules' => 'integer|min:1|max:90']),
                $d('orders.stock_reservation_minutes', 'Stock Reservation At Checkout (minutes)', $num, 15, ['rules' => 'integer|min:1|max:120']),
                $d('orders.max_items_per_order', 'Max Items Per Order', $num, 20, ['rules' => 'integer|min:1|max:200']),
                $d('orders.cancellation_before_accept', 'Buyer May Cancel Before Seller Accepts', $bool, true, $P),
                $d('orders.refund_policy_text', 'Refund Policy Summary', $area, 'Digital products are eligible for a refund when they are not delivered or differ materially from the listing. Disputes must be opened within the dispute window. A refund is shown as completed only after the payment provider confirms it.', $P),
                $d('orders.inspection_hours', 'Check Window After Delivery (hours)', $num, 24, $P + ['rules' => 'integer|min:1|max:720']),
                $d('orders.purchase_limit_per_minute', 'Order Attempts Per Minute (per user)', $num, 6, $S + ['rules' => 'integer|min:1|max:60']),
                $d('orders.max_quantity_per_item', 'Max Quantity Per Order Line', $num, 100, $S + ['rules' => 'integer|min:1|max:1000']),
                $d('disputes.response_sla_hours', 'Dispute Response Target (hours)', $num, 24, $S + ['rules' => 'integer|min:1|max:168']),
                $d('disputes.require_evidence', 'Require Evidence To Open A Dispute', $bool, false),
            ],

            /* ══════════════ SELLERS, KYC & PLANS ══════════════ */
            'sellers' => [
                $d('seller.verification_required', 'Require KYC Before Publishing', $bool, true, $P + $S),
                $d('seller.require_active_plan', 'Require An Active Plan To Publish', $bool, true, $P + $S),
                $d('seller.listing_review_required', 'Review New Listings Before They Go Live', $bool, true, $P),
                $d('seller.stories_enabled', 'Seller Stories Enabled', $bool, true, $P),
                $d('seller.story_lifetime_hours', 'Story Lifetime (hours)', $num, 24, $P + ['rules' => 'integer|min:1|max:168']),
                $d('seller.min_listing_price_usd', 'Minimum Listing Price (USD)', $dec, '0.10', ['rules' => 'numeric|min:0']),
                $d('seller.public_store_links', 'Public Store Links', $bool, true, $P),
                $d('plans.default_trial_days', 'Default Trial Days', $num, 0, $S + ['rules' => 'integer|min:0|max:90']),
                $d('plans.default_grace_days', 'Default Grace Days After A Failed Renewal', $num, 3, $S + ['rules' => 'integer|min:0|max:30']),
                $d('kyc.max_attempts', 'Max KYC Attempts', $num, 3, $S + ['rules' => 'integer|min:1|max:10']),
                $d('kyc.review_target_hours', 'KYC Review Target (hours)', $num, 24, $P + ['rules' => 'integer|min:1|max:240']),
                $d('kyc.expiry_months', 'Approved KYC Valid For (months)', $num, 24, $S + ['rules' => 'integer|min:1|max:120']),
                $d('kyc.data_retention_days', 'KYC Data Retention (days)', $num, 730, $S + ['rules' => 'integer|min:30|max:3650', 'description' => 'Set with legal advice for your countries. Documents are deleted after this period.']),
                $d('kyc.require_selfie', 'Require Selfie Check', $bool, true, $S),
            ],

            /* ══════════════ SERVICE AVAILABILITY ══════════════ */
            'services' => [
                $d('services.marketplace_listings.enabled', 'Marketplace Listings (accounts, digital items)', $bool, true, $P),
                $d('services.digital_products.enabled', 'Digital Products', $bool, true, $P),
                $d('services.subscriptions.enabled', 'Authorized Subscriptions', $bool, true, $P),
                $d('services.website_templates.enabled', 'Website Templates', $bool, true, $P),
                $d('services.website_service.enabled', 'Website Building Service (Greenland staff)', $bool, false, $P),
                $d('services.social_engagement.enabled', 'Social Media Marketing', $bool, false, $P + $S),
                $d('services.temporary_numbers.enabled', 'Temporary Numbers', $bool, false, $P + $S),
                $d('services.proxies.enabled', 'Proxies', $bool, false, $P + $S),
                $d('services.esim_data.enabled', 'eSIM And Mobile Data', $bool, false, $P + $S),
                $d('services.topups.enabled', 'Mobile Top-ups', $bool, false, $P + $S),
                $d('services.gifts.enabled', 'Gifts And Gift Cards', $bool, false, $P + $S),
                $d('services.domains.enabled', 'Domains', $bool, false, $P + $S),
                $d('boost.auto_reprice', 'Reprice Boosting When Provider Cost Changes', $bool, true, $S + ['description' => 'A price jump over 100% is blocked and needs a manual review.']),
                $d('services.freelance.enabled', 'Freelance Marketplace', $bool, false, $P),
                $d('services.p2p.enabled', 'P2P Marketplace', $bool, false, $L + $P + ['description' => 'Locked OFF until counsel, provider and compliance approvals are documented.']),
                $d('services.p2p.crypto_enabled', 'Real-money Crypto P2P', $bool, false, $L + ['description' => 'Locked OFF (blueprint section 11).']),
                $d('services.social_engagement.disclaimer', 'Social Marketing Disclaimer', $area, $serviceDisclaimerSocial, $P),
                $d('services.temporary_numbers.acceptable_use', 'Temporary Numbers Acceptable Use', $area, $serviceDisclaimerNumbers, $P),
                $d('services.proxies.acceptable_use', 'Proxies Acceptable Use', $area, $serviceDisclaimerProxies, $P),
                $d('services.social_boost.enabled', 'Show Social Media Boosting', $bool, false, $P),
                $d('boost.compliance_approved', 'Boosting Compliance Approved', $bool, false, $S + ['description' => 'Turn on only after written resale permission from your provider and review of the target platforms rules.']),
                $d('boost.margin_percent', 'Default Boosting Margin (%)', $num, 25, $S + ['rules' => 'numeric|min:0|max:500']),
                $d('p2p.enabled', 'Show The P2P Marketplace', $bool, false, $P),
                $d('p2p.trading_enabled', 'Allow P2P Trading', $bool, false, $S + ['description' => 'Keep off until legal, provider and payment approval are documented.']),
                $d('p2p.default_asset', 'Default P2P Asset', $num, 'USDT', $P),
                $d('p2p.default_fiat', 'Default P2P Fiat Currency', $num, 'NGN', $P),
                $d('p2p.per_page', 'P2P Offers Per Page', $num, 12, $P + ['rules' => 'integer|min:6|max:30']),
                $d('p2p.order_expiry_minutes', 'P2P Seller Transfer Deadline (minutes)', $num, 30, $S + ['rules' => 'integer|min:5|max:120']),
                $d('p2p.confirmation_window_minutes', 'P2P Buyer Confirmation Window (minutes)', $num, 60, $S + ['rules' => 'integer|min:5|max:1440']),
                $d('numbers.default_expiry_minutes', 'Number Activation Window (minutes)', $num, 10, $P + ['rules' => 'integer|min:1|max:1440']),
                $d('numbers.otp_retention_hours', 'Keep Received Codes For (hours)', $num, 24, $S + ['rules' => 'integer|min:1|max:720', 'description' => 'Do not keep codes longer than necessary.']),
                $d('numbers.max_active_per_user', 'Max Active Numbers Per User', $num, 5, $S + ['rules' => 'integer|min:1|max:50']),
                $d('numbers.country_allowlist', 'Countries Offered For Numbers', $json, ['US', 'GB', 'NG', 'CA', 'DE', 'FR'], $S + ['description' => 'ISO codes. An empty list means no country is offered.']),
                $d('numbers.prohibited_services', 'Services Blocked For Numbers', $json, [], $S),
                $d('proxies.credential_reveal_limit', 'Max Credential Reveals Per Order', $num, 3, $S + ['rules' => 'integer|min:1|max:20']),
                $d('website.default_revision_count', 'Included Website Revisions', $num, 2, ['rules' => 'integer|min:0|max:20']),
                $d('website.default_delivery_days', 'Default Website Delivery (days)', $num, 14, ['rules' => 'integer|min:1|max:180']),
                $d('website.credential_policy', 'Credential Safety Notice', $area, 'Never send hosting, registrar, database or email passwords in chat. Use the secure upload or a temporary credential, and we will revoke access after handover.', $P),
            ],

            /* ══════════════ CATALOG & REVIEWS ══════════════ */
            'catalog' => [
                $d('catalog.listings_per_page', 'Listings Per Page', $num, 24, $P + ['rules' => 'integer|min:6|max:100']),
                $d('catalog.default_sort', 'Default Sort', $select, 'recommended', $P + ['options' => ['recommended' => 'Recommended', 'newest' => 'Newest', 'selling' => 'Best selling', 'low' => 'Lowest price', 'rated' => 'Highest rated']]),
                $d('catalog.show_stock', 'Show Stock Count', $bool, true, $P),
                $d('catalog.show_sales_count', 'Show Sold Count', $bool, true, $P),
                $d('catalog.search_driver', 'Search Engine', $select, 'database', ['options' => ['database' => 'Database', 'meilisearch' => 'Meilisearch', 'typesense' => 'Typesense']]),
                $d('catalog.public_browsing', 'Let Visitors Browse Without Signing In', $bool, true, $P + ['description' => 'Visitors can browse but must sign in to place an order.']),
                $d('catalog.featured_count', 'Featured Listings On The Marketplace Page', $num, 8, $P + ['rules' => 'integer|min:0|max:24']),
                $d('catalog.related_count', 'Related Listings Shown On A Listing', $num, 4, $P + ['rules' => 'integer|min:0|max:12']),
                $d('catalog.search_min_length', 'Minimum Search Length', $num, 2, $P + ['rules' => 'integer|min:1|max:10']),
                $d('catalog.show_seller_names', 'Show Seller Names', $bool, true, $P),
                $d('catalog.hide_empty_categories', 'Hide Categories With No Listings', $bool, false, $P + ['description' => 'Turn on at launch. Off while the catalog is still being filled.']),
                $d('catalog.excluded_service_types', 'Service Types Kept Out Of The Marketplace', $json, ['freelance'], ['description' => 'Categories with these service types have their own pages.']),
                $d('reviews.enabled', 'Reviews Enabled', $bool, true, $P),
                $d('reviews.verified_purchase_only', 'Only Verified Buyers Can Review', $bool, true, $P),
                $d('reviews.moderation_required', 'Moderate Reviews Before Publishing', $bool, false),
                $d('reviews.allow_seller_reply', 'Sellers May Reply To Reviews', $bool, true, $P),
            ],

            /* ══════════════ NOTIFICATIONS, EMAIL & SMS ══════════════ */
            'notifications' => [
                $d('mail.from_name', 'Email From Name', $text, 'Greenland', ['rules' => 'string|max:100']),
                $d('mail.from_address', 'Email From Address', $email, '', $S),
                $d('mail.reply_to', 'Email Reply-To', $email, ''),
                $d('mail.transactional_enabled', 'Transactional Email Enabled', $bool, true, $S),
                $d('mail.marketing_requires_consent', 'Marketing Email Needs Consent', $bool, true, $L + ['description' => 'Locked ON: no marketing email without consent.']),
                $d('notifications.database_enabled', 'In-app Notifications', $bool, true),
                $d('notifications.email_enabled', 'Email Notifications', $bool, true),
                $d('notifications.sms_enabled', 'SMS Notifications', $bool, false, $S),
                $d('notifications.retention_days', 'Keep Notifications (days)', $num, 90, ['rules' => 'integer|min:7|max:730']),
                $d('notifications.categories', 'Notification Categories', $json, ['orders', 'wallet', 'messages', 'merchant', 'security', 'promo'], ['description' => 'Categories users can set preferences for.']),
                $d('sms.sender_id', 'SMS Sender ID', $text, 'Greenland', $S + ['rules' => 'string|max:11', 'description' => 'Must be registered where the country requires it.']),
                $d('sms.country_allowlist', 'Countries We May Send SMS To', $json, ['NG', 'US', 'GB'], $S + ['description' => 'Anti toll-fraud control. Empty means none.']),
                $d('sms.otp_length', 'OTP Length', $num, 6, $S + ['rules' => 'integer|min:4|max:8']),
                $d('sms.otp_expiry_minutes', 'OTP Expiry (minutes)', $num, 10, $S + ['rules' => 'integer|min:1|max:30']),
                $d('sms.otp_max_attempts', 'OTP Max Wrong Attempts', $num, 5, $S + ['rules' => 'integer|min:3|max:10']),
                $d('sms.otp_resend_cooldown_seconds', 'OTP Resend Cooldown (seconds)', $num, 60, $S + ['rules' => 'integer|min:30|max:600']),
                $d('sms.daily_cap_per_user', 'SMS Per User Per Day', $num, 10, $S + ['rules' => 'integer|min:1|max:100']),
                $d('sms.daily_cost_cap_usd', 'SMS Spend Cap Per Day (USD)', $dec, '50', $S + ['rules' => 'numeric|min:0']),
            ],

            /* ══════════════ MESSAGING & FILES ══════════════ */
            'messaging' => [
                $d('chat.enabled', 'Order Chat Enabled', $bool, true, $P),
                $d('chat.realtime_enabled', 'Real-time Chat', $bool, true),
                $d('chat.max_message_length', 'Max Message Length', $num, 2000, ['rules' => 'integer|min:100|max:10000']),
                $d('chat.attachments_enabled', 'Allow Attachments', $bool, true, $P),
                $d('chat.safety_notice', 'Chat Safety Notice', $text, 'Never share passwords or 2FA codes. Keep payments inside Greenland.', $P),
                $d('uploads.max_image_mb', 'Max Image Size (MB)', $num, 5, $P + ['rules' => 'integer|min:1|max:25']),
                $d('uploads.max_document_mb', 'Max Document Size (MB)', $num, 8, $P + ['rules' => 'integer|min:1|max:50']),
                $d('uploads.allowed_image_types', 'Allowed Image Types', $json, ['jpg', 'jpeg', 'png', 'webp'], $S),
                $d('uploads.malware_scan_required', 'Require Malware Scan', $bool, true, $L + ['description' => 'Locked ON for private uploads.']),
                $d('uploads.signed_url_minutes', 'Private File Link Lifetime (minutes)', $num, 10, $S + ['rules' => 'integer|min:1|max:60']),
            ],

            /* ══════════════ SUPPORT & AI ══════════════ */
            'support' => [
                $d('support.enabled', 'Support Centre Enabled', $bool, true, $P),
                $d('support.live_chat_enabled', 'Live Chat Enabled', $bool, false, $P),
                $d('support.ticket_categories', 'Ticket Categories', $json, ['Account & access', 'Seller onboarding & verification', 'Wallet & payments', 'Orders & delivery', 'Social media marketing & engagement', 'Temporary numbers & SMS', 'Proxies', 'Mobile data & eSIM', 'Digital gifts & gift cards', 'Authorized subscriptions', 'Domains & websites', 'Website templates & custom builds', 'Digital products', 'Freelance marketplace', 'P2P marketplace', 'Security', 'Technical issue', 'Other'], $P),
                $d('support.business_hours', 'Support Hours', $text, '', $P + ['description' => 'Public support hours displayed in the Help Center and in-app support when configured.']),
                $d('support.assistant_enabled', 'FAQ Support Assistant Enabled', $bool, true, $P + ['description' => 'Enables the local assistant that matches questions to published FAQ answers. It does not use an external AI provider.']),
                $d('support.max_open_tickets', 'Maximum Open Support Tickets', $num, 5, $S + ['rules' => 'integer|min:0|max:100']),
                $d('support.ai_enabled', 'AI Support Enabled', $bool, false, $P + $S),
                $d('support.ai_escalation_confidence', 'Escalate To A Human Below Confidence', $dec, '0.70', $S + ['rules' => 'numeric|min:0|max:1']),
                $d('support.ai_disclosure', 'AI Disclosure Text', $text, 'You are chatting with an AI assistant. It cannot release funds or change verification decisions.', $P),
                $d('support.ai_can_release_funds', 'AI May Release Funds', $bool, false, $L + ['description' => 'Locked OFF by design (blueprint: AI cannot release funds or change KYC outcomes).']),
            ],

            /* ══════════════ REFERRALS ══════════════ */
            'referrals' => [
                $d('referrals.enabled', 'Referrals Enabled', $bool, false, $P),
                $d('referrals.reward_amount', 'Reward Per Qualified Referral', $dec, '5', $S + ['rules' => 'numeric|min:0']),
                $d('referrals.reward_currency', 'Reward Currency', $text, 'USD', $S + ['rules' => 'string|size:3']),
                $d('referrals.seller_reward_amount', 'Reward When Referral Becomes A Verified Seller', $dec, '25', $S + ['rules' => 'numeric|min:0']),
                $d('referrals.qualifying_events', 'Qualifying Events', $json, ['first_completed_order', 'seller_verified'], $S),
                $d('referrals.reward_hold_days', 'Hold Reward Before Paying (days)', $num, 7, $S + ['rules' => 'integer|min:0|max:90', 'description' => 'Lets refunds and reversals happen first.']),
                $d('referrals.attribution_days', 'Referral Link Valid For (days)', $num, 30, ['rules' => 'integer|min:1|max:365']),
                $d('referrals.max_rewards_per_user', 'Max Rewards Per Referrer (0 = unlimited)', $num, 0, $S + ['rules' => 'integer|min:0']),
            ],

            /* ══════════════ PROVIDERS & OPERATIONS ══════════════ */
            'providers' => [
                $d('providers.request_timeout_seconds', 'Provider Request Timeout (seconds)', $num, 25, $S + ['rules' => 'integer|min:5|max:120']),
                $d('providers.health_check_minutes', 'Health Check Interval (minutes)', $num, 15, ['rules' => 'integer|min:1|max:240']),
                $d('providers.unhealthy_after_failures', 'Mark Unhealthy After Failures', $num, 3, ['rules' => 'integer|min:1|max:20']),
                $d('providers.auto_publish_catalog', 'Auto-publish Synced Provider Products', $bool, false, $L + ['description' => 'Locked OFF: synced services are never published without manual review.']),
                $d('providers.log_redacted_payloads', 'Keep Redacted Provider Payloads', $bool, true, $S),
                $d('providers.payload_retention_days', 'Keep Provider Payloads (days)', $num, 30, $S + ['rules' => 'integer|min:1|max:365']),
                $d('ops.queue_lag_alert_seconds', 'Alert When Queue Lag Exceeds (seconds)', $num, 60, ['rules' => 'integer|min:5|max:3600']),
                $d('ops.failed_jobs_alert_threshold', 'Alert When Failed Jobs Exceed', $num, 10, ['rules' => 'integer|min:1|max:1000']),
            ],

            /* ══════════════ LEGAL & COMPLIANCE ══════════════ */
            'legal' => [
                $d('legal.minimum_age', 'Minimum Age', $num, 18, $P + $S + ['rules' => 'integer|min:13|max:21']),
                $d('legal.cookie_banner_enabled', 'Cookie Banner', $bool, true, $P),
                $d('legal.privacy_contact_email', 'Privacy Contact Email', $email, '', $P),
                $d('terms_version', 'Terms Version', $text, '1.0', $S + ['rules' => 'string|max:40', 'description' => 'Changing this version requires users to accept the current terms again.']),
                $d('privacy_version', 'Privacy Policy Version', $text, '1.0', $S + ['rules' => 'string|max:40']),
                $d('risk_disclosure_version', 'Risk Disclosure Version', $text, '1.0', $S + ['rules' => 'string|max:40']),
                $d('legal.allow_escrow_wording', 'Allow The Word "Escrow" In The UI', $bool, false, $P + $S + ['description' => 'Turn on only if the payment partner and legal structure explicitly authorise escrow.']),
                $d('legal.require_terms_acceptance', 'Require Terms Acceptance At Sign-up', $bool, true, $P),
                $d('legal.show_acceptable_use_before_order', 'Show Acceptable-use Text Before Ordering Restricted Services', $bool, true, $P),
            ],
        ];
    }
}
