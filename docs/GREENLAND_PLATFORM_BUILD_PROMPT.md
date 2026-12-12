# Greenland Platform — Full-Fidelity Build Prompt

> **Use this document as an instruction to an implementation agent.** Its goal
> is to reproduce and extend the Greenland platform faithfully, not to create a
> generic marketplace that merely resembles it. Read the current repository
> and the project blueprint before making changes. This prompt is a navigation
> map and specification; the checked-in implementation remains the authority
> for exact behavior.

## Mission

Build the Greenland web platform with the same public experience, authenticated
personal workspace, seller/business workspace, operational workflows, database
model, visual system, responsive behavior, content, and motion as this project.
Preserve working behavior and existing data contracts. Do not silently omit
pages, routes, service lines, authorization checks, state transitions, or
empty/error/loading states.

For any requested change:

1. Establish what exists before changing it. Search references, read the
   component/controller/service/model/enum/migration/configuration and tests
   involved, and inspect callers and routes.
2. Read `docs/Greenland_Platform_Blueprint_Final.docx` for intent. Compare it
   with the live UI and current source. When they disagree, preserve the
   explicitly requested behavior and report the discrepancy; do not silently
   invent a compromise.
3. Use `docs/AI_CONTEXT.md` as a useful schema and architecture index, not as
   infallible truth. It is a point-in-time guide and some inventory counts and
   lists may lag the repository.
4. Prefer the implemented pattern, model, enum, service, provider abstraction,
   component, and tests over a new parallel architecture.
5. Make the smallest complete change. Keep existing APIs and route names
   compatible unless the task explicitly asks to change them.
6. Verify the behavior itself with the narrowest relevant tests, then run the
   appropriate build/type/style checks. Do not claim a visual or behavioral
   check that was not actually performed.

### Reconciling the blueprint with this production codebase

The blueprint is a planning document with prototype and future-state
recommendations; it is not the current database schema or proof that a
provider/feature is approved for production.

- Its **static prototype** phase explicitly prohibits animations and real
  provider/KYC/payment actions. Apply that only when someone is explicitly
  asking for a mock prototype. For the existing production UI, preserve the
  implemented transitions, homepage carousel and service/story animations;
  the owner explicitly requires the public-page motion to match the running
  platform. Always respect reduced-motion preferences.
- The blueprint's initial schema uses conceptual names that differ from the
  implemented migrations (for example `ledger_accounts`, `provider_payments`,
  `payouts`, `user_profiles`, and generic `messages`). Map their intent to the
  current models/tables and migration history. Do not create duplicate ledgers,
  order/message systems, or substitute names for the existing schema.
- The blueprint says Greenland website-building packages are admin-created
  and staff-fulfilled by default. Keep this workflow distinct from the separate
  freelancer marketplace; do not make a buyer-facing website package an
  open seller listing unless the product owner explicitly changes that rule.
- The blueprint describes USD as default display/accounting currency. Verify
  current currency settings, `CurrencySeeder`, settings, FX quote policy and
  payment-provider behavior before applying that assumption. A display
  preference is not the currency of stored funds; transaction quotes must be
  immutable and explicit.
- The blueprint marks crypto/P2P trading as legally and provider-sensitive.
  Keep the implemented preview/demo and existing guarded workflows as they
  are; never enable custody, real-money crypto settlement, or claim escrow
  without documented legal and provider approval.
- Provider names and URLs in the blueprint are research leads only. The
  running adapters, credentials configuration, provider approvals, country
  support, resale rights and current official terms determine what is actually
  usable. Do not turn a shortlist into a production integration by assumption.

## Repository facts and stack

This is a Laravel application, not a static mockup.

- PHP `^8.3`, Laravel `^13.17`, Livewire `^4.1`, Flux `^2.13`, Filament `~5.0`,
  Fortify, Sanctum, Horizon, Pulse, Scout, Alpine.js 3, Tailwind CSS 4,
  Laravel Vite plugin, and Vite Plus are declared in `composer.json` and
  `package.json`. Confirm installed versions before using version-sensitive
  APIs.
- Server-rendered Blade and Livewire are the primary UI architecture.
  Alpine.js supplies small client-side interactions; do not introduce a
  front-end framework without approval.
- CSS and JS entry points: `resources/css/app.css`,
  `resources/js/app.js`, `resources/js/passkeys.js`.
- Bootstrap and middleware: `bootstrap/app.php`, `bootstrap/providers.php`.
- Route composition: `routes/web.php` includes `public.php`, `app.php`,
  `business.php`, and `settings.php`. Schedules are in `routes/console.php`;
  API routes are in `routes/api.php`.
- Core application code is organized under `app/Actions`, `Concerns`,
  `Console/Commands`, `Enums`, `Events`, `Exceptions`, `Filament`, `Http`,
  `Jobs`, `Listeners`, `Livewire`, `Models`, `Notifications`, `Observers`,
  `Policies`, `Providers`, `Rules`, `Services`, `Support`, and `View`.
- Data definitions and seed data live in `database/migrations`,
  `database/seeders`, `database/factories`, and `database/data`.
- Templates, UI components, and page families live under
  `resources/views/{layouts,components,pages,livewire,...}`.
- Tests use Pest under `tests/Feature` and `tests/Unit`.
- The current source tree is large. A recent inventory found about 830 files
  under `app`, 149 migration files, 240 Blade files, 42 config files, and 146
  test files. Re-inventory before relying on counts; do not mistake the
  condensed lists here or in `AI_CONTEXT.md` for a complete file listing.

## Non-negotiable source-of-truth rules

### Database and domain logic

- `database/migrations` defines intended schema. Read all migrations creating
  and later altering a table before changing it. The local SQLite database may
  be stale or may not have application migrations applied; inspect its actual
  state independently. Never infer schema solely from the current database,
  model fillable properties, or a stale guide.
- Do not run `php artisan migrate` unless the user explicitly authorizes it.
- Include all columns and their type, nullability, default, generated/unique
  behavior, indexes, foreign keys, delete/update rules, and enum/check values
  in any schema reference you produce. Include later amendments, not just the
  initial create migration.
- Use the existing backed enum for a modeled status, type, role, or lifecycle.
  Read its case names and backing values. Follow transition methods and tests;
  never introduce a second vocabulary or skip a legal transition.
- Keep money decimal-safe, currency-aware, and consistent with existing
  quotes, ledger entries, FX snapshots, and rounding helpers. Never use binary
  floating-point arithmetic for financial decisions.
- Reuse common order, payment, wallet, provider, event, and fulfillment
  records where the feature already does. Do not duplicate those ledgers.
- Preserve idempotency, database transaction boundaries, optimistic/state
  versioning, webhook authenticity/processing status, retries, audit trails,
  and reconciliation behavior wherever implemented.
- Never expose provider credentials, encrypted delivery data, recipient
  details, phone numbers, private order content, or security hashes in logs,
  public serialization, rendered HTML, or API output.

### UI and product behavior

- Trace each route to its controller/Livewire page, Blade template, shared
  layout, navigation configuration, policies/middleware, model/service, and
  tests. Read the actual business logic and actual source content; route names
  or a page title do not explain a feature.
- Preserve functional interactions: navigation, filters, sorting, pagination,
  forms, validation, modals, status changes, polling, visibility, balance
  hiding, keyboard shortcuts, notification counts, and mobile navigation.
- Keep semantic HTML, labels, accessible names, keyboard behavior, focus
  indicators, meaningful empty/error/loading states, and reduced-motion
  support.
- Reuse shared components and existing spacing/color/type tokens. Do not
  hard-code a new palette or add one-off styles where existing tokens apply.
- Use named routes and existing route helpers. Preserve broken/coming-soon
  treatment when configuration marks an item unavailable; do not create
  misleading working-looking links.

## Product and domain architecture

Greenland combines a public service/catalog site, marketplace, account
application, seller tools, and staff operations.

### What Greenland does and how it operates

Greenland is a multi-sided digital-commerce platform, not one single service
supplier. It gives customers a public catalog and account workspace, gives
eligible sellers a business workspace, and gives staff tools to review
listings, manage service availability, investigate orders, and administer
providers and payments. Shared order, messaging, wallet, payment, support,
verification and audit systems connect those parts.

