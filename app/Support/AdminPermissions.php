<?php

namespace App\Support;

use App\Enums\AdminRole;

class AdminPermissions
{
    /**
     * Permission catalogue: group => [resource => [actions]].
     * Final names are "resource.action". Names containing "reveal" expose secrets or private data.
     *
     * @return array<string, array<string, array<int, string>>>
     */
    public static function catalog(): array
    {
        $crud = fn (array $x = []) => array_merge(['view', 'create', 'update', 'delete'], $x);
        $v = fn (array $x = []) => array_merge(['view'], $x);

        return [
            'Administration' => [
                'admins'        => $crud(['suspend', 'assign-roles', 'reset-password', 'reset-two-factor']),
                'roles'         => $crud(['assign-permissions']),
                'permissions'   => $v(),
                'settings'      => $v(['edit', 'edit-sensitive', 'view-audit']),
                'audit'         => $v(['export']),
                'system'        => ['view-horizon', 'view-pulse', 'maintenance-mode', 'clear-cache', 'view-outbox', 'retry-outbox', 'view-failed-jobs'],
                'dashboard'     => ['view', 'view-finance', 'view-providers', 'view-support', 'view-services'],
                'reports'       => ['view', 'export'],
            ],
            'Content' => [
                'pages'         => $crud(['publish', 'manage-sections']),
                'announcements' => $crud(['publish']),
                'faqs'          => $crud(),
                'policies'      => $crud(['publish']),
                'media'         => ['view', 'upload', 'delete'],
                'notifications' => ['view', 'broadcast'],
                'notification-preferences' => $v(),
            ],
            'Geography' => [
                'countries'     => ['view', 'update', 'manage-money-switches', 'set-risk-level', 'set-launch-status'],
                'states'        => ['view', 'update'],
                'cities'        => ['view', 'update'],
                'geo'           => ['sync'],
            ],
            'Currency and FX' => [
                'currencies'        => $crud(['manage-money-switches']),
                'currency-settings' => ['view', 'update'],
                'fx-rates'          => ['view', 'sync', 'resync'],
                'fx-policy'         => ['view', 'update'],
                'fx-quotes'         => $v(),
                'fx-providers'      => $crud(),
                'fx-provider-credentials' => ['view', 'rotate'],
            ],
            'Providers' => [
                'providers'            => $crud(['enable', 'disable', 'set-default', 'manage-priority', 'test-connection', 'view-health']),
                'provider-accounts'    => ['view', 'create', 'update', 'rotate-secret-version'],
                'provider-capabilities' => $crud(),
                'provider-mappings'    => $crud(['approve', 'publish', 'sync-catalog']),
                'provider-price-snapshots' => $v(),
                'provider-attempts'    => ['view', 'review-ambiguous'],
                'provider-webhooks'    => ['view', 'replay'],
                'payment-gateways'     => $crud(['enable', 'set-live-mode']),
            ],
            'Catalogue' => [
                'categories'          => $crud(['reorder']),
                'category-attributes' => $crud(),
                'products'            => $crud(['approve', 'reject', 'feature', 'pause', 'manage-stock']),
                'product-stock'       => ['view', 'create', 'delete', 'reveal'],
                'reviews'             => ['view', 'moderate', 'delete', 'reply'],
            ],
            'Orders and disputes' => [
                'orders'            => ['view', 'add-note', 'cancel', 'transition', 'refund', 'release-funds', 'view-financials'],
                'order-deliveries'  => ['view', 'reveal', 'redact'],
                'order-holds'       => ['view', 'freeze', 'release', 'refund'],
                'order-messages'    => ['view', 'moderate'],
                'disputes'          => ['view', 'assign', 'respond', 'decide', 'decide-high-value', 'close', 'view-internal-notes'],
                'dispute-evidence'  => ['view', 'reveal'],
            ],
            'Finance' => [
                'payments'          => ['view', 'view-attempts'],
                'payment-webhooks'  => $v(),
                'refunds'           => ['view', 'create', 'approve', 'approve-high-value', 'retry'],
                'deposits'          => ['view', 'review', 'confirm-manual', 'reject', 'reverse'],
                'withdrawals'       => ['view', 'review', 'approve', 'approve-high-value', 'reject', 'queue', 'mark-paid-manual', 'reverse'],
                'payout-accounts'   => ['view', 'verify', 'suspend', 'reveal'],
                'wallet-accounts'   => ['view', 'freeze'],
                'wallet-transactions' => $v(),
                'ledger'            => ['view', 'export', 'create-adjustment', 'reverse'],
                'reconciliations'   => ['view', 'run', 'resolve', 'export'],
                'platform-fees'     => ['view', 'update'],
                'seller-balances'   => $v(),
                'idempotency-keys'  => $v(),
            ],
            'Customers and sellers' => [
                'users'             => ['view', 'update', 'suspend', 'ban', 'unlock', 'reset-two-factor', 'export-data', 'reveal-contact', 'impersonate', 'delete'],
                'seller-profiles'   => ['view', 'update', 'suspend', 'verify'],
                'seller-plans'      => $crud(['change-price']),
                'seller-subscriptions' => ['view', 'create', 'cancel', 'extend'],
                'seller-invoices'   => ['view', 'void'],
                'seller-entitlements' => ['view', 'override'],
                'seller-usage'      => ['view', 'reset'],
                'referral-codes'    => ['view', 'update'],
                'referral-attributions' => ['view', 'reject'],
                'referral-qualifications' => ['view', 'reverse'],
                'referral-rewards'  => ['view', 'approve', 'pay', 'reverse'],
            ],
            'Verification (KYC)' => [
                'kyc-levels'         => $crud(),
                'kyc-verifications'  => ['view', 'review', 'approve', 'decline', 'request-resubmission', 'delete-data'],
                'kyc-documents'      => ['view', 'reveal', 'download'],
                'kyc-manual-reviews' => ['view', 'assign', 'decide'],
            ],
            'Social media' => [
                'social-media-platforms' => $crud(),
                'social-media-services'  => $crud(['publish']),
            ],
            'Gifts and gift cards' => [
                'gift-categories'   => $crud(),
                'gifts'             => $crud(['publish']),
                'gift-options'      => $crud(),
                'gift-deliveries'   => ['view', 'update-status', 'add-tracking', 'cancel', 'reveal-address', 'redact-address'],
                'gift-card-brands'  => $crud(),
                'gift-card-offers'  => $crud(['approve', 'reject', 'pause']),
                'gift-card-orders'  => ['view', 'update-status', 'reveal-code'],
            ],
            'Premium services' => [
                'premium-categories' => $crud(),
                'premium-services'   => $crud(),
                'premium-plans'      => $crud(),
                'premium-orders'     => ['view', 'fulfill', 'cancel', 'reveal-recipient'],
            ],
            'Temporary numbers' => [
                'number-services'        => $crud(),
                'number-offers'          => ['view', 'update', 'approve', 'reject', 'change-price'],
                'number-provider-catalog' => ['view', 'sync'],
                'number-activations'     => ['view', 'cancel', 'refund'],
                'number-rentals'         => ['view', 'cancel', 'refund'],
                'number-messages'        => ['view', 'reveal'],
                'number-restrictions'    => $crud(),
                'number-usage-charges'   => ['view', 'adjust'],
                'number-abuse-reports'   => ['view', 'review', 'action'],
            ],
            'Mobile top-ups' => [
                'topup-operators'         => $crud(),
                'topup-products'          => ['view', 'update', 'approve', 'reject', 'change-markup', 'sync'],
                'topup-provider-accounts' => ['view', 'update', 'view-balance'],
                'topup-orders'            => ['view', 'retry', 'refund', 'reveal-recipient'],
            ],
            'Proxies' => [
                'proxy-products'     => $crud(['approve', 'reject', 'sync', 'enable-sales']),
                'proxy-orders'       => ['view', 'suspend', 'cancel', 'refund'],
                'proxy-credentials'  => ['view', 'reveal', 'revoke'],
                'proxy-usage'        => $v(),
                'proxy-restrictions' => $crud(),
                'proxy-abuse-reports' => ['view', 'review', 'action'],
            ],
            'P2P exchange' => [
                'p2p'               => ['enable-trading'],
                'p2p-assets'        => $crud(),
                'p2p-networks'      => $crud(),
                'p2p-asset-networks' => $crud(),
                'p2p-merchants'     => ['view', 'approve', 'suspend'],
                'p2p-ads'           => ['view', 'moderate', 'suspend'],
                'p2p-orders'        => ['view', 'freeze', 'resolve'],
            ],
            'Website services' => [
                'website-packages'     => $crud(['publish']),
                'website-templates'    => $crud(),
                'website-quotations'   => ['view', 'create', 'update', 'send', 'approve', 'cancel'],
                'website-projects'     => ['view', 'view-assigned', 'create', 'update', 'assign', 'deliver', 'complete', 'cancel'],
                'website-project-requirements' => ['view', 'update'],
                'website-project-milestones'   => $crud(),
                'website-project-deliverables' => ['view', 'upload', 'delete'],
                'website-project-revisions'    => ['view', 'decide', 'quote-extra'],
                'website-project-messages'     => ['view', 'send'],
                'website-project-files'        => ['view', 'upload', 'reveal', 'delete'],
                'website-project-domains'      => ['view', 'update'],
                'website-project-deployments'  => ['view', 'create', 'rollback'],
                'website-project-events'       => $v(),
            ],
            'Freelance marketplace' => [
                'freelancer-profiles' => ['view', 'review', 'approve', 'reject', 'suspend'],
                'freelance-extras'    => ['view', 'update'],
                'freelance-projects'  => ['view', 'update', 'intervene'],
            ],
            'Support' => [
                'support-tickets' => ['view', 'view-assigned', 'create', 'reply', 'assign', 'change-status', 'change-priority', 'add-internal-note', 'close', 'delete'],
                'support-chats'   => ['view', 'join', 'transfer', 'view-ai-transcripts'],
            ],
        ];
    }

