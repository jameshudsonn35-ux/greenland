# Greenland Platform - AI Context

Use this file as a starting prompt when working in this repository. It is an
orientation guide, not a replacement for reading the current implementation.
For any change, inspect the relevant model, enum, migration, service, test, and
call sites before editing.

## Project instructions for an AI coding assistant

- This is a Laravel 13 application targeting PHP 8.3. Follow the versions in
  `composer.json` and the existing application conventions.
- Keep changes scoped to the request. Do not invent a second architecture when
  an existing model, provider integration, order workflow, enum, trait, or
  service already covers the concern.
- Treat `database/migrations/` as the source of truth for intended schema.
  Models, casts, relations, and enums describe application behavior but do not
  replace the migration definition.
- Do not run `php artisan migrate` unless the user explicitly asks. The project
  owner runs migrations. A migration file being present does not mean its table
  exists in the connected database.
- Do not assume the live database is at the same schema revision as the source.
  The local SQLite database was inspected during preparation of this guide and
  did not have the application migrations applied. Recheck the target database
  before making claims about runtime schema.
- For schema changes, inspect earlier migrations affecting the same table,
  including `Schema::table` amendments. Preserve foreign key behavior, unique
  constraints, indexes, money precision, and deletion rules.
- Use backed enums for modeled lifecycle/status values where the project
  already uses them. Do not introduce string literals that diverge from an
  existing enum.
- Reuse the shared `Provider` / `ProviderAccount` integration model and generic
  order flow where applicable. Do not create a feature-specific provider
  credential system unless the existing design demonstrably requires one.
- Reuse the shared product/order architecture where applicable. Service
  catalogs may be feature-specific, while purchase and fulfillment records
  can connect back to `orders` and `order_items`.
- Use `displayMedia()` for icon/image/glyph presentation on schema that opts
  into the shared media convention. It creates `media_type`, `image`,
  `image_alt`, `icon`, `glyph`, and `color`; the `HasDisplayMedia` concern
  provides the computed `display` value. Inspect
  `app/Providers/AppServiceProvider.php` and
  `app/Models/Concerns/HasDisplayMedia.php` before changing this convention.
- Geographic data belongs to `GeoSeeder`; supported platform currencies and
  their settings belong to `CurrencySeeder`. A country's currency code is
  metadata and is not, by itself, the platform's supported-currency catalog.
- Follow the repository's Laravel/Pest conventions. Add focused regression
  tests for behavior changes, run the narrowest relevant tests, and run Pint
  after editing PHP.
- Do not add dependencies or documentation files unless requested. This file
  exists because the project owner requested it.

## Architecture overview

The application is a multi-service commerce platform. The primary marketplace
catalog is `categories` and `products`; purchases use `orders` and
`order_items`. Feature domains such as gift delivery, premium subscriptions,
gift cards, social media services, temporary numbers, top-ups, P2P, and website
projects keep domain-specific catalog or fulfillment data and connect to the
shared commerce/provider infrastructure where their implementation specifies.
Proxy offers likewise use a domain catalog and connect purchases to shared
orders, provider accounts, provider capabilities, and provider attempts.

Money uses explicit currency codes and high-precision decimal columns in
catalog/order data; wallet and ledger behavior is represented separately.
Review each feature's schema and services before changing pricing, settlement,
FX, holds, refunds, or provider-cost calculations.

Providers are centralized through `providers`, `provider_accounts`,
`provider_capabilities`, and provider-operation records. Feature-specific
provider catalog mappings and sync-run tables hold provider-side identifiers
and sync state. Never expose provider credentials or sensitive recipient data
in logs, API responses, or model serialization.

The platform includes standard Laravel facilities plus Fortify, Sanctum,
Filament, Livewire, Horizon, Pulse, Scout, Spatie activity log, permissions,
and media library. Check actual route/component usage before assuming a
package's surface is used in a particular feature.

## Current workspace map

This is a source-oriented map of the current application areas. It excludes
generated framework files and caches. The migration and model lists below are
the detailed indexes for those directories.