The catalog can cover social-media promotion, temporary numbers, eSIM/mobile
data, gift cards and digital gifts, proxies, domains, website packages,
subscriptions, mobile top-ups and bills, digital goods, and freelance work.
Which offer is actually purchasable depends on the category, customer country,
seller eligibility, provider coverage, configured feature flags, and the
payment methods enabled for that transaction.

Every offer must make its fulfillment responsibility clear. The codebase has
three distinct operating patterns:

1. **Independent seller fulfillment:** a seller publishes an approved listing,
   handles customer orders and messages, records delivery, and manages
   reviews, plan limits, earnings and payout requests in the business
   workspace.
2. **Integrated provider fulfillment:** Greenland's adapter and job layers
   submit eligible service orders to an external provider, then record
   provider responses, delivery/activation state, retries and failures. A
   provider name in the catalog or blueprint does not itself mean that the
   provider is connected, approved, available in a country, or enabled.
3. **Greenland staff fulfillment:** website-building packages are the
   explicitly admin/staff-fulfilled workflow by default. Keep these separate
   from independent marketplace sellers.

A typical customer journey is: browse the public catalog; register and accept
the applicable terms; complete email, identity or other checks when required;
choose an eligible offer and review its exact scope, country, currency, fees
and conditions; place an order through the enabled checkout; follow status and
messages in the order; then review delivery or use the available support and
dispute process. Payment confirmation comes from verified provider data or a
documented confirmation path, not a redirect or screenshot. Seller earnings,
provider settlement and payout are distinct states.

For seller onboarding, an account completes the configured verification and
business setup, obtains the required plan, and submits listings for any
required review. Sellers then manage listings, customer orders, fulfillment,
messages, reviews, storefront, analytics, stories, wallet and payout requests.
Staff controls eligibility, KYC outcomes, listing review, provider health,
payment and payout settings, and exceptions.

Do not describe every listing as a Greenland-provided service, promise
universal country coverage, or call a balance/order hold "escrow." The seeded
defaults intentionally keep real checkout, deposits, withdrawals, order
protection, real-money P2P and most provider-backed service categories off
until the relevant approval and configuration exists. See the seed reference
below for the exact initial gates.

### Shared marketplace, orders, money, and providers

- Main catalog: `categories`, `category_attributes`, `products`,
  `product_variants`, `product_media`, `product_attribute_values`, and
  `product_stock_items`. Dynamic attributes and media conventions matter.
- Common purchase lifecycle: `orders`, `order_items`, `order_deliveries`,
  `order_state_transitions`, `order_holds`, `order_disputes`, dispute
  decisions/evidence/messages, `order_reviews`, order messages/read markers,
  and tax lines. Feature-specific fulfillment may augment these records.
- Shared payment/provider infrastructure: `payment_gateways`,
  `payment_intents`, `payment_attempts`, payment/provider webhook events,
  `provider_order_attempts`, `refunds`, `payout_accounts`, payout audits and
  attempts, fees, and reconciliation records.
- Provider registry: `providers`, `provider_accounts`,
  `provider_capabilities`, health checks/default changes, provider service
  mappings and price snapshots. Use feature adapters/contracts and typed data
  objects; do not bypass provider policy or credential storage.
- Wallet: `wallet_accounts`, `wallet_transactions`, `wallet_ledger_entries`,
  deposits, withdrawals, `ledger_reconciliations`, `idempotency_keys`, and
  `outbox_events`. Wallet balance is not an untracked mutable number.
- Currency/FX: `currencies`, currency settings, FX providers and credentials,
  rate snapshots and quotes. Use the existing quote snapshot throughout
  settlement.
- Seller commerce: seller profiles, plans/features/prices, subscriptions,
  entitlements, invoices, usage records, subscription events and seller
  balances. Personal and business workspaces must remain distinct where the
  application implements separate balances/history.

### Feature-specific services

Read each feature's route, Livewire component, Blade view, service, provider
adapter, models, migrations, enums, settings, commands/jobs, and tests before
implementing it.

- **Social marketplace and seller storefronts:** categories, products,
  variants, product media/stock, seller store settings, favorites, storefront,
  seller follows, stories and story views, ratings/reviews, conversations,
  messages, attachment scanning, order delivery, dispute and seller reports.
- **Gifts:** catalog categories, gift options/images, recipient/location
  validation, quote/pricing, gift orders, delivery records/events and address
  retention/redaction.
- **Gift-card marketplace:** brands, merchant offers and orders, trading,
  confidential delivery/reveal, buyer confirmation and expiry/release.
- **Premium digital services:** categories/services/plans, dynamic recipient
  schema, quote, order, fulfillment provider mappings and event history.
- **Social engagement/boost:** services/mappings, cost snapshots, provider
  approval/resale evidence, draft/test/publish/go-live workflow, quotes,
  wallet funding, fulfillment and polling/settlement.
- **Temporary numbers:** countries/services/provider mappings/offers,
  restrictions, catalog review, activations/rentals, SMS messages, polls,
  event history, charges, refunds, abuse reporting and provider capability
  contracts.
- **Proxies:** products/prices, provider resale approval and production
  capability gate, provisioning/credentials, encrypted credential reveal
  audit, usage snapshots/charges, expiry/termination, refund and abuse flows.
- **Mobile top-ups and bill payments:** country/operator/product catalogs,
  provider account/operator mappings, quote and customer validation, safe
  recipient masking/hashing, order/provider attempt, asynchronous processing,
  status events, retries and refunds.
- **P2P crypto:** assets, networks, asset-network pairs, merchant profiles,
  ads, reserved/sold quantities, locked quote, order chat, seller actions,
  expiry, dispute handling and refund. Validate quantity/price/amount rules
  from migrations and domain services.
- **Websites/domains/freelance:** website service packages and admin templates,
  quotations, project requirements/milestones/deliverables/revisions/messages/
  files/domains/deployments/events, domain registrar adapters and domain
  orders; freelance profiles/extras/proposals/projects/milestones/revisions/
  deliverables. Freelance listings and packages reuse shared products and
  variants; purchases reuse shared orders/deliveries/messages/disputes/reviews.
- **Website fulfillment distinction:** Greenland's default custom website
  service is admin/staff authored and delivered. Customer brief, assignment,
  milestones, staging, revisions, deliverables and handover belong to the
  website project workflow. The separate freelance marketplace is seller-led.
- **FX distinction:** market/reference snapshots for charts are not executable
  transaction prices. A checkout/deposit/refund/withdrawal uses its own
  explicit, time-bounded immutable quote and currency-specific rounding.
- **Referrals:** attribution, qualification, rewards, settings and dashboard.
- **Support and identity:** tickets/messages/assignment audit, support chat,
  FAQ/policies/announcements, KYC levels/verifications/documents/manual
  reviews, consent and retention.
- **Authentication and account security:** Fortify actions, verification,
  password resets, two-factor authentication, passkeys, login/registration
  challenges and shields, attempts/blocks, trusted devices, security events,
  profile/appearance/security settings and logout.
- **Content management and staff operations:** CMS pages/sections/items,
  navigation menus/items, Filament resources, permissions/roles, settings and
  setting audit, provider/withdrawal/deposit/website/P2P administration.

## Database inventory map

The following is a domain index of tables visible in the migration guide. It
is intentionally an index, not a replacement for the migration-by-migration
column dictionary. Verify every name and column against the current migration
tree.