    /** @return array<int, string> every permission name, unique */
    public static function all(): array
    {
        $names = [];
        foreach (self::catalog() as $resources) {
            foreach ($resources as $resource => $actions) {
                foreach ($actions as $action) {
                    $names[] = "{$resource}.{$action}";
                }
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * Default permissions per role, written as fnmatch patterns ("*" also matches dots).
     * Roles other than Super Administrator are only given these when first created.
     *
     * @return array<string, array{include: array<int,string>, exclude: array<int,string>, description: string}>
     */
    public static function roles(): array
    {
        return [
            AdminRole::SuperAdministrator->value => [
                'description' => 'Owner access to everything, including role management and all reveal actions.',
                'include' => ['*'], 'exclude' => [],
            ],
            AdminRole::PlatformAdministrator->value => [
                'description' => 'Runs the platform day to day. No role management, no money adjustments, no secret reveals, no high-value approvals.',
                'include' => ['*'],
                'exclude' => [
                    'roles.*', 'permissions.*', 'admins.delete', 'admins.assign-roles', 'admins.reset-two-factor',
                    'settings.edit-sensitive', '*.reveal*', 'kyc-documents.download',
                    'ledger.create-adjustment', 'ledger.reverse', '*.approve-high-value', 'withdrawals.mark-paid-manual',
                    'wallet-accounts.freeze', 'payment-gateways.set-live-mode', 'proxy-products.enable-sales',
                    'p2p.enable-trading', 'users.impersonate', 'users.delete',
                ],
            ],
            AdminRole::MarketplaceManager->value => [
                'description' => 'Catalogue, service listings and seller moderation. No finance, no secrets.',
                'include' => [
                    'categories.*', 'category-attributes.*', 'products.*', 'reviews.*',
                    'orders.view', 'orders.add-note', 'order-messages.view', 'order-messages.moderate',
                    'seller-profiles.view', 'seller-profiles.update', 'seller-profiles.suspend', 'seller-plans.view',
                    'seller-subscriptions.view', 'seller-usage.view', 'users.view',
                    'social-media-platforms.*', 'social-media-services.*', 'gift-categories.*', 'gifts.*', 'gift-options.*',
                    'gift-card-brands.*', 'gift-card-offers.*', 'premium-categories.*', 'premium-services.*', 'premium-plans.*',
                    'number-services.*', 'number-offers.view', 'number-offers.update', 'number-offers.approve', 'number-offers.reject',
                    'number-restrictions.*', 'topup-operators.*', 'topup-products.view', 'topup-products.update',
                    'topup-products.approve', 'topup-products.reject', 'proxy-products.view', 'proxy-products.update',
                    'proxy-products.approve', 'proxy-products.reject', 'proxy-restrictions.*',
                    'p2p-assets.view', 'p2p-merchants.view', 'p2p-ads.*', 'freelancer-profiles.*', 'freelance-extras.*',
                    'freelance-projects.view', 'website-packages.*', 'website-templates.*', 'announcements.view', 'faqs.view',
                    'dashboard.view', 'dashboard.view-services', 'reports.view',
                ],
                'exclude' => ['*.reveal*', 'product-stock.*'],
            ],
            AdminRole::VerificationOfficer->value => [
                'description' => 'Reviews seller identity verification. Can open verification documents, nothing financial.',
                'include' => [
                    'kyc-levels.view', 'kyc-verifications.view', 'kyc-verifications.review', 'kyc-verifications.approve',
                    'kyc-verifications.decline', 'kyc-verifications.request-resubmission',
                    'kyc-documents.view', 'kyc-documents.reveal', 'kyc-manual-reviews.*',
                    'seller-profiles.view', 'seller-profiles.verify', 'users.view', 'dashboard.view',
                ],
                'exclude' => [],
            ],
            AdminRole::SupportAgent->value => [
                'description' => 'Tickets and chat. No identity documents and no financial access.',
                'include' => [
                    'support-tickets.view', 'support-tickets.view-assigned', 'support-tickets.create', 'support-tickets.reply',
                    'support-tickets.assign', 'support-tickets.change-status', 'support-tickets.change-priority',
                    'support-tickets.add-internal-note', 'support-tickets.close',
                    'support-chats.view', 'support-chats.join', 'support-chats.transfer',
                    'orders.view', 'order-messages.view', 'order-deliveries.view', 'disputes.view', 'disputes.respond',
                    'users.view', 'seller-profiles.view', 'faqs.view', 'announcements.view', 'dashboard.view', 'dashboard.view-support',
                ],
                'exclude' => [],
            ],
            AdminRole::FinanceOfficer->value => [
                'description' => 'Payments, refunds, payouts, ledger and reconciliation. Two different people must approve high-value actions.',
                'include' => [
                    'payments.*', 'payment-webhooks.view', 'refunds.*', 'deposits.*', 'withdrawals.*',
                    'payout-accounts.view', 'payout-accounts.verify', 'payout-accounts.suspend',
                    'wallet-accounts.*', 'wallet-transactions.view', 'ledger.*', 'reconciliations.*', 'platform-fees.*',
                    'seller-balances.view', 'seller-invoices.*', 'seller-subscriptions.view', 'referral-rewards.*',
                    'order-holds.*', 'orders.view', 'orders.view-financials', 'orders.refund', 'orders.release-funds',
                    'disputes.view', 'currencies.view', 'currency-settings.view', 'fx-rates.view', 'fx-quotes.view',
                    'idempotency-keys.view', 'system.view-outbox', 'dashboard.view', 'dashboard.view-finance', 'reports.*',
                ],
                'exclude' => [],
            ],
            AdminRole::ContentManager->value => [
                'description' => 'Website content, announcements, FAQs, policies and non-sensitive site settings.',
                'include' => [
                    'pages.*', 'announcements.*', 'faqs.*', 'policies.*', 'media.*', 'notifications.view', 'notifications.broadcast',
                    'settings.view', 'settings.edit', 'categories.view', 'products.view', 'dashboard.view',
                ],
                'exclude' => [],
            ],
            AdminRole::ProviderOperationsManager->value => [
                'description' => 'Providers, health, catalogue syncs and FX feeds. Cannot change money switches or go live with a gateway.',
                'include' => [
                    'providers.*', 'provider-accounts.*', 'provider-capabilities.*', 'provider-mappings.*',
                    'provider-price-snapshots.view', 'provider-attempts.*', 'provider-webhooks.view', 'payment-gateways.view',
                    'fx-providers.*', 'fx-provider-credentials.view', 'fx-rates.*', 'fx-policy.view', 'fx-quotes.view',
                    'currencies.view', 'currency-settings.view', 'number-provider-catalog.*', 'topup-provider-accounts.*',
                    'topup-products.view', 'topup-products.sync', 'proxy-products.view', 'proxy-products.sync',
                    'social-media-services.view', 'geo.sync', 'system.view-horizon', 'system.view-pulse', 'system.view-outbox',
                    'system.view-failed-jobs', 'dashboard.view', 'dashboard.view-providers',
                ],
                'exclude' => [],
            ],
            AdminRole::ReadOnlyAuditor->value => [
                'description' => 'Can look at everything that is not secret. Cannot change anything or reveal sensitive data.',
                'include' => ['*.view', 'audit.*', 'reports.*', 'dashboard.*'],
                'exclude' => ['*.reveal*'],
            ],
            AdminRole::DisputeResolver->value => [
                'description' => 'Worker role: works dispute cases and order messages. Can request refunds but not approve them.',
                'include' => [
                    'disputes.view', 'disputes.assign', 'disputes.respond', 'disputes.decide', 'disputes.close', 'disputes.view-internal-notes',
                    'dispute-evidence.view', 'dispute-evidence.reveal', 'order-messages.*', 'orders.view', 'orders.add-note',
                    'refunds.view', 'refunds.create', 'order-holds.view', 'order-holds.freeze', 'reviews.view', 'reviews.moderate',
                    'users.view', 'dashboard.view', 'dashboard.view-support',
                ],
                'exclude' => [],
            ],
            AdminRole::FulfillmentOperator->value => [
                'description' => 'Worker role: manual fulfilment of gifts, premium orders, top-ups and the website projects assigned to them.',
                'include' => [
                    'gift-deliveries.*', 'premium-orders.view', 'premium-orders.fulfill', 'premium-orders.reveal-recipient',
                    'topup-orders.view', 'topup-orders.retry', 'website-projects.view-assigned', 'website-projects.update',
                    'website-projects.deliver', 'website-project-requirements.*', 'website-project-milestones.*',
                    'website-project-deliverables.*', 'website-project-revisions.view', 'website-project-messages.*',
                    'website-project-files.view', 'website-project-files.upload', 'website-project-domains.*',
                    'website-project-deployments.view', 'website-project-events.view',
                    'freelance-projects.view', 'orders.view', 'order-deliveries.view', 'order-messages.view', 'dashboard.view',
                ],
                'exclude' => [],
            ],
        ];
    }

    /** Resolve a role definition into concrete permission names. */
    public static function resolve(array $definition, ?array $all = null): array
    {
        $all ??= self::all();

        return array_values(array_filter($all, fn (string $name) => self::matches($name, $definition['include'])
            && ! self::matches($name, $definition['exclude'] ?? [])));
    }

    /** Include patterns that match nothing: almost always a typo. */
    public static function unmatchedPatterns(): array
    {
        $all = self::all();
        $bad = [];
        foreach (self::roles() as $role => $def) {
            foreach ($def['include'] as $pattern) {
                if (! array_filter($all, fn ($n) => fnmatch($pattern, $n))) {
                    $bad[] = "{$role}: {$pattern}";
                }
            }
        }

        return $bad;
    }

    private static function matches(string $name, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (fnmatch($pattern, $name)) {
                return true;
            }
        }

        return false;
    }
}