```text
app/
  Actions/Fortify/
    CreateNewUser.php
    ResetUserPassword.php
  Concerns/
    PasswordValidationRules.php
    ProfileValidationRules.php
  Console/Commands/
    FxHealthCheck.php
    FxPruneRateSnapshots.php
    FxSyncRates.php
    GeoSyncFiles.php
  Enums/
    Concerns/EnumHelpers.php
    AnnouncementAudience.php
    AnnouncementType.php
    ChatRole.php
    DepositStatus.php
    GiftCardBrandCategory.php
    GiftCardOfferStatus.php
    GiftCardOfferType.php
    GiftCardOrderStatus.php
    GiftCardType.php
    GiftDeliveryEventSource.php
    GiftDeliveryFeePer.php
    GiftDeliveryStatus.php
    GiftOptionType.php
    FreelanceMilestoneStatus.php
    FreelanceProjectStatus.php
    FreelanceRevisionStatus.php
    FreelancerProfileStatus.php
    HoldStatus.php
    KycDocumentStatus.php
    KycManualReviewStatus.php
    KycSubjectType.php
    KycVerificationStatus.php
    MessageSender.php
    NumberAbuseCategory.php
    NumberAbuseReportStatus.php
    NumberActivationStatus.php
    NumberChargeStatus.php
    NumberChargeType.php
    NumberEventSource.php
    NumberEventType.php
    NumberMessageSource.php
    NumberOfferReviewStatus.php
    NumberPurchaseOutcome.php
    NumberRefundState.php
    NumberRentalStatus.php
    NumberRestrictionType.php
    NumberSyncStatus.php
    NumberType.php
    OrderMessageSenderType.php
    OrderStatus.php
    P2pAdSide.php
    P2pAdStatus.php
    P2pAssetRisk.php
    P2pAssetType.php
    P2pChainStatus.php
    P2pMerchantStatus.php
    P2pOrderStatus.php
    P2pPriceType.php
    ProxyAbuseCategory.php
    ProxyAbuseReportStatus.php
    ProxyAbuseReporterType.php
    ProxyAuthMethod.php
    ProxyCatalogSyncTrigger.php
    ProxyChargeStatus.php
    ProxyChargeType.php
    ProxyCredentialStatus.php
    ProxyDeliveryState.php
    ProxyEventSource.php
    ProxyEventType.php
    ProxyOfferReviewStatus.php
    ProxyOrderStatus.php
    ProxyPricingModel.php
    ProxyProvisionOutcome.php
    ProxyProtocol.php
    ProxyRefundState.php
    ProxyRestrictionType.php
    ProxyRotationMode.php
    ProxySyncStatus.php
    ProxyType.php
    PaymentAttemptStatus.php
    PaymentGatewayMode.php
    PaymentGatewayType.php
    PaymentIntentStatus.php
    PaymentWebhookProcessingState.php
    PremiumDurationUnit.php
    PremiumFieldType.php
    PremiumFulfillmentMethod.php
    PremiumOrderStatus.php
    SellerFeatureKey.php
    ServiceType.php
    SettingType.php
    SocialMediaServiceType.php
    TicketCategory.php
    TicketPriority.php
    TicketStatus.php
    TopupDenominationType.php
    TopupOrderStatus.php
    TopupProductReviewStatus.php
    TopupProductType.php
    TopupSyncStatus.php
    WalletAccountType.php
    WebsiteProjectDeploymentEnvironment.php
    WebsiteProjectDeploymentStatus.php
    WebsiteProjectDomainStatus.php
    WebsiteProjectEventActorType.php
    WebsiteProjectFileKind.php
    WebsiteProjectFileVisibility.php
    WebsiteProjectKind.php
    WebsiteProjectMessageSenderType.php
    WebsiteProjectMilestoneStatus.php
    WebsiteProjectRevisionStatus.php
    WebsiteProjectStatus.php
    WebsiteQuotationStatus.php
    WebsiteServicePackageLicenseType.php
    WebsiteServicePackageStatus.php
    WithdrawalStatus.php
  Events/Topups/
    TopupStatusChanged.php
  Exceptions/
    InvalidNumberTransitionException.php
    NumberProviderException.php
  Http/Controllers/
    Controller.php
  Livewire/Actions/
    Logout.php
  Models/
    Concerns/ (12 model traits; see Model concerns)
    [178 model classes; see Model inventory]
  Providers/
    Filament/AdminPanelProvider.php
    AppServiceProvider.php
    FortifyServiceProvider.php
    HorizonServiceProvider.php
  Services/Fx/
    Adapters/AbstractFxAdapter.php
    Adapters/CurrencyLayerAdapter.php
    Adapters/ExchangeRateApiAdapter.php
    Adapters/ExchangeRateApiOpenAdapter.php
    Adapters/FixerAdapter.php
    Adapters/FrankfurterAdapter.php
    Adapters/OpenExchangeRatesAdapter.php
    Contracts/FxRateProvider.php
    FxProviderException.php
    FxProviderRegistry.php
    FxRateResult.php
    FxRateSyncService.php
  Services/Numbers/
    NumberMessageRecorder.php
    NumberRestrictionResolver.php
    NumberTransitionService.php
  Services/Providers/
    ProviderCredentials.php
    Numbers/Contracts/RentableNumberProvider.php
    Numbers/Contracts/TemporaryNumberProvider.php
    Numbers/Data/NumberProviderCapabilities.php
    Numbers/Data/NumberProviderMessage.php
    Numbers/Data/NumberPurchaseRequest.php
    Numbers/Data/NumberPurchaseResult.php
    Numbers/Data/NumberStatusResult.php
  Support/Premium/
    RecipientSchema.php
```

Other source areas include `bootstrap/` (application/bootstrap providers and
generated package/service cache), `config/` (application, auth, database,
Fortify, FX, geo, Horizon, Livewire dependencies, providers, numbers, queue,
storage, and package configuration), `database/factories/`,
`database/migrations/`, `database/seeders/`, `public/`, `resources/`,
`routes/`, `storage/`, and `tests/`. Current route files are `web.php`,
`settings.php`, `console.php`, and `api.php`. Frontend entry points are
`resources/css/app.css`, `resources/js/app.js`, and
`resources/js/passkeys.js`; views are under `resources/views/` with auth,
settings, layout, component, and Flux icon/navigation groups. Tests are under
`tests/Feature/` and `tests/Unit/`, including focused coverage for enums,
models, number services/providers, premium recipient schemas, and top-ups.

The current configuration files are `activitylog.php`, `app.php`, `auth.php`,
`cache.php`, `captcha.php`, `database.php`, `filesystems.php`, `fortify.php`,
`fx.php`, `geo.php`, `greenland.php`, `horizon.php`, `login.php`, `logging.php`,
`mail.php`, `media-library.php`, `numbers.php`, `permission.php`,
`providers.php`, `proxies.php`, `pulse.php`, `queue.php`, `registration.php`,
`sanctum.php`, `services.php`, `services_secrets.php`, and `session.php`.
Database seeders are `DatabaseSeeder`, `GeoSeeder`, `CurrencySeeder`,
`FxProviderSeeder`, and `NumberServiceSeeder`. The user factory is
`database/factories/UserFactory.php`.

The tests tree includes:

- Feature auth: `AuthenticationTest`, `EmailVerificationTest`,
  `PasswordConfirmationTest`, `PasswordResetTest`, `RegistrationTest`,
  `LoginHardeningTest`, `RegistrationHardeningTest`, `TwoFactorChallengeTest`.
- Feature settings/dashboard: `ProfileUpdateTest`, `SecurityTest`,
  `DashboardTest`, and the framework example test.
- Feature public and marketplace coverage includes app shell, public layout,
  business pages, P2P, pricing, help, legal, safety, status, service/category
  pages, seeders, stories, and shared Blade components.
- Unit enum tests: gift card order, number activation/offer review/refund/
  rental, P2P order, premium order, seller feature, top-up order/product
  review, and website project/quotation status.
- Unit model tests: gift card offer, number abuse report/activation/message/
  offer/rental/usage charge, P2P ad, top-up order/product, and website
  quotation.