| Domain | Tables |
|---|---|
| Laravel/framework/packages | `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `passkeys`, `personal_access_tokens`, `activity_log`, `media`, permissions/roles pivots, `notifications`, `pulse_values`, `pulse_entries`, `pulse_aggregates` |
| Admin/content/support/KYC | `admins`, `settings`, `setting_audits`, `pages`, `page_sections`, `page_section_items`, `announcements`, `faqs`, `policies`, `support_tickets`, `support_ticket_messages`, `support_ticket_assignments`, `support_chat_sessions`, `support_chat_messages`, `kyc_levels`, `kyc_verifications`, `kyc_documents`, `kyc_manual_reviews` |
| Provider/catalog | `providers`, `provider_accounts`, `provider_capabilities`, `provider_health_checks`, `provider_default_changes`, `provider_service_mappings`, `provider_order_attempts`, `provider_price_snapshots`, `provider_webhook_events`, `categories`, `category_attributes`, `products`, `product_variants`, `product_media`, `product_attribute_values`, `product_stock_items`, `social_media_platforms`, `social_media_services` |
| Common order/payment/wallet/FX | `orders`, `order_items`, `order_deliveries`, `order_state_transitions`, `order_holds`, `order_disputes`, `dispute_messages`, `dispute_evidence`, `dispute_decisions`, `order_reviews`, `order_messages`, `order_message_reads`, `order_tax_lines`, `payment_gateways`, `payment_intents`, `payment_attempts`, `payment_webhook_events`, `refunds`, `payout_accounts`, `payout_account_audits`, `payout_attempts`, `platform_fees`, `currencies`, `currency_settings`, `fx_providers`, `fx_provider_credentials`, `fx_rate_snapshots`, `fx_quotes`, `wallet_accounts`, `wallet_transactions`, `wallet_ledger_entries`, `deposits`, `withdrawals`, `ledger_reconciliations`, `idempotency_keys`, `outbox_events` |
| Seller plans/referrals | `seller_profiles`, `seller_plans`, `seller_plan_features`, `seller_plan_prices`, `seller_plan_subscriptions`, `seller_subscription_invoices`, `seller_usage_records`, `seller_entitlements`, `seller_subscription_events`, `seller_balances`, `referral_codes`, `referral_attributions`, `referral_qualifications`, `referral_rewards` |
| Gifts/cards/premium | `gift_categories`, `gifts`, `gift_images`, `gift_option_groups`, `gift_option_values`, `gift_deliveries`, `gift_delivery_events`, `gift_card_brands`, `gift_card_offers`, `gift_card_orders`, `premium_categories`, `premium_services`, `premium_plans`, `premium_orders`, `premium_order_events` |
| Numbers/top-ups/bills | `number_services`, `number_provider_services`, `number_provider_countries`, `number_offers`, `number_offer_price_snapshots`, `number_restrictions`, `number_activations`, `number_rentals`, `number_messages`, `number_activation_events`, `number_usage_charges`, `number_abuse_reports`, `number_catalog_sync_runs`, `topup_provider_accounts`, `topup_operators`, `topup_provider_operators`, `topup_products`, `topup_catalog_sync_runs`, `topup_orders`, `bill_products`, `bill_orders` |
| Proxy services | `proxy_products`, `proxy_product_price_snapshots`, `proxy_orders`, `proxy_credentials`, `proxy_order_events`, `proxy_usage_snapshots`, `proxy_usage_charges`, `proxy_restrictions`, `proxy_abuse_reports`, `proxy_catalog_sync_runs` |
| P2P | `p2p_assets`, `p2p_networks`, `p2p_asset_networks`, `p2p_merchants`, `p2p_ads`, `p2p_orders` |
| Website/domain/freelance | `website_service_packages`, `admin_service_templates`, `website_projects`, `website_quotations`, `website_project_requirements`, `website_project_milestones`, `website_project_deliverables`, `website_project_revisions`, `website_project_messages`, `website_project_files`, `website_project_domains`, `website_project_deployments`, `website_project_events`, `domain_orders`, `freelancer_profiles`, `freelance_service_extras`, `freelance_projects`, `freelance_project_milestones`, `freelance_project_revisions`, `freelance_project_proposals`, `freelance_project_deliverables` |
| Social/account/geography | `stories`, `story_views`, `seller_follows`, `marketplace_conversations`, `marketplace_messages`, `marketplace_conversation_reads`, `user_blocks`, `message_attachments`, `navigation_menus`, `navigation_items`, `notification_preferences`, `user_devices`, `user_security_events`, `user_consents`, `registration_attempts`, `registration_blocks`, `login_attempts`, `countries`, `states`, `cities` |

Important shared column reference (confirm against all create/alter
migrations):

- `products`: `id`, `uuid`, `seller_id`, `category_id`, `slug`, `title`,
  `summary`, `description`, display-media fields, `platform`,
  `fulfillment_mode`, `delivery_estimate`, quantity limits, `price`,
  `compare_at_price`, `currency_code`, `stock_quantity`, `status`,
  `is_featured`, `badge`, `terms`, `attributes`, rating/review/sales/view
  counters, publication/review fields, timestamps and soft-delete timestamp.
- `orders`: `id`, `uuid`, `order_number`, buyer/seller, `status`,
  `payment_state`, `fulfillment_state`, `protection_mode`, `currency_code`,
  subtotal/discount/fee/tax/total and seller gross/fee/net amounts, `fx_quote_id`,
  coupon, lifecycle timestamps, cancellation/refund reason, `row_version`,
  idempotency key, IP, metadata and timestamps.
- `order_items`: order/product/gift/variant/provider mapping relations, title
  and media snapshots, quantity, unit/line prices, currency, fulfillment mode,
  target/options, status, supplier cost/currency and timestamps.
- `wallet_ledger_entries`, `wallet_transactions`, `payment_*`, deposits,
  withdrawals, payout accounts/attempts, provider attempts, refunds, FX quotes,
  idempotency keys, and outbox events are financial/stateful records; inspect
  their exact precision and constraints before any money-flow change.
- Blueprint additions such as `fx_rate_audit_logs`, `email_delivery_events`,
  `sms_delivery_events`, `support_cases`, `admin_assignments`, and
  `seller_payout_requests` are proposals, not evidence that these exact tables
  exist. Search migrations/models before proposing anything new.
- For the exact detailed column names already catalogued for social platform
  services, products/orders/deliveries, geography, gift deliveries, top-ups,
  number activations/rentals and freelance projects, consult
  `docs/AI_CONTEXT.md` under “Column-level data dictionary for core service
  tables”; verify every entry against migrations.
- `displayMedia()` adds `media_type`, `image`, `image_alt`, `icon`, `glyph`,
  `color` only to tables that call the shared schema macro. Do not assume it
  applies to every model.

### Migration and enum audit requirement

Before calling a database reference complete, generate a checklist from the
current tree and account for every migration, including migrations that create
multiple tables and every later `Schema::table` alteration. For every table,
document:

`table | migration(s) | model(s) | column:type | nullable/default | enum or check values | FK/delete rule | indexes/unique constraints | purpose`

For each enum in `app/Enums`, record the actual case and backing value,
associated tables/models, and lifecycle semantics. Also identify status-like
strings that intentionally are not backed enums. Never guess a value from a
case name.

## Enums and shared conventions

`app/Enums` contains canonical vocabularies for the following areas; the
inventory is not exhaustive, so scan the directory itself:

- Administration, announcements, settings and navigation.
- User status, KYC subject/document/manual-review/verification, devices,
  security events and notifications.
- Order, hold, message sender, payment intent/attempt/webhook/gateway, wallet
  account/direction/entry/period/row/transaction/tab, deposits, withdrawals,
  payout attempts, tax, and domain orders.
- Service types, social-media service types, story status, and seller report,
  subscription, plan feature, billing and event types.
- Gift options, delivery/events/fees, gift cards, premium fulfillment/plans/
  orders.
- Number offer/type/activation/rental/message/event/charge/refund/restriction/
  sync/abuse vocabularies.
- Proxy product/protocol/auth/pricing/order/delivery/credential/usage/charge/
  event/refund/restriction/abuse/sync vocabularies.
- P2P asset/network/merchant/ad/order/price/risk/chain vocabularies.
- Top-up product/operator/order/review/sync vocabularies; bill product/order/
  payment/refund/amount vocabularies.
- Website service package, quotation, project, message, file, milestone,
  revision, deployment, domain, event vocabularies.
- Freelancer profile, project, proposal, deliverable, milestone and revision.
- Support ticket, chat role, assignment and attachment-scan vocabularies.

Shared model concerns under `app/Models/Concerns` include activation,
activation/rental relations, canonical email, display media, encrypted phone
number, JSON columns, references, immutability, user ownership, platform-user
behavior, sorting and author tracking. Inspect exact behavior before extending.

## Public website — routes, navigation, and design

### Public routes and pages

`routes/public.php` defines these main pages:

- `/` — CMS-driven homepage (`HomeController`, `welcome.blade.php`,
  `components/cms/page-sections.blade.php`, home section components).
- `/business`, `/business/payouts` — public business and payout explanations.
- `/pricing`, `/status`, `/crypto-p2p`, `/safety`, `/services`, `/help`.
- `/legal`, `/legal/{slug}`, `/services/{category}`.
- `/domains`, domain plan and throttled domain availability check.
- Marketplace catalogue/detail/order/storefront routes and public P2P board.
- Public gift-card help/catalog routes and seller storefronts.
- Legacy service paths redirect to canonical service category pages.

Check `routes/public.php` for exact verbs, names, constraints and throttles;
do not replace redirects with duplicate pages. The public page catalog is
CMS-backed through settings, seeded pages, support-content records, and
`PageSectionRenderer`; inspect `config/greenland.php`, seeder content and
`app/Support/Cms` for the actual copy and section order.

### Public header

The shared public shell is `resources/views/layouts/public.blade.php` and
`resources/views/components/public-header.blade.php`; content is resolved by
`app/Support/Navigation/PublicNavigation.php` from
`config/greenland.php` (`public_header`).

- Include the configurable dismissible announcement strip above the header.
  Dismissal is persisted per announcement ID in local storage.
- Header is a rounded, translucent, blurred bar with a subtle shadow on scroll.
  Logo is left; desktop menu is Services mega-menu, Crypto P2P preview link,
  For business menu, Resources menu; search, theme toggle and auth/dashboard
  actions are on the right.
- Desktop menus open via hover/click, close with Escape/outside interaction,
  use active-route styles, and may show badges, disabled “soon” links, feature
  promo cards, footer links or CTAs.
- Search opens with Ctrl/Cmd+K; supports a listbox/combobox, keyboard up/down,
  Enter and Escape, and filters configured links. Do not make it cosmetic.
- Mobile uses a right-side native dialog drawer, expandable menu groups,
  proper focus/close controls, safe-area padding, and auth actions.
- Configured default navigation includes Services (social, numbers, eSIM,
  gift cards, proxies, domains, websites, freelance, top-ups), Crypto P2P
  preview, For business (account, plans, payouts, API/webhooks coming soon),
  and Resources (help, safety, status, legal).

### Public footer

`resources/views/components/public-footer.blade.php` is the canonical footer.
Preserve the curved SVG top edge, green glow/dot decorative background, logo
and about text, social links, four responsive collapsible link columns
(Explore, Services, For business, Resources), seeded legal links, copyright
and risk notice, Terms/Privacy Notice links, and smooth “Back to top” control.
Column data and copyright/legal text are configuration/settings-driven. The
mobile columns expand/collapse; they are fully visible on desktop.

### Public visual language and motion

`resources/css/app.css` is the design-token and animation authority. It uses
Plus Jakarta Sans / Instrument Sans fallback, a Greenland green brand, rounded
surfaces, thin slate borders, restrained shadows, navy-green dark mode, and
responsive `content` sizing. The current base brand values include green
`#16a34a`, accent `#22c55e`, light background `#f6f8fb`, white surface,
navy text `#0f172a`, muted slate `#64748b`; dark mode switches to near-black
navy surfaces and lighter green. Prefer CSS variables over copying literal
values.

- Tokens cover primary/hover/soft/deep/ink, success/warning/danger/info,
  background/surfaces/text/muted/border, chart/story colors, elevation,
  radius/font scales, sidebar/topbar/bottom-nav/content widths.
- Honor runtime theme and admin overrides through `ThemeCss`, `SiteHead` and
  `resources/views/components/head/*`. Never emit unvalidated admin text as
  CSS.
- Shared preloader: dark green gradient fullscreen splash, brand glyph/name/
  tagline and three pulsing dots, short configurable duration and a fade-out.
  Respect reduced motion and restore body scrolling.
- Homepage hero is a data-driven crossfading carousel with a phone mockup:
  timed autoplay only when enabled, multiple slides, visibility-aware
  IntersectionObserver, pause while hovered/focused/hidden, stop when the
  component leaves the DOM, image lazy-loading, readable dark scrim, controls,
  ARIA live announcements, and reduced-motion support. Keep the actual slide
  content/assets from configuration/CMS.
- Homepage sections include CTA/actions, features, service chips and animated
  service tiles, and a scroll-progress “How it works” timeline with matching
  illustrated steps. Preserve their existing IntersectionObserver,
  ResizeObserver, scroll progression, replay/play-all behavior and motion
  preference listeners.
- `app.css` includes dedicated homepage actions/services, crypto trade
  preview, business and preloader keyframes; do not replace them with a
  generic fade-in or run them for users who request reduced motion.

### Mobile homepage observed reference (390 × 844)

The public homepage was opened and inspected at a 390 × 844 mobile viewport,
including its scroll sections. Match the actual Blade/CMS content and asset
configuration; the following is a responsive-layout reference, not a reason to
hard-code the observed copy, carousel slide, preview figures or transaction
data.

- The public shell uses a compact content frame (`px-3 py-6`) and a sticky,
  rounded, translucent header. At mobile widths the logo stays left and search
  and hamburger actions stay right; the dismissible announcement strip sits
  above it. Keep the 56px header, blur, border, scroll shadow and safe-area-aware
  right drawer. The drawer is a full-height right-side native dialog with
  expandable groups and authentication actions; search is a separate centered
  native dialog.
- The hero is a tall, rounded photographic/gradient card, not a conventional
  desktop two-column hero squeezed into a phone. Keep its dark contrast scrim,
  stacked badge/title/copy/CTAs and the phone UI preview centered below the
  copy. The phone scales down and can extend slightly below the hero card on
  small screens. Preserve the carousel controls and its pause, visibility,
  accessibility and reduced-motion behavior.
- The observed scroll order is hero, features (including the service-chip
  marquee), service-flow cards, the actions showcase, then the “How it works”
  timeline. Preserve the configured CMS order. Cards stack on mobile; service
  chips move horizontally; action preview appears before its action selector;
  and the timeline becomes a vertical numbered rail with step illustrations
  and scroll-progress fill.
- Keep generous rounded surfaces, thin borders, subtle shadows and restrained
  green accents. The footer follows the page with its curved SVG edge, glow and
  dot texture; its link groups collapse into mobile disclosure rows, while
  legal/risk text and the back-to-top control remain available. The public
  shell has no authenticated-app bottom navigation.

### Public Blade page map and responsive/motion rules

Use the view and component boundaries below as the public-page implementation
map. Read the routed Blade and its included/Livewire components together; keep
copy and section order data-driven where they already are. Do not apply one
generic hero or reveal effect to every page.

- **Homepage:** `resources/views/welcome.blade.php` delegates to
  `components/cms/page-sections.blade.php`, which dispatches the configured
  `home` sections to `components/home/hero.blade.php`,
  `features.blade.php`, `services.blade.php`, `actions.blade.php` and
  `how-it-works.blade.php`, plus the `components/home/how/` illustration
  partials. Preserve the carousel and phone preview; feature cards and
  horizontally moving service chips; custom-accent service cards with
  animated three-step flows and “play all”; the interactive animated action
  showcase and its keyboard-accessible selector; and the scroll-driven
  illustrated timeline. Keep sample-preview data illustrative, never live
  account/order data.
- **Business:** `resources/views/business.blade.php` uses
  `components/business/preview.blade.php` and its CMS-dispatched hero,
  benefits, advantages, pricing, crypto/KYC previews and FAQ/CTA components.
  Reveals are IntersectionObserver-driven and staggered; show content
  immediately when reduced motion is requested or the API is unavailable.
  Preserve the labelled animated sample order lifecycle and explicit
  illustrative/demo framing; it is not proof of a real escrow or payment-hold
  capability. `resources/views/business/payouts.blade.php` is a separate
  config-driven explainer: gradient hero with a static payout activity preview,
  benefit cards, four-step flow, availability panel, FAQ and CTA. It stacks
  these sections on mobile; do not add an unrelated auto-animation.
- **Crypto P2P:** `resources/views/crypto-p2p.blade.php` renders
  `components/crypto/preview.blade.php` and CMS sections for hero, features,
  offers, trade-room, ad-builder and FAQ/waitlist. Its scroll reveals and
  crypto-specific preview sequences are defined by `resources/css/app.css`;
  preserve their delays, transitions, progress/ring/chat details and reduced-
  motion behavior. Keep the page’s preview/waitlist and trade disclaimers
  truthful; do not turn illustrations into claims of a live exchange.