- Unit service/support tests: number restriction/transition services, number
  provider data objects, premium recipient schema, and number service seeding.
- Shared test bootstrap: `tests/Pest.php` and `tests/TestCase.php`.

### Application class responsibilities

- `app/Actions/Fortify/` contains the create-user and reset-password actions;
  `app/Concerns/` contains reusable password/profile validation rules.
- `app/Console/Commands/` contains FX health, FX pruning, FX synchronization,
  and geo source-file synchronization commands.
- `app/Services/Fx/` defines an FX rate-provider contract, provider registry,
  normalized rate result/exception, sync service, and adapters for
  CurrencyLayer, ExchangeRate-API, ExchangeRate-API Open, Fixer, Frankfurter,
  and Open Exchange Rates.
- `app/Services/Numbers/` records number messages, resolves restrictions, and
  applies number activation/rental transitions.
- `app/Services/Captcha/` provides captcha adapters and a provider registry.
- `app/Services/Login/` and `app/Services/Registration/` provide login
  hardening, attempt logging, throttling/challenges, and registration guards.
- `app/Services/Settings/SettingsService.php` owns application settings access.
- `app/Services/Providers/Numbers/` defines temporary-number and rental
  provider contracts plus typed capability, request, purchase-result,
  message, and status data objects. `ProviderCredentials` is shared provider
  credential access.
- `app/Support/Premium/RecipientSchema.php` handles recipient schema support
  for premium-service fulfillment.
- `app/Events/Topups/TopupStatusChanged.php` represents top-up status changes.
  `app/Exceptions/` contains number-transition and provider exceptions.
- `app/Providers/` registers application, Fortify, Horizon, and Filament
  admin-panel services. `AppServiceProvider` defines the shared
  `displayMedia()` schema macro.
- `app/Http/Controllers/Controller.php` is the HTTP controller base;
  `app/Livewire/Actions/Logout.php` is the Livewire logout action.

## Model inventory

The following inventory covers PHP model classes under `app/Models/` and its
`Concerns/` directory. Standard Eloquent table names are inferred from model
names unless the class sets a custom table. Read the class itself for exact
casts, relations, scopes, traits, guarded/fillable attributes, encryption,
events, and state-transition rules. This list is a feature map, not a complete
model API reference. The current tree contains 178 model files directly under
`app/Models/` and 12 shared concerns under `app/Models/Concerns/`.

### Identity, administration, content, and geography

- `User` - customer/seller identity, authentication, seller entitlements,
  verification and marketplace relationships.
- `Admin` - administrative identity.
- `Country`, `State`, `City` - geographic hierarchy and country capabilities.
- `Setting`, `SettingAudit` - application settings and their audit history.
- `Page`, `PageSection`, `PageSectionItem` - editable site content structure.
- `Announcement` - user-facing announcements and targeting.
- `Faq`, `Policy` - help content and policy records.
- `NotificationPreference` - per-user notification choices.

### Provider and service catalog

- `Provider`, `ProviderAccount`, `ProviderCapability`,
  `ProviderDefaultChange`, `ProviderHealthCheck` - shared provider registry,
  account/configuration, capability, default-selection audit, and health state.
- `ProviderServiceMapping`, `ProviderPriceSnapshot`,
  `ProviderOrderAttempt`, `ProviderWebhookEvent` - provider routes, prices,
  fulfillment attempts, and incoming provider webhook processing.
- `Category`, `CategoryAttribute`, `Product`, `ProductAttributeValue`,
  `ProductMedia`, `ProductStockItem`, `ProductVariant` - marketplace catalog,
  dynamic attributes, product media, inventory, and variants.
- `SocialMediaPlatform`, `SocialMediaService` - social platform/service
  catalog. `SocialMediaService` belongs to a platform and may map to a
  marketplace `Product`.
- Freelance services reuse `Category` / `CategoryAttribute` and `Product` /
  `ProductVariant` as the service catalog and package tiers. `FreelancerProfile`
  represents the seller-facing public profile; `FreelanceServiceExtra`
  represents optional listing add-ons. `FreelanceProject`,
  `FreelanceProjectMilestone`, and `FreelanceProjectRevision` track
  order-item fulfillment.

### Shared orders, payments, wallet, and seller commerce

- `Order`, `OrderItem`, `OrderDelivery`, `OrderStateTransition`, `OrderHold`,
  `OrderDispute`, `OrderReview`, `OrderMessage`, `OrderMessageRead` -
  checkout, item snapshots, delivery, state history, hold/dispute, review,
  messaging, and read tracking.
- `DisputeDecision`, `DisputeEvidence`, `DisputeMessage` - dispute decisions,
  evidence, and conversation.
- `PaymentGateway`, `PaymentIntent`, `PaymentAttempt`,
  `PaymentWebhookEvent`, `Refund`, `PayoutAccount`, `PayoutAccountAudit`,
  `PlatformFee` - payment collection, gateway attempts, callbacks, refunds,
  payout destinations, and fee configuration/audit.
- `Currency`, `CurrencySetting`, `FxProvider`, `FxProviderCredential`,
  `FxRateSnapshot`, `FxQuote` - supported currencies, FX provider setup,
  snapshots, and quoted conversions.
- `WalletAccount`, `WalletTransaction`, `WalletLedgerEntry`, `Deposit`,
  `Withdrawal`, `LedgerReconciliation`, `SellerBalance`, `IdempotencyKey`,
  `OutboxEvent` - wallet balances/ledger, incoming/outgoing funds,
  reconciliation, and reliable/idempotent processing.
- `SellerProfile`, `SellerPlan`, `SellerPlanFeature`, `SellerPlanPrice`,
  `SellerPlanSubscription`, `SellerEntitlement`,
  `SellerSubscriptionInvoice`, `SellerSubscriptionEvent`, `SellerUsageRecord` - seller account,
  subscription plans/prices, entitlements, invoices, and metered usage.
- `ReferralCode`, `ReferralAttribution`, `ReferralQualification`,
  `ReferralReward` - referral attribution and reward lifecycle.