- **Safety and services:** `resources/views/safety.blade.php` and
  `resources/views/services.blade.php` use their respective `components/
  safety/preview.blade.php` and `components/services-page/preview.blade.php`
  CMS dispatchers. Their section families include safety order guides,
  protections, service rules, guidelines, FAQ/support; and services hero,
  how-it-works, benefits, FAQ and CTA. Unlike business and crypto, these
  wrappers do not add a page-wide reveal observer. Preserve component-level
  behavior rather than adding the business/crypto animation wholesale.
  `resources/views/service-category.blade.php` renders its service through the
  CMS section dispatcher and `components/service-category/page.blade.php`.
- **Pricing, status and help:** `resources/views/pricing.blade.php` uses a
  green gradient hero, responsive seller-plan cards, fee cards and native
  `<details>` FAQ disclosures. `status.blade.php` uses the same hero language,
  coverage cards and incident/support panels, but explicitly says monitoring
  and live checks are unavailable—never invent live uptime or incident data.
  `help.blade.php` pairs a gradient hero with a GET search form, popular topics,
  category navigation and native FAQ disclosures; categories become a compact
  two-column mobile grid, and empty/filter states are designed. These pages
  stack their grids on mobile and use the shared public shell.
- **Legal:** `resources/views/legal/index.blade.php` presents the policy
  catalogue in responsive cards (with a deliberate empty state);
  `legal/show.blade.php` presents policy metadata, readable long-form content
  and related-policy links. Keep legal content typography, version/effective
  dates and acceptance labels; both use the shared public shell.
- **Marketplace and gift cards:** Marketplace index/detail/store views
  (`resources/views/marketplace/`) use `components/marketplace/shell.blade.php`
  and its configured guest/member layout. The listing browser is Livewire;
  detail pages stack the image gallery, listing facts, specifications and
  purchase panel on mobile, with the purchase panel sticky on desktop and
  thumbnails horizontally scrollable. The gift-card catalogue
  (`resources/views/gift-cards/index.blade.php`) is Livewire-driven; its
  config-driven help view (`help.blade.php`) includes step cards and a safety
  dialog that becomes a bottom sheet on mobile. Preserve the distinct
  member-only gift-card app/order/merchant views rather than exposing them as
  guest pages.
- **P2P and domains:** `resources/views/p2p/index.blade.php` hosts the Livewire
  offer board; `p2p/help.blade.php` uses the gradient explainer, step cards and
  a mobile bottom-sheet safety guide. Domain index/checkout views
  (`resources/views/domains/`) use the shared search panel: stacked search
  input/button, extension chips, vertical result cards, a scrollable “how it
  works” dialog and explicit readiness/unavailable notices. Never present
  registration or checkout as available when the readiness guard says it is
  not.

**Layout selection is intentional:** anonymous public pages use
`layouts::public` and its public header/footer. Marketplace and gift-card pages,
P2P pages, and domain pages can select `layouts::app` for authenticated members
through their existing config/auth checks. Keep that behavior; do not force the
public shell onto member order/workspace pages or copy the app sidebar and
bottom navigation into guest pages.

## Authenticated application — shell, menus, and pages

The real application shell is
`resources/views/layouts/app/header.blade.php` (the older
`resources/views/layouts/app/sidebar.blade.php` starter layout is not the
active full Greenland navigation). It uses the Livewire `app-sidebar`
component and shared top bar.

### Shared app frame

- **Desktop sidebar:** The active shell uses the Livewire `app-sidebar`, not
  the older `layouts/app/sidebar.blade.php` starter. It is a full-height,
  sticky 18rem surface with a bordered brand row, then a segmented Personal /
  Business switcher for eligible sellers. Below it, a vertically scrollable
  area holds the wallet/earnings summary and workspace-specific navigation.
  Navigation is organized into rounded, lightly bordered accordion groups:
  each has a tinted icon tile, bold label, small muted description, and
  chevron; the current group gets a soft surface tint and green active dot.
  Child destinations follow a subtle vertical rail; the current destination
  uses a pale-green fill and green text/ring. Unavailable destinations remain
  muted and visibly marked “Soon.” Keep seller onboarding or business-support
  callouts at the bottom of the scroll area according to eligibility.
- **Wallet card:** Use a compact dark navy/near-black rounded card against the
  light sidebar, with a small uppercase emerald label, prominent tabular
  balance, wallet icon in a translucent tile, and two short actions. Its
  label and actions change by workspace (personal balance/deposit/withdraw
  versus business earnings/request payout/view earnings); all balances and
  counts are live, user-specific values, never design fixtures.
- **Topbar:** The main content column has a sticky topbar with a fine bottom
  border, translucent background and strong backdrop blur. At desktop, put a
  wide rounded, bordered workspace-search control toward the left/center,
  including search icon and the Ctrl/Cmd+K hint at wide widths. Align message
  and notification icons, unread badges, theme toggle, and circular account
  avatar on the right. At mobile widths replace the search field with a
  hamburger and compact logo; keep messages, notifications, theme and avatar
  in the right action cluster. Under the topbar, show contextual email/KYC
  warning banners only when their actual gates apply.
- **Account menu:** The avatar opens a right-aligned, rounded surface with a
  soft elevated shadow and separators: account identity row, segmented
  workspace selector, profile settings, wallet, support, and a visually
  distinct danger-colored logout action. Values and unread counters are
  dynamic; never reproduce the currently visible account name, email, photo,
  balance, or badge count.
- **Mobile navigation:** The sidebar becomes an off-canvas left drawer, up to
  88vw (capped at 19rem), full viewport height, with a dim blurred overlay,
  brand/close row, workspace switcher, wallet card and the same scrollable
  grouped navigation. Selecting a destination closes the drawer. A separate
  fixed five-slot bottom bar sits above the device safe area: workspace-aware
  primary destinations, a raised green gradient “+” quick-action button,
  Search, and More (opens the drawer). The raised button opens a compact
  floating action menu with a short fade/slide transition; its options depend
  on personal/business workspace and seller eligibility. Reserve content
  padding for this bar so it does not cover page actions.
- **Search and interaction:** Search opens a centered, rounded dialog with a
  focused search input, icon-led results and keyboard guidance; support
  Ctrl/Cmd+K, arrow-key movement, Enter to navigate and Escape to close.
  Preserve the existing short transitions for drawers, account menu,
  accordion groups and quick actions, plus keyboard focus rings and
  accessibility labels. Navigation group contents, selected workspace,
  active states, badges, and disabled states come from `AppShellNavigation`
  and current eligibility—not a hard-coded screenshot.
- **Visual tone:** The observed dashboard uses a pale cool background, white
  content surfaces, fine cool-gray borders, soft shadows, rounded corners,
  thin-line icons, and restrained emerald/green emphasis; the dark wallet card
  anchors the sidebar. Preserve the light/dark theme toggle and semantic
  surface/color tokens. Do not copy live dashboard data into the reference.
- Email verification and KYC reminders are contextual alerts. KYC gates
  publishing and payouts where configured.
- Keep the same route functionality and workspace hierarchy on desktop and
  mobile even though navigation controls are presented differently.
- The visible dashboard uses the same left navigation and topbar in personal
  and business workspaces; do not build a second disconnected shell.

### Personal navigation

Configured in `greenland.app_shell.navigation.personal` and rendered through
`AppShellNavigation` / the app-sidebar:

- **Your space:** Overview, Marketplace, P2P crypto, Gift cards.
- **Services:** Ready-made websites, Gifting, Social media boosting,
  Temporary numbers, Proxy services, Premium subscriptions, Airtime & data,
  Bill payments, Gaming & entertainment.
- **Business tools:** Website development, Domains & hosting, Freelance
  services, Business packages, Business tools.
- **Account:** My orders, Messages, Wallet, Saved, Refer & earn,
  Notifications, Support, Settings.

### Business navigation

- **Business home:** Overview, Products, P2P sell offers, Gift-card offers.
- **Fulfillment:** Customer orders, Gift-card orders, Customer messages,
  Reviews.
- **Earnings & growth:** Business wallet, Payouts, Seller plan, Analytics,
  Stories & promotions.
- **Business settings:** Store profile, P2P merchant profile, Gift-card seller
  profile, Business settings.

Workspace selection must preserve distinct eligibility and balances. Business
routes require authenticated/verified-as-configured users and
`business.account`, except onboarding and the specifically scoped KYC route.

### Personal dashboard

`DashboardController` and `resources/views/dashboard.blade.php` render:
welcome message, wallet summary with show/hide balance and deposit/withdraw
actions, announcements, a responsive quick-actions grid, seller story viewer,
recent orders with meaningful empty state, top merchants with verification and
rating, and browse categories. The visible screenshot shows a pale cool-gray
canvas, white rounded panels, mint-green glow welcome card, dark/emerald wallet
card, subtle borders/shadows and a consistent thin-line icon style. Data is
user-specific; never hard-code demo balances, identities, or listing content.

### Business workspace

`app/Livewire/Business/*` and `resources/views/livewire/business/*` implement
onboarding, overview, listings/product creation/editing, customer orders,
messages, reviews, analytics, stories/promotions, seller plan, store settings,
wallet and P2P/gift-card management.

The visible business overview has:

- “Business workspace” welcome and seller/store/plan state.
- Available earnings card and payout/earnings actions.
- KPI cards for active listings, orders needing action, store status and plan.
- Business tools links for products/services, customer orders/messages/reviews,
  analytics, stories and store profile.
- More selling channels for P2P order desk/ads and gift-card offers/orders.
- Recent customer orders and top products/services.

Use the shared `layouts/app/header` shell, not a marketing-page layout. Keep
verification state, active plan/entitlement, listing status, pending work and
earnings tied to current models/services. Product/listing changes must respect
moderation, seller eligibility and KYC requirements.

### Business overview on mobile — observed reference

The shared `/app/business` page was inspected in the browser at a mobile
viewport of **390 × 844 CSS pixels**. Preserve this compact version of the
same business workspace rather than creating a separate mobile dashboard:

- The application top bar remains fixed/sticky while scrolling. It compresses
  to the menu button, Greenland mark/name, messages, notifications, theme
  control and account avatar. The hamburger opens the application navigation
  as a drawer.
- A fixed five-slot bottom navigation stays visible: Overview, Products, a
  prominent centered quick-action button, Search and More. Keep content
  scrollable above it and retain the device safe-area/bottom spacing.
- The main page is a single-column vertical flow on a pale cool-gray canvas.
  White rounded cards use restrained borders and shadows, mint/green icon
  treatments and the existing design tokens.
- A contextual verification alert may appear first when the account still
  needs identity checks for seller publishing or payouts. The welcome panel
  stacks its workspace label, greeting/store description, plan and status
  chips, then the dark-green earnings card with balance visibility and
  Withdraw/Earnings actions.
- The four overview KPIs (active listings, orders needing action, store
  status and seller plan) stack vertically at this width. At larger breakpoints
  the same Blade view changes to two columns and then four; preserve that
  breakpoint behavior.
- Business tools and additional selling channels become full-width tap
  targets, with a small icon tile, title, short explanation and trailing
  arrow. Recent customer orders follow below with order reference, time,
  amount and status. Retain the empty state and the page's full scroll
  hierarchy.

These are layout observations, not fixture data. Never copy a currently
visible account name, balance, order, notification count or seller metric into
the UI or build prompt. Navigation visibility alone also does not prove a
channel is enabled; the feature's actual gate and eligibility rules remain
authoritative.

### Auth, settings and account pages

`routes/settings.php`, Fortify and `resources/views/pages/auth` and
`pages/settings` cover login, registration, password confirmation/reset,
email verification, two-factor challenge/setup/recovery, appearance, profile
and security. Login/registration include anti-automation controls, one-time
challenges, bot checks when configured, throttles, blocks and audit records.
Passkeys use `resources/js/passkeys.js`. Preserve server enforcement if
JavaScript is unavailable.

#### Login and registration visual reference

The login and registration pages use the same Fortify view shell:
`resources/views/pages/auth/login.blade.php` and `register.blade.php` render
through `layouts/auth.blade.php` into `layouts/auth/split.blade.php`. This is a
dedicated authentication layout, not the public header/footer or signed-in
application sidebar.

- **Desktop:** Fill one viewport with a two-column split (brand panel slightly
  wider than the form side), with a small outer inset. The left panel is
  rounded, dark, and high-contrast: use the configured auth-panel photo with a
  dark readability overlay, or its deep-green/primary gradient fallback,
  soft blurred color glows, and faint concentric contour lines. The top row has
  the site mark/name and a “Secure sign-in” pill. A static translucent
  marketplace/listing and order-progress showcase sits above the configured
  headline, description, and compact benefit pills. Treat every displayed
  balance, product, seller, price, and order value in this showcase as
  illustrative sample data, never as the signed-in user’s data. The right
  column is a quiet, scrollable form area with a “Back to site” link and theme
  toggle above a centered, max-width form; a small copyright line sits below.
- **Phone and tablet:** Hide the desktop split panel and show a compact dark
  banner with the logo, theme toggle, configured headline, and a short
  description. The form area follows beneath it and overlaps the banner with
  a large rounded top edge, creating a light/dark theme-aware sheet. Keep the
  form centered and vertically padded, allow long forms to scroll, and place
  the copyright at the bottom. Do not squeeze the desktop illustration or
  introduce the public navigation/footer into this layout.
- **Shared typography and controls:** The form begins with a small uppercase,
  letter-spaced green eyebrow, bold “Welcome back.” / “Create your account.”
  heading with a green accent, and muted supporting copy. Session/error
  notices follow. Flux inputs/selects are full width with 48px input height
  and consistent vertical gaps; primary submit buttons are full width and
  48px high with a trailing arrow. Keep the shared light/dark theme toggle,
  focus/validation states, and the same spacing and color tokens as the
  application.
- **Login:** Email and password fields, show-password control, optional
  “Remember me,” “Forgot password?” link, passkey verification, and CAPTCHA
  only when configured. End with the primary “Log in” action and a centered
  “Don’t have an account? Sign up” link. Keep anti-bot fields invisible to
  people and preserve single-use challenge handling and double-submit
  prevention.
- **Registration:** Collect full name, optional configured username (two
  columns from small screens upward), email, country, password and
  confirmation. Show the live password-rules checklist below the password,
  optional referral code in a collapsible disclosure, and CAPTCHA only when
  configured. Present required terms/privacy/age consent inside a bordered
  “Required to continue” group; keep marketing consent separate in a dashed,
  clearly optional panel. Use a full-width “Create account” action followed
  by the returning-user login link. If signup is disabled, show the configured
  unavailable notice in place of the form.
- **Motion and behavior:** The visual showcase and backdrop are decorative,
  not live account data or a carousel. Preserve only the small interface
  transitions already present (for example the theme toggle and disclosure);
  do not add auth-page entrance or autoplay animation. Forms must remain usable
  without JavaScript; JavaScript assists CAPTCHA state, username normalization,
  password hints, and duplicate-submit protection but is not the security
  boundary. Keep reset-password, email-verification, and two-factor pages on
  this same auth shell.

### Authenticated page route catalog

`routes/app.php` is the canonical route map; check names and middleware before
linking. It includes:

- Dashboard; wallet; referrals; support.
- P2P orders and order detail; website marketplace/packages/projects,
  deliverables and custom website request; domains and checkout.
- Gift-card catalog/orders/detail and delivery/reveal/confirm/cancel actions.
- Notifications; marketplace orders; premium services/orders; gifting;
  saved listings; temporary numbers; proxy hub/order detail; top-ups;
  bill-payment hub; boost creation/orders/detail; messages/conversations.
- A small set of explicit `app.route-placeholder` routes (gaming, freelance,
  business packages/tools and generic order detail) that must remain visibly
  forthcoming rather than be represented as completed functionality.
- Deposit and withdrawal quotes, create/history/detail/status/manual proof and
  account management endpoints; observe validation, authorization and
  per-route throttles.

`routes/business.php` covers seller onboarding, identity verification,
dashboard, P2P orders/profile/ads, gift-card profile/offers/orders, store
profile, product create/edit/list, settings, customer orders/conversations/
reviews, wallet, plan, stories, payouts, and analytics. Seller order detail,
delivery and message routes are separately throttled.