### Feature catalogs and fulfillment

- Freelance marketplace: `FreelancerProfile`, `FreelanceServiceExtra`,
  `FreelanceProject`, `FreelanceProjectMilestone`,
  `FreelanceProjectRevision`, `FreelanceProjectProposal`,
  `FreelanceProjectDeliverable`. Listings and package tiers use `Product` and
  `ProductVariant`, not duplicate freelance catalog tables.
- Gift delivery: `Gift`, `GiftCategory`, `GiftImage`, `GiftOptionGroup`,
  `GiftOptionValue`, `GiftDelivery`, `GiftDeliveryEvent`.
- Gift cards: `GiftCardBrand`, `GiftCardOffer`, `GiftCardOrder`.
- Premium services: `PremiumCategory`, `PremiumService`, `PremiumPlan`,
  `PremiumOrder`, `PremiumOrderEvent`.
- Temporary numbers: `NumberService`, `NumberProviderService`,
  `NumberProviderCountry`, `NumberOffer`, `NumberOfferPriceSnapshot`,
  `NumberRestriction`, `NumberActivation`, `NumberRental`, `NumberMessage`,
  `NumberActivationEvent`, `NumberUsageCharge`, `NumberAbuseReport`,
  `NumberCatalogSyncRun`.
- Mobile top-ups: `TopupProviderAccount`, `TopupOperator`,
  `TopupProviderOperator`, `TopupProduct`, `TopupOrder`,
  `TopupCatalogSyncRun`.
- Proxy services: `ProxyProduct`, `ProxyProductPriceSnapshot`, `ProxyOrder`,
  `ProxyCredential`, `ProxyOrderEvent`, `ProxyUsageSnapshot`,
  `ProxyUsageCharge`, `ProxyRestriction`, `ProxyAbuseReport`,
  `ProxyCatalogSyncRun`.
- P2P exchange: `P2pAsset`, `P2pNetwork`, `P2pAssetNetwork`, `P2pMerchant`,
  `P2pAd`, `P2pOrder`.
- Website services: `WebsiteServicePackage`, `AdminServiceTemplate`,
  `WebsiteProject`, `WebsiteQuotation`, `WebsiteProjectRequirement`,
  `WebsiteProjectMilestone`, `WebsiteProjectDeliverable`,
  `WebsiteProjectRevision`, `WebsiteProjectMessage`, `WebsiteProjectFile`,
  `WebsiteProjectDomain`, `WebsiteProjectDeployment`, `WebsiteProjectEvent`.

### Support and verification

- `SupportTicket`, `SupportTicketMessage`, `SupportChatSession`,
  `SupportChatMessage`, `SupportTicketAssignment` - ticket and chat support
  plus assignment history.
- `KycLevel`, `KycVerification`, `KycDocument`, `KycManualReview` - identity
  verification requirements, submissions, documents, and manual review.

### Model concerns

- `Activatable` - shared activation behavior.
- `BelongsToActivationOrRental` - shared relation behavior for number
  activation/rental records.
- `HasCanonicalEmail` - canonical-email normalization behavior.
- `HasDisplayMedia` - computed icon/image/glyph presentation.
- `HasEncryptedPhoneNumber` - encrypted phone-number handling.
- `HasJsonColumns` - shared JSON-column behavior.
- `HasReference` - generated reference behavior.
- `ImmutableRecord` - immutable-record behavior.
- `OwnedByUser` - user ownership relation/behavior.
- `PlatformUser` - platform user behavior.
- `Sortable` - sort-order behavior.
- `TracksAuthor` - author attribution behavior.

## Database table inventory

The table names below are sourced from the current migration set (141 migration
files). For exact column definitions, nullable/default rules, types, indexes,
foreign keys, and deletion behavior, open the migration named by the table's
feature and inspect later table-alter migrations too. The migrations contain
some tables created together in a single file; a migration filename is not
necessarily a one-table-to-one-file mapping.

### Framework and package tables

`users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`,
`job_batches`, `failed_jobs`, `passkeys`, `personal_access_tokens`,
`activity_log`, `media`, `permissions`, `roles`, `model_has_permissions`,
`model_has_roles`, `role_has_permissions`, `notifications`, `pulse_values`,
`pulse_entries`, `pulse_aggregates`.

### Administration, content, and notifications

`admins`, `settings`, `setting_audits`, `pages`, `page_sections`,
`page_section_items`, `notification_preferences`, `announcements`, `faqs`,
`policies`, `support_tickets`, `support_ticket_messages`,
`support_chat_sessions`, `support_chat_messages`, `kyc_levels`,
`kyc_verifications`, `kyc_documents`, `kyc_manual_reviews`.

### Providers and marketplace catalog

`providers`, `provider_accounts`, `provider_capabilities`,
`provider_health_checks`, `provider_default_changes`,
`provider_service_mappings`, `provider_order_attempts`,
`provider_price_snapshots`, `provider_webhook_events`, `categories`,
`category_attributes`, `products`, `product_variants`, `product_media`,
`product_attribute_values`, `product_stock_items`.

### Orders, payments, currencies, and wallet

`orders`, `order_items`, `order_deliveries`, `order_state_transitions`,
`order_holds`, `order_disputes`, `dispute_messages`, `dispute_evidence`,
`dispute_decisions`, `order_reviews`, `order_messages`, `order_message_reads`,
`payment_gateways`, `payment_intents`, `payment_attempts`,
`payment_webhook_events`, `refunds`, `payout_accounts`,
`payout_account_audits`, `platform_fees`, `currencies`, `currency_settings`,
`fx_providers`, `fx_provider_credentials`, `fx_rate_snapshots`, `fx_quotes`,
`wallet_accounts`, `wallet_transactions`, `wallet_ledger_entries`, `deposits`,
`withdrawals`, `ledger_reconciliations`, `idempotency_keys`, `outbox_events`.

### Seller subscriptions and referrals