## Public, seller, and staff page content inventory

Keep all page families present. Read the current views and page components for
their exact content/section order instead of substituting generic content.

- Public: Home, Services, each service category, Business, Business payouts,
  Pricing, Crypto P2P preview/how-it-works, Help, Safety, Status, Legal index/
  policy pages, public domains, public marketplace/listing/store/order pages,
  public P2P board/help, gift-card marketplace/help, and all error pages.
- Auth: login, register, forgot/reset, confirm password, email verification,
  two-factor, passkey enrollment/verification and account settings.
- Personal app: dashboard, wallet/deposits/withdrawals, orders/detail,
  notifications, messages/conversations, marketplace/saved, support, referrals,
  KYC, gifts, cards, P2P, numbers, proxies, top-ups, bill pay, premium, boost,
  websites/domains/projects and settings.
- Business app: seller onboarding, business dashboard, products/create/edit,
  orders/detail/delivery, conversations, reviews, analytics, stories,
  subscription/plan, settings/store profile, wallet/payouts, KYC, P2P ads/
  orders/merchant profile and gift-card offers/orders/profile.
- Staff: Filament admin panel and its resources for deposits, P2P merchants/
  orders, CMS pages/page sections and website projects; inspect all current
  `app/Filament` resources before claiming the list is exhaustive.

## Services, jobs, events, commands and schedule

Read all current files in these groups; the lists below indicate subsystem
boundaries, not permission to skip source inspection:

- `app/Services/Marketplace`: catalogue, checkout quoting/payment, wallet
  funds lifecycle, order state mapping and chat.
- `Wallet`, `Deposits`, `Withdrawals`, `Fx`: ledger posting/readers,
  quote/pricing, adapters/managers/contracts, settlement, risk, account
  validation, FX provider registry/sync and snapshots.
- `Providers`: shared credentials and adapters/contracts/data objects for
  payment, numbers, proxies, bills and domain registrars.
- Feature services: `Bills`, `Boost`, `Business`, `Captcha`, `GiftCards`,
  `Gifts`, `Identity`, `Login`, `Notifications`, `P2p`, `Premium`,
  `Proxies`, `Referrals`, `Registration`, `Settings`, `Support`, `Topups`,
  `Websites`, `Numbers`.
- Current adapter families include deposit gateways (Adyen, Braintree,
  Checkout.com, Coinbase Business, Flutterwave, MangoPay, manual bank
  transfer, PayPal, Paystack and Stripe), FX feeds (CurrencyLayer,
  ExchangeRate-API variants, Fixer, Frankfurter and Open Exchange Rates),
  domain registrars (Cloudflare, Dynadot, GoDaddy, NameSilo, Namecheap,
  OpenSRS, Porkbun, ResellerClub and Spaceship), Vtpass bills, PVAPins
  numbers, iProyal/local-sandbox proxies, and an SMM Panel V2 boost adapter.
  This is a source inventory, not a declaration that all adapters are enabled
  or approved. Confirm their contracts/configuration and provider policy.
- `app/Jobs`: bill order processing, boost submission, number activation
  provision/poll, and proxy provision/usage/termination. Check retry/backoff,
  uniqueness and failure behavior in each job.
- `app/Events`, `Listeners`, `Notifications`, `Observers`, `Policies`,
  `Rules`, and `Models/Concerns` contain cross-cutting state, audit and
  authorization behavior; inspect them with their callers.

Current custom command classes under `app/Console/Commands` include:

- Review/operations: approve/reject/inspect withdrawals, verify payout
  accounts, approve number offers, manage/inspect/test/publish/go-live/pause
  boost mappings, and select default providers.
- Provider health/configuration: check deposit gateway, boost providers,
  proxy config and proxy health.
- Reconciliation/lifecycle: reconcile deposits, release expired marketplace
  orders, expire P2P orders, release gift-card orders, process number
  activations, process proxy lifecycle.
- Catalog/usage synchronization: bill catalog, boost catalog/orders,
  PVAPins/numbers catalog, proxy usage, FX rates, geo datasets.
- Retention: prune FX snapshots, login attempts and registration attempts.

Find each command's exact `$signature`, options, authorization/audit logic and
description in its class; command names are not enough. `routes/console.php`
currently schedules:

- FX sync every 30 minutes, health every 15 minutes, daily FX pruning.
- Proxy usage and lifecycle every 5 minutes.
- Daily registration/login attempt pruning.
- Marketplace expiry every 5 minutes; P2P expiry every minute; gift-card
  expiry/release every 5 minutes.
- Boost order sync every minute and catalog sync daily.
- Number activation processing and bill order processing every minute.
- Deposit reconciliation every 5 minutes.

Preserve scheduler overlap/one-server locks and their configured durations.
Check the current source: schedules change independently of this guide.
FX refresh frequency must also respect the selected provider's licensed update
interval and quota; keep stale-rate state explicit and never silently use an
out-of-policy rate for a financial transaction.

## Configuration and seeds

- `config/greenland.php` centralizes product/service/site content, public
  header/footer, app-shell workspace navigation, wallet/referral behavior and
  service-page content. Check each relevant subsection, not just route code.
- Other domain config includes services, providers/secrets, payments/deposits,
  withdrawals, FX, geo, gift cards/gifting, numbers, proxies, P2P, top-ups,
  bill payments, domains, websites, marketplace, premium, registration/login,
  support assistant, Horizon/Pulse/queue, auth, mail, media and storage.
  Read the specific config and corresponding service before changing it.

### Baseline seed order and what it creates

`database/seeders/DatabaseSeeder.php` is the authoritative default seed order.
It calls these seeders in sequence:

| Seeder | Baseline data and operational meaning |
| --- | --- |
| `GeoSeeder` | Countries, states and cities loaded from the geo data files. It requires the configured geo manifest/files (prepare them with `geo:sync-files`); it preserves admin-controlled launch/risk switches on existing rows. |
| `CurrencySeeder` | 39 fiat currency records, symbols, precision and display settings, including USD and regional currencies. Currency metadata/display availability does not by itself enable checkout, deposits or withdrawals. |
| `GiftCardBrandSeeder` | 24 gift-card brands across retail, travel, prepaid, gaming and entertainment, with public-disk logo assets and redemption guidance. Missing required logo files make this seeder fail explicitly. |
| `WebsiteServiceCategorySeeder` | The `website-services` category, marked for Greenland staff/admin fulfillment; it is not an ordinary independent-seller category. |
| `P2pCryptoSeeder` | Crypto asset, network and asset/network reference rows from `seeders/data/p2p-crypto.php`. Production seeds networks, assets and pairs inactive; local/testing activates networks/assets and only verified pairs. This is reference data, not permission to trade or evidence of custody/escrow. |
| `SocialMediaPlatformSeeder` | Ten social-platform records and the root social-growth category. It explicitly does not seed purchasable boost services; those require the provider-catalog import/review flow. |
| `SellerPlanSeeder` | Starter, Professional and Business plans from `config/greenland.php`, including USD prices and feature limits. Default monthly prices are $10/$25/$60, commission is 10% for each plan, and both are environment-overridable; listing limits are 10/50/unlimited and story limits are 5/25/unlimited. Yearly prices are only seeded when configured. |
| `FxProviderSeeder` | Six FX-provider records/capabilities and environment-variable references for credential lookup. Frankfurter becomes default only if no FX default exists. Reference-rate transaction pricing starts disabled. |
| `NumberServiceSeeder` | The configured temporary-number service labels (WhatsApp, Telegram, Facebook, Instagram, Google and TikTok). This seeds service definitions, not provider inventory or actual phone-number availability. |
| `SettingSeeder` | Initial site identity, branding/theme, navigation/footer/SEO, security, currency/FX, fees/tax, payments/deposits, payouts, orders, sellers/KYC, service flags, catalog/reviews, notices, messaging/uploads, support, referrals, providers/operations and legal settings. Existing administrator values are retained on reseed; metadata/defaults are refreshed. |
| `PermissionSeeder` | The admin permission catalog and role defaults. Super Administrator receives all catalogued permissions; existing custom role permissions are not wholesale reset. |
| `AdminSeeder` | The first Super Administrator from `ADMIN_*` configuration only; the initial run requires `ADMIN_EMAIL` and `ADMIN_PASSWORD`. It validates the bootstrap password, sets `must_change_password`, never resets an existing admin password, and does not create a second admin if another already exists. |
| `RegistrationSettingSeeder` | Registration and legal acceptance controls: required CAPTCHA, form/attempt limits, disposable-email and MX checks, breached-password check, age confirmation, country policy and terms/privacy versions/URLs. |
| `ProviderCatalogSeeder` | Provider and capability registry rows, adapter class references, default capability choices and credential *environment-variable names*. Adapterless candidates remain disabled; secrets themselves are not seeded. |
| `KycLevelSeeder` | One active Level 1 marketplace identity-verification definition requiring identity document and selfie, labelled with provider `toden`, with manual fallback enabled. The provider label is not proof of a live/approved provider integration. |
| `PaymentGatewaySeeder` | Gateway records from `config/deposits.php`, in sandbox mode, with credential references where configured. Every newly created gateway is inactive; the separate payment/deposit master switches are also off by default. |
| `RegistrationBlockSeeder` | A starter denylist of disposable email domains, inserted without overwriting existing admin-edited rows. |
| `FaqSeeder` | Sixteen published English FAQ answers covering onboarding, orders, payments, selling, safety, service restrictions, crypto P2P and support. The answers explicitly avoid promising escrow and say crypto P2P is not available. |
| `PageSeeder` | Published CMS page/section records from `config/greenland.php`, including home, business, crypto preview, safety, services and configured service-category pages. |
| `PolicySeeder` | Published Terms, Privacy, Cookie, Acceptable Use, Marketplace/Order/Refund, Seller Terms, and Payments/Currency/Payouts policies with their acceptance requirements. |

### Important initial gates and interpretation

The seed definitions describe a deliberately cautious starting configuration:

- Registration is enabled, email verification is required, the default country
  is NG, the default display/accounting/FX base currency is USD, and the
  minimum age is 18. Registration CAPTCHA is required; the configured
  anti-abuse limits and starter disposable-domain blocklist also apply.
- Seller publishing requires KYC and an active plan; new listings require
  review. Two-factor authentication is offered, required for sellers by
  setting, and required for admins by a locked setting.
- The marketplace listings, digital products, authorized subscriptions and
  website templates flags start enabled. Website-building service,
  social engagement, temporary numbers, proxies, eSIM/data, top-ups, gifts,
  domains and freelance flags start disabled; providers/catalog imports and
  local eligibility still determine what can actually be sold.
- Checkout, wallet, deposits and withdrawals start disabled, while payment
  sandbox mode is enabled. Every newly seeded gateway is inactive.
  Order-protection/hold behavior starts disabled, the mechanism is `none`,
  escrow wording is disallowed, and the legal setting for escrow language is
  false. Do not equate an order record or wallet display with escrow.
- Stored FX reference rates are not enabled to price live transactions.
  Provider-synced catalog auto-publishing is locked off, so an imported
  product is not automatically public.
- P2P and crypto P2P feature/trading switches start off. Reference assets and
  demo UI do not make real trading available.
- The local FAQ assistant is enabled, but the external/AI support setting is
  off and the assistant cannot release funds or change verification outcomes.
  In-app/email notifications are enabled by default; SMS is off.

The baseline `DatabaseSeeder` does **not** call every seeder in the folder.
`MarketplaceCategorySeeder`, `NumberProviderSeeder`,
`LocalProxySandboxSeeder`, `GiftCatalogSeeder` and `PremiumCatalogSeeder` are
separate seeders; gift-card product/option data in
`seeders/data/gifts.php` and subscription products in
`seeders/data/premium.php` are therefore not implied by the baseline call
list. The `Demo/*` seeders (sample users/listings, demo P2P/gift-card
orders/packages and notifications) are also not called by `DatabaseSeeder`.
Only run those explicitly in an appropriate environment, and never describe
their sample records as live customers, providers, inventory or transactions.

Most baseline seeders are idempotent and preserve administrator-controlled
values, but their exact update rules differ. The database contents may also
differ from these source definitions if migrations/seeders have not been run
or operators have changed settings. This reference describes seeder behavior;
it does not assert the current live database contents, and documenting it does
not authorize running `db:seed`.

- `database/data/geo` contains country/state/city source files; it is data, not
  application logic. Do not enumerate or inline these large datasets in a
  prompt.
- Never put actual secret values in documentation, tests, logs, or generated
  artifacts. Refer to environment/config keys by name only.

## File-by-file completeness procedure

Before asserting that the platform is fully documented or reproduced, create
an internal inventory from the present tree, including all files (not merely
PHP files) under:

1. `app/**` — explain each PHP class by responsibility, dependencies and
   callers; group only truly mechanical siblings while keeping each filename
   accounted for.
2. `database/migrations/**`, `database/seeders/**`, factories and relevant
   `database/data/**` — document every schema change, seed order, key values
   and fixtures.
3. `resources/views/**`, `resources/css/**`, `resources/js/**` — map each view
   to route/layout/component/Livewire class and explain interactions,
   responsive behavior, content source and motion.
4. `routes/**`, `config/**`, `bootstrap/**` — map middleware, names, throttles,
   settings, providers, schedules and runtime wiring.
5. Tests, build/dependency manifests, Vite config, and app-specific
   `docs/**` — explain relevant behavior coverage and how to verify it.

For each source file use this compact record:

`path | purpose | invoked/used by | persistent data or interface | related tests`

Cross-check every checklist entry against the actual tree. Exclude only
generated caches/build artifacts, dependencies, secrets and bulk data blobs;
name the exclusion category and do not claim those files were individually
read. `public/build` is generated output; the source of truth is the Blade/CSS/
JS and build configuration. In `database/data`, record dataset format and
loader, not every geographic row.

## Delivery and verification

For every requested implementation, deliver working code and preserve the
platform's real behavior. Before final response:

- Confirm all required public/personal/business/staff routes still resolve and
  navigation has no accidental dead links.
- Confirm every new/changed form has server-side validation, authorization,
  failure messages and loading/success behavior.
- Confirm financial and fulfillment changes have correct transactional,
  idempotent and transition behavior; test important failure and retry cases.
- Run focused Pest tests for changed behavior. Run `vendor/bin/pint --dirty
  --format agent` after editing PHP, and use existing static/build scripts as
  relevant (`composer run types:check`, `npm run build`, or repository CI
  scripts).
- For UI changes, compare browser output at desktop and mobile widths, in light
  and dark themes, with keyboard/focus use and reduced motion. Check logs and
  page errors. A build passing alone does not establish visual fidelity.
- Report exactly what changed, what was tested and what remains unverified.
  Flag conflicts between the blueprint, current source, and runtime UI rather
  than claiming “exact” reproduction without evidence.

## Primary files to inspect first

- Architecture/schema orientation: `docs/AI_CONTEXT.md`.
- Blueprint: `docs/Greenland_Platform_Blueprint_Final.docx`.
- Dependency versions: `composer.json`, `package.json`.
- Brand tokens and motion: `resources/css/app.css`,
  `app/Support/ThemeCss.php`, `app/Support/SiteHead.php`.
- Public routes/header/footer: `routes/public.php`,
  `config/greenland.php`, `app/Support/Navigation/PublicNavigation.php`,
  `resources/views/layouts/public.blade.php`,
  `resources/views/components/public-header.blade.php`,
  `resources/views/components/public-footer.blade.php`.
- App shell/navigation: `routes/app.php`, `routes/business.php`,
  `app/Support/Navigation/AppShellNavigation.php`,
  `resources/views/layouts/app/header.blade.php`, the Livewire app-sidebar
  component and `resources/views/components/⚡app-sidebar.blade.php`.
- Homepage content/motion: `app/View/Components/Home`,
  `app/Support/Cms`, `resources/views/components/home`,
  `resources/views/components/cms/page-sections.blade.php`.
- Schema: every migration in `database/migrations`, then matching
  `app/Models`, `app/Enums`, `database/seeders`, and feature tests.
- Background work: `app/Console/Commands`, `app/Jobs`,
  `routes/console.php`.
- CI/test configuration: `phpunit.xml`, `pint.json`, `phpstan.neon`,
  `vite.config.js`, `tests/Pest.php`, `tests/TestCase.php`.