`seller_profiles`, `seller_plans`, `seller_plan_features`,
`seller_plan_prices`, `seller_plan_subscriptions`,
`seller_subscription_invoices`, `seller_usage_records`, `seller_entitlements`,
`seller_subscription_events`, `seller_balances`, `referral_codes`, `referral_attributions`,
`referral_qualifications`, `referral_rewards`.

### Social services, gifts, and premium services

`social_media_platforms`, `social_media_services`, `gift_categories`, `gifts`,
`gift_images`, `gift_option_groups`, `gift_option_values`, `gift_deliveries`,
`gift_delivery_events`, `gift_card_brands`, `gift_card_offers`,
`gift_card_orders`, `premium_categories`, `premium_services`, `premium_plans`,
`premium_orders`, `premium_order_events`.

### Proxy services

`proxy_products`, `proxy_product_price_snapshots`, `proxy_orders`,
`proxy_credentials`, `proxy_order_events`, `proxy_usage_snapshots`,
`proxy_usage_charges`, `proxy_restrictions`, `proxy_abuse_reports`,
`proxy_catalog_sync_runs`. Proxy orders connect to shared `orders`,
`order_items`, `providers`, `provider_accounts`, `provider_capabilities`,
`provider_order_attempts`, `refunds`, and `fx_quotes`; credentials are encrypted
and reveal activity is recorded in `proxy_order_events`.

### Freelance marketplace

`freelancer_profiles`, `freelance_service_extras`, `freelance_projects`,
`freelance_project_milestones`, `freelance_project_revisions`,
`freelance_project_proposals`, `freelance_project_deliverables`. Freelance
categories are rows in `categories` with `service_type = freelance`; service
listings are `products` in those categories; package tiers are
`product_variants`. Purchases, payment/order state, holds, delivery versions,
chat, disputes, and reviews reuse `orders`, `order_items`, `order_holds`,
`order_deliveries`, `order_messages`, `order_disputes`, and `order_reviews`.
Selected extras are snapshotted in the existing `order_items.options` JSON.

### Temporary-number services

`number_services`, `number_provider_services`, `number_provider_countries`,
`number_offers`, `number_offer_price_snapshots`, `number_restrictions`,
`number_activations`, `number_rentals`, `number_messages`,
`number_activation_events`, `number_usage_charges`, `number_abuse_reports`,
`number_catalog_sync_runs`.

### Mobile top-ups

`topup_provider_accounts`, `topup_operators`, `topup_provider_operators`,
`topup_products`, `topup_catalog_sync_runs`, `topup_orders`.

### P2P exchange and website services

`p2p_assets`, `p2p_networks`, `p2p_asset_networks`, `p2p_merchants`, `p2p_ads`,
`p2p_orders`, `website_service_packages`, `admin_service_templates`,
`website_projects`, `website_quotations`, `website_project_requirements`,
`website_project_milestones`, `website_project_deliverables`,
`website_project_revisions`, `website_project_messages`,
`website_project_files`, `website_project_domains`,
`website_project_deployments`, `website_project_events`.

### Marketplace, navigation, payouts, and account security

`stories`, `story_views`, `seller_follows`, `marketplace_conversations`,
`marketplace_messages`, `marketplace_conversation_reads`, `user_blocks`,
`message_attachments`, `navigation_menus`, `navigation_items`,
`payout_attempts`, `domain_orders`, `order_tax_lines`, `support_ticket_assignments`,
`user_devices`, `user_security_events`, `user_consents`,
`registration_attempts`, `registration_blocks`, and `login_attempts`.
The marketplace chat tables add a nullable `conversation_id` relation to
`order_messages`. The `users` table is additionally extended with canonical
email and registration security fields. These security records use keyed hashes
for IP/subnet/email values where applicable and retain source/version proof for
consent.

### Geographic tables

`countries`, `states`, `cities`.

### Columns and shared schema conventions

- Most application records use an auto-incrementing `id`; inspect the
  migration for UUID or natural/composite-key exceptions.
- Many mutable tables have `created_at` and `updated_at` via `timestamps()`.
  Some snapshots/events have a deliberately smaller timestamp set; do not
  assume both timestamp columns exist on every table.
- Tables using `displayMedia()` have these fields:
  `media_type`, `image`, `image_alt`, `icon`, `glyph`, `color`.
- Tables using `softDeletes()` also have `deleted_at`.
- Foreign keys and unique/index definitions are part of the schema contract;
  they are not represented by a simple column-name list.
- The table list above is an inventory of table names, not a flattened,
  column-for-column DDL dump. Use the migrations below as the authoritative
  source for every column not detailed in this guide.
- Provider tables intentionally distinguish the platform's provider record,
  provider account/credentials, provider capability, provider-side service or
  operator mapping, and provider attempt/sync records.
- Social media catalog tables are `social_media_platforms` and
  `social_media_services`. The exact columns are listed in the data dictionary
  below.
- Top-up schema is in `2026_11_28_003125_add_supports_topups_to_countries_table.php`,
  `2026_11_28_003128_create_topup_catalog_tables.php`, and
  `2026_11_28_003131_create_topup_orders_table.php`. It reuses country,
  provider/account, currency, generic order/item, and provider-attempt
  infrastructure. Read the migrations for precise fields and constraints.
- Number service schema is in
  `2026_11_27_215158_create_number_service_catalog_and_operations_tables.php`,
  `2026_11_27_223332_create_number_activations_table.php`,
  `2026_11_27_223334_create_number_rentals_table.php`,
  `2026_11_27_223336_create_number_messages_table.php`,
  `2026_11_27_223338_create_number_activation_events_table.php`,
  `2026_11_27_223341_create_number_usage_charges_table.php`,
  `2026_11_27_223345_create_number_abuse_reports_table.php`, and
  `2026_11_27_234527_create_number_catalog_sync_runs_table.php`.
- Geography schema is in `2026_11_27_212207_create_countries_table.php`;
  top-up later extends countries with `supports_topups`.
- Shared order/catalog schema is in the migrations beginning with
  `2026_11_27_004436_create_categories_table.php`,
  `2026_11_27_004439_create_products_table.php`, and
  `2026_11_27_004442_create_orders_table.php`, plus subsequent order-related
  migrations.
- Freelance-specific schema is in the five `2026_11_28_025807` through
  `2026_11_28_025815` `create_freelancer_profiles_table.php` and
  `create_freelance_*_table.php` migrations. It deliberately
  does not add a separate freelance category, service listing, package, order,
  delivery, message, dispute, file, or review table.
- The generic `orders` and `order_items` remain authoritative for payment,
  order state, and buyer/seller identity. `freelance_projects` stores the
  service-specific brief, deadline, and revision allowance/counters;
  `freelance_project_milestones` and `freelance_project_revisions` extend the
  work history. Disputes use `order_disputes`, not a freelance duplicate.

### Column-level data dictionary for core service tables

The following are exact column names from the listed migrations, including
shared `displayMedia()` expansion and timestamp helpers where used. They do
not repeat each index, foreign key, column type, default, or delete rule;
inspect the migration for those details.

| Table | Columns |
|---|---|
| `social_media_platforms` | `id`, `code`, `name`, `slug`, `media_type`, `image`, `image_alt`, `icon`, `glyph`, `color`, `website_url`, `is_active`, `sort_order`, `created_at`, `updated_at` |
| `social_media_services` | `id`, `product_id`, `platform_id`, `service_type`, `allowed_target_types`, `refill_supported`, `cancel_supported`, `guarantee_days`, `quality_notes`, `meta`, `created_at`, `updated_at` |
| `products` | `id`, `uuid`, `seller_id`, `category_id`, `slug`, `title`, `summary`, `description`, `media_type`, `image`, `image_alt`, `icon`, `glyph`, `color`, `platform`, `fulfillment_mode`, `delivery_estimate`, `min_quantity`, `max_quantity`, `price`, `compare_at_price`, `currency_code`, `stock_quantity`, `status`, `is_featured`, `badge`, `terms`, `attributes`, `rating_avg`, `reviews_count`, `sales_count`, `views_count`, `published_at`, `reviewed_by`, `reviewed_at`, `rejection_reason`, `created_at`, `updated_at`, `deleted_at` |
| `orders` | `id`, `uuid`, `order_number`, `buyer_id`, `seller_id`, `status`, `payment_state`, `fulfillment_state`, `protection_mode`, `currency_code`, `subtotal`, `discount_amount`, `fee_total`, `tax_total`, `total`, `seller_gross`, `seller_fee`, `seller_net`, `fx_quote_id`, `coupon_code`, `paid_at`, `seller_accepted_at`, `seller_deadline_at`, `delivered_at`, `buyer_confirmed_at`, `completed_at`, `canceled_at`, `refunded_at`, `cancel_reason`, `row_version`, `idempotency_key`, `ip_address`, `metadata`, `created_at`, `updated_at` |
| `order_items` | `id`, `order_id`, `product_id`, `gift_id`, `product_variant_id`, `provider_service_mapping_id`, `title_snapshot`, `image_snapshot`, `icon_snapshot`, `glyph_snapshot`, `quantity`, `unit_price`, `line_total`, `currency_code`, `fulfillment_mode`, `target`, `options`, `status`, `supplier_cost`, `supplier_currency`, `created_at`, `updated_at` |
| `order_deliveries` | `id`, `order_id`, `order_item_id`, `seller_id`, `content_ciphertext`, `delivery_note`, `evidence`, `metadata`, `visibility`, `delivered_at`, `first_revealed_at`, `verified_at`, `retention_until`, `created_at`, `updated_at` |
| `countries` | `id`, `source_id`, `iso2`, `iso3`, `numeric_code`, `name`, `native_name`, `official_name`, `nationality`, `capital`, `phone_code`, `currency_code`, `currency_name`, `currency_symbol`, `tld`, `region`, `subregion`, `languages`, `timezones`, `translations`, `borders`, `latitude`, `longitude`, `independent`, `un_member`, `population`, `area_km2`, `media_type`, `image`, `image_alt`, `icon`, `glyph`, `color`, `is_active`, `allow_registration`, `allow_selling`, `allow_checkout`, `allow_deposits`, `allow_withdrawals`, `risk_level`, `launch_status`, `sort_order`, `supports_topups`, `created_at`, `updated_at` |
| `states` | `id`, `source_id`, `country_id`, `country_code`, `name`, `state_code`, `type`, `latitude`, `longitude`, `is_active`, `created_at`, `updated_at` |
| `cities` | `id`, `source_id`, `country_id`, `state_id`, `country_code`, `name`, `latitude`, `longitude`, `is_active`, `created_at`, `updated_at` |
| `gift_deliveries` | `id`, `order_item_id`, `provider_id`, `provider_service_mapping_id`, `provider_product_code`, `provider_delivery_reference`, `tracking_number`, `tracking_url`, `country_code`, `address_ciphertext`, `address_confirmed_at`, `address_retention_until`, `address_redacted_at`, `status`, `provider_status`, `shipping_method`, `failure_code`, `internal_note`, `currency_code`, `delivery_fee_amount`, `estimated_delivery_at`, `shipped_at`, `out_for_delivery_at`, `delivered_at`, `delivery_failed_at`, `returned_at`, `canceled_at`, `created_at`, `updated_at` |
| `topup_provider_accounts` | `id`, `provider_account_id`, `balance_currency_code`, `balance`, `balance_checked_at`, `markup_percent`, `priority`, `is_active`, `consecutive_failures`, `last_failed_at`, `safe_error_code`, `last_synced_at`, `settings`, `created_at`, `updated_at` |
| `topup_operators` | `id`, `country_id`, `slug`, `name`, `media_type`, `image`, `image_alt`, `icon`, `glyph`, `color`, `is_active`, `sort_order`, `created_at`, `updated_at` |
| `topup_provider_operators` | `id`, `provider_id`, `topup_operator_id`, `provider_country_code`, `provider_code`, `provider_name`, `supports_airtime`, `supports_data`, `is_active`, `last_synced_at`, `provider_data_hash`, `meta`, `created_at`, `updated_at` |
| `topup_products` | `id`, `topup_provider_operator_id`, `topup_operator_id`, `type`, `provider_product_code`, `name`, `description`, `validity`, `denomination_type`, `receive_currency_code`, `receive_min`, `receive_max`, `provider_cost_fixed`, `provider_cost_rate`, `provider_cost_currency_code`, `markup_percent`, `review_status`, `is_active`, `is_visible`, `last_synced_at`, `provider_data_hash`, `meta`, `created_at`, `updated_at` |
| `topup_orders` | `id`, `reference`, `order_id`, `order_item_id`, `user_id`, `topup_product_id`, `provider_id`, `provider_account_id`, `topup_operator_id`, `country_id`, `provider_order_attempt_id`, `fx_quote_id`, `idempotency_key`, `recipient`, `recipient_masked`, `recipient_hash`, `type`, `quoted_price`, `quote_currency`, `receive_amount`, `receive_currency`, `provider_cost`, `provider_cost_currency`, `markup_percent`, `fx_rate`, `status`, `provider_order_reference`, `provider_raw_status`, `failure_code`, `failure_reason`, `submitted_at`, `completed_at`, `next_check_at`, `ip_address`, `meta`, `created_at`, `updated_at` |
| `number_activations` | `id`, `reference`, `order_id`, `order_item_id`, `user_id`, `number_offer_id`, `provider_id`, `provider_order_attempt_id`, `country_id`, `number_service_id`, `provider_activation_ref`, `idempotency_key`, `phone_number`, `phone_number_masked`, `phone_number_hash`, `status`, `provider_raw_status`, `refund_state`, `refund_id`, `failure_code`, `quoted_price`, `quote_currency`, `provider_cost`, `provider_cost_currency`, `fx_quote_id`, `can_get_another_sms`, `sms_received_count`, `poll_attempts`, `last_polled_at`, `next_poll_at`, `risk_flag`, `requested_at`, `allocated_at`, `expires_at`, `cancel_allowed_at`, `first_message_at`, `last_message_at`, `completed_at`, `cancelled_at`, `created_at`, `updated_at` |
| `number_rentals` | `id`, `reference`, `order_id`, `order_item_id`, `user_id`, `number_offer_id`, `provider_id`, `provider_order_attempt_id`, `country_id`, `number_service_id`, `provider_rental_ref`, `idempotency_key`, `phone_number`, `phone_number_masked`, `phone_number_hash`, `status`, `provider_raw_status`, `refund_state`, `refund_id`, `failure_code`, `quoted_price`, `quote_currency`, `provider_cost`, `provider_cost_currency`, `fx_quote_id`, `rental_hours`, `auto_renew`, `renewal_count`, `sms_received_count`, `poll_attempts`, `last_polled_at`, `next_poll_at`, `risk_flag`, `requested_at`, `allocated_at`, `starts_at`, `expires_at`, `first_message_at`, `last_message_at`, `created_at`, `updated_at` |
| `freelancer_profiles` | `id`, `user_id`, `display_name`, `headline`, `bio`, `country_code`, `media_type`, `image`, `image_alt`, `icon`, `glyph`, `color`, `skills`, `languages`, `portfolio_links`, `status`, `is_accepting_orders`, `reviewed_by`, `review_note`, `submitted_at`, `reviewed_at`, `created_at`, `updated_at` |
| `freelance_service_extras` | `id`, `product_id`, `name`, `slug`, `description`, `price`, `extra_delivery_days`, `is_active`, `sort_order`, `created_at`, `updated_at` |
| `freelance_projects` | `id`, `order_item_id`, `freelancer_profile_id`, `status`, `requirements`, `requirements_submitted_at`, `delivery_due_at`, `included_revisions`, `revisions_used`, `started_at`, `delivered_at`, `completed_at`, `cancelled_at`, `created_at`, `updated_at` |
| `freelance_project_milestones` | `id`, `freelance_project_id`, `title`, `description`, `sort_order`, `status`, `due_at`, `submitted_at`, `accepted_at`, `created_at`, `updated_at` |
| `freelance_project_revisions` | `id`, `freelance_project_id`, `revision_number`, `requested_by`, `request`, `status`, `response`, `requested_at`, `responded_at`, `delivered_at`, `created_at`, `updated_at` |

These detailed entries cover the central marketplace and selected service
tables. They are intentionally not a substitute for reading every migration:
the other tables in the inventory also have columns not enumerated here.

## Enum inventory

Enums live under `app/Enums/`. Use the enum already associated with a model or
workflow rather than adding a second status/type vocabulary.

- Announcements and chat: `AnnouncementAudience`, `AnnouncementType`,
  `ChatRole`, `MarketplaceConversationStatus`, `MessageAttachmentScanStatus`,
  `MessageSender`.
- Payments and wallet: `DepositStatus`, `PaymentAttemptStatus`,
  `PaymentGatewayMode`, `PaymentGatewayType`, `PaymentIntentStatus`,
  `PaymentWebhookProcessingState`, `PayoutAttemptStatus`,
  `WalletAccountType`, `WalletTransactionStatus`, `WithdrawalRiskState`,
  `WithdrawalStatus`, `TaxCalculationSource`.
- Gifts: `GiftCardBrandCategory`, `GiftCardOfferStatus`, `GiftCardOfferType`,
  `GiftCardOrderStatus`, `GiftCardType`, `GiftDeliveryEventSource`,
  `GiftDeliveryFeePer`, `GiftDeliveryStatus`, `GiftOptionType`.
- Identity verification: `KycDocumentStatus`, `KycManualReviewStatus`,
  `KycSubjectType`, `KycVerificationStatus`.
- Number services: `NumberAbuseCategory`, `NumberAbuseReportStatus`,
  `NumberActivationStatus`, `NumberChargeStatus`, `NumberChargeType`,
  `NumberEventSource`, `NumberEventType`, `NumberMessageSource`,
  `NumberOfferReviewStatus`, `NumberPurchaseOutcome`, `NumberRefundState`,
  `NumberRentalStatus`, `NumberRestrictionType`, `NumberSyncStatus`,
  `NumberType`.
- Orders and P2P: `HoldStatus`, `MessageSender`, `OrderMessageSenderType`,
  `OrderStatus`, `P2pAdSide`, `P2pAdStatus`, `P2pAssetRisk`, `P2pAssetType`,
  `P2pChainStatus`, `P2pMerchantStatus`, `P2pOrderStatus`, `P2pPriceType`.
- Proxy services: `ProxyAbuseCategory`, `ProxyAbuseReportStatus`,
  `ProxyAbuseReporterType`, `ProxyAuthMethod`, `ProxyCatalogSyncTrigger`,
  `ProxyChargeStatus`, `ProxyChargeType`, `ProxyCredentialStatus`,
  `ProxyDeliveryState`, `ProxyEventSource`, `ProxyEventType`,
  `ProxyOfferReviewStatus`, `ProxyOrderStatus`, `ProxyPricingModel`,
  `ProxyProvisionOutcome`, `ProxyProtocol`, `ProxyRefundState`,
  `ProxyRestrictionType`, `ProxyRotationMode`, `ProxySyncStatus`, `ProxyType`.
- Premium services and seller plans: `PremiumDurationUnit`,
  `PremiumFieldType`, `PremiumFulfillmentMethod`, `PremiumOrderStatus`,
  `SellerFeatureKey`, `SellerPlanSubscriptionStatus`,
  `SellerSubscriptionEventType`.
- Freelance marketplace: `FreelancerProfileStatus`, `FreelanceProjectStatus`,
  `FreelanceMilestoneStatus`, `FreelanceRevisionStatus`,
  `FreelanceProposalStatus`, `FreelanceDeliverableStatus`. The broader
  `ServiceType::Freelance` enum case already identifies freelance categories.
- General services and support: `ServiceType`, `SettingType`,
  `SocialMediaServiceType`, `TicketCategory`, `TicketPriority`, `TicketStatus`,
  `SupportTicketAssignmentAction`, `NavigationItemType`,
  `NavigationMenuPlacement`, `NavigationVisibility`, `AdminRole`,
  `DomainOrderStatus`, `StoryStatus`.
- Account security and consent: `UserDeviceStatus`, `UserSecurityEventType`.
- Top-ups: `TopupDenominationType`, `TopupOrderStatus`,
  `TopupProductReviewStatus`, `TopupProductType`, `TopupSyncStatus`.
- Website services: `WebsiteProjectDeploymentEnvironment`,
  `WebsiteProjectDeploymentStatus`, `WebsiteProjectDomainStatus`,
  `WebsiteProjectEventActorType`, `WebsiteProjectFileKind`,
  `WebsiteProjectFileVisibility`, `WebsiteProjectKind`,
  `WebsiteProjectMessageSenderType`, `WebsiteProjectMilestoneStatus`,
  `WebsiteProjectRevisionStatus`, `WebsiteProjectStatus`,
  `WebsiteQuotationStatus`, `WebsiteServicePackageLicenseType`,
  `WebsiteServicePackageStatus`.

## Useful source locations

- Models and model concerns: `app/Models/`
- Enums: `app/Enums/`
- Migrations: `database/migrations/`
- Seeders: `database/seeders/`
- Provider/media conventions: `app/Providers/AppServiceProvider.php`
- Media model concern: `app/Models/Concerns/HasDisplayMedia.php`
- Main database seeding order: `database/seeders/DatabaseSeeder.php`
- Geo import command and seeder: `app/Console/Commands/GeoSyncFiles.php`,
  `database/seeders/GeoSeeder.php`
- Currency catalog seeder: `database/seeders/CurrencySeeder.php`

## Feature-specific model and enum pointers

- Social media: `SocialMediaPlatform`, `SocialMediaService`,
  `SocialMediaServiceType`.
- Freelance: `FreelancerProfile`, `FreelanceServiceExtra`,
  `FreelanceProject`, `FreelanceProjectMilestone`,
  `FreelanceProjectRevision`, and the four `Freelance*Status` /
  `FreelancerProfileStatus` enums. Reuse shared catalog, order, delivery,
  message, dispute, and review infrastructure as outlined above.
- Gift delivery: `Gift`, `GiftCategory`, `GiftDelivery`,
  `GiftDeliveryEvent`, `GiftImage`, `GiftOptionGroup`, `GiftOptionValue`, and
  the `GiftDelivery*` / `GiftOptionType` enums.
- Numbers: `NumberService`, `NumberOffer`, `NumberActivation`,
  `NumberRental`, `NumberMessage`, `NumberUsageCharge`,
  `NumberActivationEvent`, `NumberAbuseReport`, `NumberRestriction`,
  provider mapping/sync models, and the `Number*` enums.
- Top-ups: `TopupProviderAccount`, `TopupOperator`,
  `TopupProviderOperator`, `TopupProduct`, `TopupOrder`,
  `TopupCatalogSyncRun`, and the `Topup*` enums.
- Proxies: `ProxyProduct`, `ProxyProductPriceSnapshot`, `ProxyOrder`,
  `ProxyCredential`, `ProxyOrderEvent`, `ProxyUsageSnapshot`,
  `ProxyUsageCharge`, `ProxyRestriction`, `ProxyAbuseReport`,
  `ProxyCatalogSyncRun`, and the `Proxy*` enums. Sales require an approved
  provider, valid production account, enabled proxy capability, usable API
  configuration, and written resale evidence.
- Marketplace and account features: `Story`, `StoryView`, `SellerFollow`,
  `MarketplaceConversation`, `MarketplaceMessage`,
  `MarketplaceConversationRead`, `UserBlock`, `MessageAttachment`,
  `NavigationMenu`, `NavigationItem`, `PayoutAttempt`, `DomainOrder`,
  `OrderTaxLine`, `SupportTicketAssignment`, `UserDevice`,
  `UserSecurityEvent`, `UserConsent`, `RegistrationAttempt`,
  `RegistrationBlock`, `LoginAttempt`, and their associated enums.
- Shared purchase lifecycle: `Order`, `OrderItem`, `OrderStateTransition`,
  `OrderHold`, `ProviderOrderAttempt`, and `OrderStatus`.
