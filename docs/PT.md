# GREENLAND — COMPLETE PLATFORM DEVELOPMENT MASTER PROMPT
## Product Specification, Service Provider Architecture, UI/UX Design, Backend Engineering and Full Implementation Guide

---

# 1. ROLE AND PRIMARY OBJECTIVE

Act as a senior full-stack Laravel engineer, software architect, product designer, database architect, fintech systems engineer, API integration specialist, cybersecurity engineer and technical project manager.

Your responsibility is to design, develop and implement **Greenland**, a premium, multi-service digital-commerce and marketplace platform.

You are not building a simple e-commerce website, a basic multi-vendor marketplace, or a static dashboard template.

You are building a complete digital platform that brings together multiple independent digital services, external service providers, independent merchants, customers, payment systems, financial operations, messaging, order management, verification, customer support and administrative operations under one unified system.

The final platform must have:

- A professional public-facing website.
- A customer dashboard.
- A separate seller/business workspace.
- A complete service catalog.
- A provider integration and management system.
- A unified order and fulfillment system.
- Payment gateways and financial infrastructure.
- Customer and seller wallets where legally and operationally supported.
- Seller subscriptions and verification.
- Real-time messaging and notifications.
- A comprehensive administrator panel.
- CMS and website customization.
- Reporting, monitoring, security and operational tools.

**The objective is to build the actual working platform, not merely create attractive frontend pages.**

Every feature must have a clear purpose, proper data structure, user workflow, backend logic, authorization, validation, error handling and administrative controls.

# 2. UNDERSTANDING THE GREENLAND BUSINESS MODEL

Greenland is a multi-service digital-commerce platform.

It connects customers who need digital services with three different fulfillment sources:

### A. Greenland-integrated service providers

These are external companies that provide APIs for digital services.

Greenland connects to their APIs through a centralized provider integration system.

Examples include:

- Social media marketing providers.
- Temporary phone number providers.
- Mobile airtime and data providers.
- eSIM providers.
- Proxy providers.
- Digital gift card distributors.
- Domain registrars.
- Email delivery providers.
- SMS providers.
- Identity verification providers.
- Payment gateways.
- Foreign exchange providers.

Customers purchase services through Greenland, while the appropriate external provider processes the request.

### B. Independent marketplace sellers

These are merchants who register on Greenland, complete the required verification, subscribe to a seller plan and obtain permission to publish products or services.

They manage their own:

- Storefronts.
- Listings.
- Product pricing.
- Customer orders.
- Fulfillment.
- Customer conversations.
- Reviews.
- Promotions.
- Earnings.
- Payout requests.
- Analytics.

Greenland manages their eligibility, subscriptions, commissions, order records, moderation and platform rules.

### C. Greenland-administered services

Some services are created and fulfilled directly by Greenland's staff.

The most important example is custom website development.

Customers purchase an available website package, submit project requirements and communicate with the assigned Greenland team.

Do not automatically convert these services into independent seller listings.

### Core operating principle

Every service must explicitly identify its fulfillment method:

1. `provider_fulfilled` — External API provider.
2. `seller_fulfilled` — Independent marketplace merchant.
3. `staff_fulfilled` — Greenland administration and staff.

Use the existing repository's canonical enums and database values if they already exist.

Do not introduce duplicate fulfillment architectures.

# 3. DEVELOPMENT APPROACH AND SOURCE OF TRUTH

Before implementation, inspect the entire available project.

If starting with an empty repository, establish the application architecture from this specification and blueprint.

If working with an existing Laravel repository, inspect its actual implementation before modifying anything.

Read:

- `composer.json`
- `package.json`
- Existing Laravel configuration.
- Database migrations.
- Models and relationships.
- Enums.
- Controllers.
- Livewire components.
- Blade templates.
- Services and provider adapters.
- Jobs and scheduled commands.
- Policies and middleware.
- Filament resources.
- Seeders.
- Tests.
- Existing documentation.

The uploaded PDF, **Greenland_Platform_Blueprint_Final.pdf**, is the main product and visual reference.

The existing implementation prompt is the supplementary technical reference.

When working from an existing repository:

- Preserve working functionality.
- Reuse existing models and services.
- Do not create duplicate database tables.
- Do not replace existing working integrations without justification.
- Do not rename existing routes unnecessarily.
- Do not silently remove features.
- Verify all migrations before making schema changes.

When working from scratch:

- Establish a modular Laravel architecture.
- Define domain boundaries before implementation.
- Build shared foundations before individual service integrations.
- Document database relationships.
- Create reusable components and provider contracts.
- Keep the architecture extensible.

Do not invent provider approval, API access, country coverage or commercial permissions.

# 4. TECHNOLOGY STACK

Use the following preferred architecture, adapting versions to the actual project environment.

| Layer | Technology |
|---|---|
| Backend | Laravel |
| Frontend | Blade |
| Reactive components | Livewire |
| Frontend interactions | Alpine.js |
| Styling | Tailwind CSS |
| UI administration | Filament |
| Database | MySQL or PostgreSQL |
| Queue processing | Redis and Laravel Horizon |
| Real-time communication | Laravel Reverb |
| Search | Meilisearch or Typesense |
| File storage | S3-compatible storage |
| Authentication | Laravel Fortify |
| API authentication | Laravel Sanctum |
| Permissions | Spatie Laravel Permission |
| Activity tracking | Spatie Activitylog |
| Testing | Pest |
| Code formatting | Laravel Pint |
| Static analysis | Larastan |

Prefer a modular monolith rather than prematurely splitting the platform into microservices.

Organize application domains so that providers, financial operations, orders, sellers, messaging and service-specific functionality remain independently maintainable.

# 5. COMPLETE SERVICE DIRECTORY

The following are the main service categories Greenland must support.

Each category must have its own service logic, catalog structure, provider configuration, customer interface, order workflow and administration capabilities.

A category may use an external provider, an independent seller or Greenland staff depending on the service.

## 5.1 Social Media Marketing and Engagement

Allow customers to purchase approved social media marketing and engagement services.

Supported platform categories may include:

- Instagram.
- Facebook.
- TikTok.
- YouTube.
- Telegram.
- X (Twitter).
- LinkedIn.
- Pinterest.
- Reddit.

Service examples:

- Followers.
- Likes.
- Views.
- Comments.
- Shares.
- Subscribers.
- Channel members.
- Other approved engagement services.

Required functionality:

- Social platform catalog.
- Service categories and subcategories.
- Provider service mapping.
- Provider pricing and cost snapshots.
- Customer-facing service pricing.
- Minimum and maximum order quantities.
- Delivery estimates.
- Refill and cancellation eligibility.
- Service quality information.
- Target URL or username validation.
- Order creation and provider submission.
- Provider order references.
- Progress tracking and status synchronization.
- Refund and failure handling.
- Provider performance monitoring.

Never request customers' social media passwords.

Only integrate services that comply with the relevant platform rules, provider terms and applicable laws.

## 5.2 Temporary Phone Numbers and SMS Verification

Allow customers to purchase temporary phone numbers for legitimate verification, testing and permitted communications.

Supported service examples:

- WhatsApp.
- Telegram.
- Facebook.
- Instagram.
- Google.
- TikTok.
- Other supported applications.

Required functionality:

- Country selection.
- Country flags.
- Available number services.
- Provider selection.
- Number availability.
- Pricing.
- Activation expiry.
- Rental duration.
- SMS delivery.
- Verification code display.
- Activation status.
- Number replacement where supported.
- Cancellation.
- Refund eligibility.
- Activation history.
- Abuse reporting.
- Provider polling and event tracking.

Support different provider capabilities, including:

- One-time SMS activation.
- Temporary number rental.
- Long-duration rentals.
- Multiple SMS delivery where supported.

Never promise a number or activation before confirming actual provider availability.

Protect phone numbers and verification messages from unauthorized access.

## 5.3 Mobile Airtime and Data Top-Ups

Allow customers to purchase mobile airtime and data bundles.

Support:

- International mobile top-ups.
- Local airtime.
- Data bundles.
- Country-specific operators.
- Operator-specific products.
- Fixed and variable denominations where supported.

Required functionality:

- Country selection.
- Mobile operator detection or selection.
- Phone number input.
- Number validation.
- Product and bundle selection.
- Provider price quotation.
- Customer price calculation.
- Order submission.
- Provider transaction reference.
- Delivery status.
- Retry and failure handling.
- Refund processing.
- Purchase history.

The system must validate the recipient number and operator before submitting a transaction.

## 5.4 Bill Payments

Create a complete bill-payment system.

Supported bill categories should include:

- Electricity.
- Television subscriptions.
- Internet subscriptions.
- Water bills.
- Education payments.
- Utility payments.
- Other approved bill categories.

Each bill provider may support different countries, operators, products and validation requirements.

Required functionality:

- Country selection.
- Bill category selection.
- Provider selection.
- Product catalog.
- Customer/account number.
- Meter or smartcard number where applicable.
- Customer validation.
- Amount selection.
- Available payment options.
- Price quotation.
- Service charges.
- Transaction confirmation.
- Provider submission.
- Token or receipt delivery.
- Transaction tracking.
- Refund and reconciliation.

Support fixed-price products and variable-amount products.

Do not assume that every bill provider supports every category.

Build the system so new bill-payment providers can be added without rewriting the entire bill-payment module.

## 5.5 eSIM and Mobile Data Services

Allow customers to purchase supported eSIM packages and international connectivity products.

Required functionality:

- Destination country.
- Regional packages.
- Global packages.
- Data allowance.
- Validity period.
- Supported networks.
- Device compatibility information.
- Price comparison.
- Purchase and fulfillment.
- QR code or activation details.
- Installation instructions.
- Delivery history.
- Refund conditions.

Keep activation credentials private and protect them against unauthorized access.

## 5.6 Proxy Services

Create a dedicated proxy marketplace and provider fulfillment system.

Support:

- Residential proxies.
- Mobile proxies.
- Datacenter proxies.
- Static ISP proxies.
- Rotating proxies.
- Sticky sessions.

Required product information:

- Country.
- Region.
- IP type.
- Protocol.
- Rotation type.
- Bandwidth.
- Session limits.
- Duration.
- Concurrent connections.
- Pricing.
- Usage allowance.

Required backend functionality:

- Provider catalog synchronization.
- Product mapping.
- Provider cost snapshots.
- Customer quotations.
- Proxy provisioning.
- Credential delivery.
- Encrypted credential storage.
- Credential reveal auditing.
- Usage tracking.
- Expiration.
- Renewal.
- Termination.
- Refunds.
- Abuse reporting.

Do not expose proxy credentials through ordinary logs or public APIs.

## 5.7 Digital Gifts

Create a digital gifting service that allows customers to purchase gifts for recipients.

Examples include:

- Flowers.
- Gift boxes.
- Digital gifts.
- Special occasion gifts.
- Other supported gift products.

Required functionality:

- Gift catalog.
- Gift categories.
- Product images.
- Recipient information.
- Recipient country and address where required.
- Delivery options.
- Delivery date where supported.
- Personal message.
- Price quotation.
- Gift order creation.
- Provider fulfillment.
- Delivery tracking.
- Delivery confirmation.
- Cancellation and refund handling.

Protect recipient information and implement appropriate retention policies.

## 5.8 Gift Card Marketplace

Support two different gift card business models:

**Provider-distributed gift cards**

Greenland purchases or distributes gift cards through approved external providers.

**Independent merchant gift cards**

Verified sellers publish gift card offers and manage their own customer orders.

Supported gift card categories may include:

- Retail.
- Gaming.
- Entertainment.
- Travel.
- Prepaid cards.
- Digital vouchers.

Required functionality:

- Gift card brands.
- Categories.
- Country restrictions.
- Currency.
- Denominations.
- Seller offers.
- Provider offers.
- Buy and sell workflows where approved.
- Order management.
- Confidential gift card delivery.
- Secure reveal functionality.
- Buyer confirmation.
- Expiration.
- Disputes.
- Refunds.
- Seller reviews.

Never expose gift card codes before the authorized reveal process.

## 5.9 Premium Digital Subscriptions

Allow customers to purchase legitimate digital subscriptions.

Examples:

- Telegram Premium.
- Snapchat+.
- VPN subscriptions.
- Other authorized premium services.

Required functionality:

- Subscription categories.
- Available plans.
- Duration.
- Region eligibility.
- Pricing.
- Recipient requirements.
- Provider fulfillment mapping.
- Delivery instructions.
- Activation status.
- Expiration tracking.
- Renewal information.
- Refund rules.

Only offer products for which Greenland has valid distribution or resale authorization.

Never request customers' private account passwords.

## 5.10 Domain Registration and Management

Create a domain marketplace where customers can search, register and manage domains through approved registrar integrations.

Required functionality:

- Domain availability search.
- Multiple extensions.
- Domain pricing.
- Registration period.
- Renewal pricing.
- Registration.
- Transfers where supported.
- Renewal.
- DNS management where supported.
- Domain ownership information.
- Expiration reminders.
- Order history.
- Registrar integration.
- Failed registration handling.
- Refund and reconciliation.

Supported registrar candidates must be configurable rather than hard-coded into the domain workflow.

## 5.11 Website Templates and Custom Website Development

Provide two separate website services.

**A. Ready-made website templates**

Customers browse available website templates and purchase authorized products.

**B. Custom website development**

Greenland creates website packages and fulfills customer projects through its own staff.

Required functionality:

- Website packages.
- Package pricing.
- Included features.
- Delivery estimates.
- Revision allowances.
- Technology options.
- Customer project brief.
- File uploads.
- Staff assignment.
- Project milestones.
- Project messaging.
- Staging previews.
- Revision requests.
- Deliverables.
- Deployment tracking.
- Final handover.

Do not combine staff-fulfilled website projects with the independent freelancer marketplace.

## 5.12 Freelance Marketplace

Create a separate marketplace for eligible independent freelancers.

Support:

- Freelancer profiles.
- Service listings.
- Portfolio.
- Pricing.
- Extras.
- Proposals.
- Customer requirements.
- Projects.
- Milestones.
- Deliverables.
- Revisions.
- Messages.
- Reviews.
- Disputes.

Freelance orders must reuse the platform's shared order, payment and messaging infrastructure wherever possible.

## 5.13 Peer-to-Peer Crypto Marketplace

Provide a controlled P2P architecture for future approved trading functionality.

Potential features:

- Supported assets.
- Networks.
- Merchant profiles.
- Buy and sell advertisements.
- Price quotations.
- Quantity limits.
- Available and reserved quantities.
- Order rooms.
- Messaging.
- Expiration.
- Disputes.
- Transaction history.

Keep real-money crypto trading, custody and settlement disabled until the business has the required legal, regulatory and provider approvals.

A demonstration interface is not evidence of a live exchange.

---

# 6. SERVICE PROVIDER INTEGRATION SYSTEM

This is one of the most important parts of Greenland.

Greenland must not depend on one external service provider for every service.

Build a centralized, extensible **Provider Management System** that allows administrators to connect, configure, test, enable, disable, compare and manage multiple providers independently.

## 6.1 Provider Registry

Every provider must have a centralized record.

Suggested information:

- Provider name.
- Provider slug.
- Provider type.
- Description.
- Website.
- Documentation URL.
- Supported service categories.
- Supported countries.
- Supported currencies.
- API base URL.
- API adapter.
- Credential references.
- Environment.
- Connection status.
- Health status.
- Priority.
- Default provider status.
- Supported capabilities.
- Last successful request.
- Last failed request.
- Average response time.
- Failure rate.
- Rate limits.
- Pricing information.
- Administrative notes.
- Activation status.

Use the existing provider registry and database structures if present.

## 6.2 Multiple Providers Per Service

A single service category must support multiple providers.

For example, the temporary-number category may have five connected providers.

The administrator should be able to:

- Enable or disable each provider.
- Select a default provider.
- Change provider priority.
- Assign service mappings.
- Configure supported countries.
- Compare provider costs.
- Test API connections.
- Review provider health.
- View transaction history.
- Inspect provider failures.
- Configure fallback policies.

Provider selection must consider actual capabilities, service mapping, country coverage, price, availability and operational policy.

Never automatically send a transaction to a second provider when the first provider's result is ambiguous.

## 6.3 Provider Adapter Architecture

Create a common provider integration contract.

Each adapter should implement the capabilities it actually supports, such as:

- Authentication.
- Connection testing.
- Catalog retrieval.
- Service synchronization.
- Price quotation.
- Availability checks.
- Order creation.
- Order status retrieval.
- Cancellation.
- Refund requests.
- Usage retrieval.
- Webhook processing.

Use typed request and response objects.

Normalize provider responses into Greenland's internal data structures.

Each adapter must support:

- Timeouts.
- Safe retries.
- Idempotency.
- Error normalization.
- Structured logging.
- Credential protection.
- Health monitoring.
- Sandbox mode where available.
- Webhook verification where supported.

Do not put provider-specific API calls directly inside controllers or Livewire components.

## 6.4 Provider Catalog and Mapping

Provider products must be mapped to Greenland's internal service catalog.

For example:

Greenland service:
Instagram Followers

External provider service:
Provider A — Service ID 102

External provider service:
Provider B — Service ID 245

Greenland must maintain its own service definition and map external services to it.

The mapping must include:

- Greenland service.
- Provider.
- External service ID.
- Provider cost.
- Cost currency.
- Minimum quantity.
- Maximum quantity.
- Delivery estimate.
- Provider capabilities.
- Availability.
- Approval status.
- Last synchronization.
- Price snapshot.

Imported products must not become publicly available automatically.

Require administrative review before publishing new provider-synchronized services.

## 6.5 Provider Pricing and Profit Calculation

The system must distinguish:

1. Provider purchase cost.
2. Greenland's configured markup.
3. Platform fees.
4. Customer selling price.
5. Currency conversion.
6. Final customer charge.

Example:

A provider charges Greenland $5.

Greenland configures a $2 markup.

The customer price is $7 before any separately applicable fees or taxes.

The system must retain the original provider cost snapshot and the customer quotation used for the transaction.

Never recalculate an existing order using a newly synchronized provider price.

## 6.6 Provider Failure and Fallback

Create a safe failure-management system.

Handle:

- Connection timeout.
- Invalid credentials.
- Insufficient provider balance.
- Unsupported country.
- Product unavailable.
- Invalid recipient.
- Provider maintenance.
- Rate-limit errors.
- Duplicate requests.
- Pending provider response.
- Failed fulfillment.
- Unknown transaction outcome.

Store provider attempts and their results.

Use retry policies appropriate to each provider operation.

Never blindly repeat a transaction that may already have been processed.

---

# 7. PROVIDER DIRECTORY AND INTEGRATION CANDIDATES

Use the following provider directory as a research and integration shortlist.

These are potential providers, not guaranteed approved integrations.

Check official documentation, commercial eligibility, API access, supported countries, pricing and terms before implementation.

## 7.1 Payments and Financial Services

- Stripe Connect — https://docs.stripe.com/connect
- Paystack — https://paystack.com/docs/
- Flutterwave — https://developer.flutterwave.com/
- Adyen for Platforms — https://docs.adyen.com/platforms/
- MANGOPAY — https://docs.mangopay.com/
- Checkout.com — https://www.checkout.com/docs
- PayPal — https://developer.paypal.com/
- Braintree — https://developer.paypal.com/braintree/docs/
- DPO Pay — https://dpogroup.com/
- Interswitch — https://developer.interswitchgroup.com/
- Monnify — https://developers.monnify.com/
- Nomba — https://developer.nomba.com/
- Wise Platform — https://docs.wise.com/
- Airwallex — https://www.airwallex.com/docs
- Rapyd — https://docs.rapyd.net/

## 7.2 Identity Verification and KYC

- Toden — https://docs.toden.co/api-reference/overview
- Persona — https://withpersona.com/
- Sumsub — https://sumsub.com/
- Veriff — https://www.veriff.com/
- Entrust — https://www.entrust.com/
- Stripe Identity — https://stripe.com/identity
- Smile ID — https://usesmileid.com/

## 7.3 Temporary Numbers, SMS and Communications

- Twilio Verify — https://www.twilio.com/docs/verify
- Vonage — https://www.vonage.com/communications-apis/
- Sinch — https://developers.sinch.com/
- Infobip — https://www.infobip.com/docs
- Bird — https://docs.bird.com/
- Telnyx — https://developers.telnyx.com/
- Plivo — https://www.plivo.com/docs/
- PVAPins — https://pvapins.com/
- GrizzlySMS — https://grizzlysms.com/docs/openapi
- 5SIM — https://5sim.net/faq/api-information/how-to-find-api-key

## 7.4 Social Media Marketing Providers and APIs

Provider candidates:

- SMMKings — https://smmkings.com/smm-panel-api
- BulkFollows — https://bulkfollows.com/
- JustAnotherPanel — https://www.justanotherpanel.live/api
- PanelFollows — https://panelfollows.com/en/smm-panel-api
- SMM Panel Nigeria — https://www.smmpanel.ng/api-docs
- SMMFor — https://smmfor.com/docs
- BazaarX — https://bazaarx.io/
- PVAPins — https://pvapins.com/

Official social marketing APIs to evaluate for authorized marketing workflows:

- Meta Marketing API — https://developers.facebook.com/documentation/ads-commerce/marketing-api
- TikTok Business API — https://business-api.tiktok.com/portal/docs
- LinkedIn Marketing APIs — https://learn.microsoft.com/en-us/linkedin/marketing/
- Google Ads API — https://developers.google.com/google-ads/api/docs/start
- X Ads API — https://docs.x.com/x-ads-api/introduction
- Pinterest API — https://developers.pinterest.com/
- Reddit Ads API — https://ads-api.reddit.com/docs/

Do not treat a marketing API as permission to sell artificial engagement or violate platform rules.

## 7.5 Mobile Airtime, Data and eSIM

- Reloadly — https://www.reloadly.com/
- Ding — https://www.ding.com/
- DT One — https://www.dtone.com/
- Telnyx eSIM — https://telnyx.com/products/esim
- 1GLOBAL — https://www.1global.com/
- eSIM Go — https://esim-go.com/
- Airalo — https://www.airalo.com/

## 7.6 Bill Payments

Evaluate:

- VTpass — https://www.vtpass.com/
- Reloadly — https://www.reloadly.com/
- DT One — https://www.dtone.com/
- Flutterwave — https://developer.flutterwave.com/
- Paystack — https://paystack.com/docs/
- Monnify — https://developers.monnify.com/

Create country-specific bill provider adapters and product mappings.

## 7.7 Proxy Providers

- Oxylabs — https://oxylabs.io/
- Bright Data — https://brightdata.com/
- Decodo — https://decodo.com/
- SOAX — https://soax.com/
- IPRoyal — https://iproyal.com/
- NetNut — https://netnut.io/
- Webshare — https://www.webshare.io/

## 7.8 Digital Gifts and Gift Cards

- Reloadly — https://www.reloadly.com/
- Tillo — https://www.tillo.com/
- Tremendous — https://www.tremendous.com/
- Blackhawk Network — https://blackhawknetwork.com/
- GoGift — https://www.gogift.io/
- Interflora — https://www.interflora.com/
- Flowwow — https://flowwow.com/
- 1-800-Flowers — https://www.1800flowers.com/
- GiftBasketsOverseas — https://www.giftbasketsoverseas.com/
- Ferns N Petals — https://www.fnp.com/

Verify the exact gift card or product SKU, resale rights and redemption method.

## 7.9 Domain Registrars and Website Infrastructure

- Openprovider — https://developer.openprovider.com/
- ResellerClub — https://developer.resellerclub.com/
- Cloudflare Registrar — https://developers.cloudflare.com/registrar/registrar-api/
- Namecheap — https://www.namecheap.com/support/api/intro/
- eNom — https://www.enom.com/api/
- Dynadot — https://www.dynadot.com/domain/api
- GoDaddy — https://developer.godaddy.com/
- NameSilo — https://www.namesilo.com/api-reference
- Porkbun — https://porkbun.com/api/json/v3/documentation
- Vercel — https://vercel.com/docs
- Netlify — https://docs.netlify.com/
- Laravel Forge — https://forge.laravel.com/

## 7.10 Email Providers

- Postmark — https://postmarkapp.com/developer/api/email-api
- Amazon SES — https://docs.aws.amazon.com/ses/
- Resend — https://resend.com/docs
- Mailgun — https://documentation.mailgun.com/
- SendGrid — https://www.twilio.com/docs/sendgrid

## 7.11 AI and Customer Support

- OpenAI API — https://platform.openai.com/docs/overview
- Anthropic API — https://docs.anthropic.com/
- Google Gemini — https://ai.google.dev/gemini-api/docs
- Intercom — https://developers.intercom.com/
- Zendesk — https://developer.zendesk.com/
- Crisp — https://docs.crisp.chat/
- Freshdesk — https://developers.freshdesk.com/

## 7.12 Foreign Exchange Providers

- Frankfurter — https://frankfurter.dev/
- ExchangeRate-API — https://www.exchangerate-api.com/
- Open Exchange Rates — https://openexchangerates.org/
- Fixer — https://fixer.io/
- CurrencyLayer — https://currencylayer.com/
- CurrencyAPI — https://currencyapi.com/
- CurrencyFreaks — https://currencyfreaks.com/
- fastFOREX — https://www.fastforex.io/
- Abstract API — https://www.abstractapi.com/api/exchange-rate-api
- Alpha Vantage — https://www.alphavantage.co/documentation/
- ECB Data Portal — https://data.ecb.europa.eu/
- IMF Data — https://www.imf.org/en/Data

## 7.13 Hosting, Security and Monitoring

- Cloudflare — https://developers.cloudflare.com/
- AWS — https://aws.amazon.com/
- Google Cloud — https://cloud.google.com/
- DigitalOcean — https://www.digitalocean.com/
- Sentry — https://docs.sentry.io/platforms/php/guides/laravel/
- Grafana — https://grafana.com/docs/
- Datadog — https://docs.datadoghq.com/
- Better Stack — https://betterstack.com/docs/
- Bugsnag — https://docs.bugsnag.com/platforms/php/laravel/
- Tailscale — https://tailscale.com/kb/

---

# 8. CUSTOMER EXPERIENCE AND PUBLIC WEBSITE

Build a premium, modern, trustworthy public website.

The public website must explain Greenland's services and make it easy for visitors to find products, compare offers, understand pricing and create accounts.

Required pages:

1. Homepage.
2. Services directory.
3. Individual service category pages.
4. Marketplace.
5. Gift cards.
6. Business information.
7. Seller pricing.
8. Payout information.
9. Help center.
10. Safety center.
11. Platform status.
12. About.
13. Contact.
14. Legal pages.
15. Terms and conditions.
16. Privacy policy.
17. Cookie policy.
18. Acceptable use policy.
19. Seller terms.

The homepage should contain:

- Premium hero section.
- Clear headline and description.
- Primary and secondary calls to action.
- Service category showcase.
- Featured products.
- Verified merchants.
- Trust and safety information.
- How Greenland works.
- Seller benefits.
- Seller subscription plans.
- Frequently asked questions.
- Support call to action.
- Comprehensive footer.

Use the CMS for editable sections, content, images, ordering, visibility and navigation where supported.

# 9. CUSTOMER DASHBOARD

Create a complete personal workspace for customers.

Required sections:

- Overview.
- Wallet.
- Deposits.
- Withdrawals.
- Orders.
- Marketplace.
- Saved products.
- Gift cards.
- Digital gifts.
- Premium subscriptions.
- Temporary numbers.
- Proxy services.
- Airtime and data.
- Bill payments.
- eSIM.
- Social media services.
- Domains.
- Websites.
- Freelance.
- P2P.
- Messages.
- Notifications.
- Referrals.
- Support.
- KYC.
- Profile.
- Security.
- Settings.

### Dashboard overview

Display:

- Personalized greeting.
- Account verification status.
- Wallet summary.
- Balance show/hide.
- Quick actions.
- Recent orders.
- Recent transactions.
- Notifications.
- Seller stories.
- Featured merchants.
- Recommended services.
- Service categories.
- Important announcements.

All account values must be retrieved from the authenticated user's records.

Never hard-code real-looking balances, identities or transactions.

# 10. SELLER AND BUSINESS WORKSPACE

The business workspace must be separate from the personal customer workspace.

Customers should not automatically receive seller permissions simply because they have a customer account.

Seller onboarding should include:

1. Business registration.
2. Profile information.
3. Identity verification.
4. Required business verification.
5. Seller plan selection.
6. Subscription payment where enabled.
7. Administrative review where required.
8. Seller activation.

### Seller dashboard

Include:

- Available earnings.
- Pending earnings.
- Reserved amounts where a supported mechanism exists.
- Payout status.
- Active listings.
- Orders requiring action.
- Store status.
- Seller plan.
- Usage limits.
- Analytics.
- Recent orders.
- Top-performing products.

### Seller navigation

**Business home**
- Overview.
- Products.
- P2P offers.
- Gift card offers.

**Fulfillment**
- Customer orders.
- Gift card orders.
- Customer messages.
- Reviews.

**Earnings and growth**
- Business wallet.
- Payouts.
- Seller plan.
- Analytics.
- Stories and promotions.

**Business settings**
- Store profile.
- Merchant profiles.
- Business settings.

### Seller functionality

Allow authorized sellers to:

- Create products.
- Upload product images.
- Set prices.
- Manage stock.
- Configure delivery.
- Edit listings.
- Submit listings for review.
- Manage customer orders.
- Communicate with buyers.
- Submit delivery evidence.
- Handle revision requests.
- View reviews.
- Publish stories.
- View analytics.
- Manage subscription.
- Request payouts.

Enforce plan limits and KYC restrictions on the server, not just in the interface.

# 11. SELLER SUBSCRIPTION SYSTEM

Create configurable monthly and yearly seller subscriptions.

Administrators must be able to create plans and configure:

- Plan name.
- Description.
- Monthly price.
- Yearly price.
- Commission percentage.
- Listing limits.
- Story limits.
- Store features.
- Analytics access.
- Promotion features.
- Product limits.
- Additional entitlements.
- Trial periods.
- Grace periods.
- Renewal behavior.

The subscription system must support:

- New subscriptions.
- Renewals.
- Upgrades.
- Downgrades.
- Cancellation.
- Failed payments.
- Expired subscriptions.
- Grace periods.
- Historical plan records.
- Invoices.
- Usage tracking.
- Entitlement enforcement.

Do not rely on frontend checks to enforce subscription limits.

# 12. ORDER MANAGEMENT AND FULFILLMENT

Create one shared order infrastructure for the platform.

Feature-specific services should connect to the common order system instead of inventing unrelated order lifecycles.

Each order should support the appropriate fields for:

- Buyer.
- Seller where applicable.
- Product or service.
- Provider mapping where applicable.
- Quantity.
- Price.
- Currency.
- Fees.
- Total.
- Payment state.
- Fulfillment state.
- Order status.
- Delivery details.
- Provider references.
- Timeline.
- Messages.
- Disputes.
- Refunds.
- Audit history.

Support separate fulfillment workflows for:

- External provider orders.
- Seller orders.
- Greenland staff projects.

Validate every state transition on the backend.

Do not let controllers directly assign arbitrary order statuses.

# 13. BUYER–SELLER ORDER PROTECTION

Where legally approved and supported by the payment partner, implement an order-protection workflow.

Possible lifecycle:

1. Customer creates an order.
2. Customer completes payment.
3. Payment is verified.
4. Seller accepts the order.
5. Seller fulfills the order.
6. Seller submits delivery evidence.
7. Customer reviews delivery.
8. Customer confirms completion.
9. Eligible seller proceeds become available.
10. Payout can be requested.

If delivery fails or the customer raises a dispute:

- Pause release where the supported mechanism permits it.
- Record evidence.
- Notify relevant parties.
- Allow administrative investigation.
- Apply the approved refund or release decision.
- Maintain an auditable financial record.

Important:

A payment gateway accepting money does not automatically authorize escrow, custody or stored-value services.

Do not describe ordinary wallet balances or pending seller earnings as escrow.

If no approved hold mechanism exists, keep the relevant feature disabled or implement a legally reviewed alternative.

# 14. FINANCIAL SYSTEM AND WALLET

Build a reliable financial architecture.

Required systems:

- Payment gateways.
- Payment intents.
- Payment attempts.
- Deposits.
- Withdrawals.
- Wallet accounts.
- Wallet transactions.
- Double-entry ledger.
- Platform fees.
- Seller earnings.
- Refunds.
- Payout accounts.
- Payout requests.
- FX quotations.
- Reconciliation.
- Financial audit logs.

### Financial requirements

- Never use floating-point arithmetic for financial decisions.
- Use integer minor units or exact decimal arithmetic.
- Maintain currency-specific precision.
- Every posted ledger transaction must balance.
- Posted ledger entries must be immutable.
- Use compensating entries for corrections.
- Use idempotency keys.
- Verify payment webhooks.
- Do not trust browser redirects as payment confirmation.
- Reconcile provider transactions.
- Keep customer balances and seller earnings logically separate.

### Multi-currency

Support multiple currencies.

Administrators should be able to control currency availability for:

- Display.
- Deposits.
- Checkout.
- Seller earnings.
- Withdrawals.
- Refunds.

Use immutable transaction quotations.

Store the rate source, quote time, expiry, conversion direction, fees and final transaction amounts.

Do not use public market reference rates as guaranteed executable transaction rates.

# 15. MESSAGING AND COMMUNICATION

Create a unified messaging system.

Support:

- Customer-to-seller conversations.
- Order-linked conversations.
- Gift card order conversations.
- Website project conversations.
- Support conversations.
- Administrative communication where authorized.

Required features:

- Real-time messages.
- Conversation list.
- Unread counts.
- Message read status.
- Typing indicators.
- Online indicators where available.
- Attachments.
- Image previews.
- File validation.
- Message search.
- Notifications.
- Conversation permissions.
- Blocking and reporting where applicable.

Use Laravel Reverb where appropriate.

Every conversation and attachment must enforce participant ownership and authorization.

# 16. REFERRAL PROGRAM

Create a referral and rewards system.

Features:

- Unique referral codes.
- Referral links.
- Referral attribution.
- Referral dashboard.
- Invited users.
- Qualification rules.
- Reward calculation.
- Reward history.
- Referral settings.
- Administrative reports.

Only reward qualifying activity that has been verified.

Prevent:

- Self-referrals.
- Duplicate rewards.
- Fake transactions.
- Test transactions.
- Reversed transactions.
- Referral abuse.

All rewards must be auditable and reversible where appropriate.

# 17. CUSTOMER SUPPORT AND AI ASSISTANCE

Create a comprehensive support system.

Required features:

- Support tickets.
- Ticket categories.
- Priorities.
- Assignments.
- Customer messages.
- Attachments.
- Internal staff notes.
- Status history.
- Escalations.
- Knowledge base.
- FAQs.
- Support notifications.
- Human agent communication.

AI support may be integrated using approved AI providers.

AI must:

- Use approved Greenland documentation.
- Provide accurate service information.
- Explain order statuses.
- Assist with common customer questions.
- Help categorize tickets.
- Summarize conversations.
- Escalate uncertain issues.

AI must never independently:

- Release money.
- Change KYC outcomes.
- Approve financial adjustments.
- Override administrator permissions.
- Resolve sensitive disputes without authorized human review.

# 18. ADMINISTRATOR PANEL — FILAMENT

Build a comprehensive administration system.

Use a separate administrator authentication model, table, guard and panel.

Do not use ordinary customer accounts as administrator identities.

### Administrator roles

- Super Administrator.
- Platform Administrator.
- Marketplace Manager.
- Verification Officer.
- Support Agent.
- Finance Officer.
- Content Manager.
- Provider Operations Manager.
- Read-Only Auditor.

Use least-privilege permissions.

### Admin dashboard

Display authoritative platform statistics:

- Total customers.
- Active sellers.
- Pending KYC.
- Total orders.
- Orders awaiting fulfillment.
- Confirmed payments.
- Revenue.
- Refunds.
- Payouts.
- Seller subscriptions.
- Provider health.
- Failed transactions.
- Open disputes.
- Support tickets.
- Service usage.
- Queue health.

### Admin management sections

**User management**
- Customers.
- Sellers.
- Accounts.
- Account restrictions.
- Verification.
- Security events.

**Marketplace**
- Categories.
- Products.
- Listings.
- Seller applications.
- Reviews.
- Orders.
- Disputes.
- Gift cards.
- Freelancers.

**Service management**
- Social marketing.
- Temporary numbers.
- Airtime and data.
- Bill payments.
- eSIM.
- Proxies.
- Digital gifts.
- Premium services.
- Domains.
- Websites.
- P2P.

**Provider management**
- Provider registry.
- Provider accounts.
- Credentials references.
- Capabilities.
- Service mappings.
- Price snapshots.
- Health checks.
- Default provider selection.
- Provider logs.
- Provider failures.

**Finance**
- Payment gateways.
- Payment attempts.
- Deposits.
- Withdrawals.
- Wallet transactions.
- Ledger.
- Refunds.
- Seller settlements.
- Payout accounts.
- Payout requests.
- Reconciliation.

**Seller management**
- Seller verification.
- Plans.
- Subscriptions.
- Invoices.
- Entitlements.
- Commissions.
- Usage limits.

**CMS**
- Pages.
- Page sections.
- Section items.
- Navigation.
- Footer.
- Announcements.
- Media.
- SEO.
- Theme settings.

**Support**
- Tickets.
- Assignments.
- Knowledge base.
- AI support configuration.
- Escalations.

**System settings**
- Branding.
- Currency.
- Country availability.
- Fees.
- Taxes.
- Notifications.
- Security.
- Maintenance.
- Service availability.
- Legal settings.

### Financial admin protection

Financial records must be read-only by default.

High-risk operations require explicit permissions, reason codes, confirmation and audit logging.

Use separate approval for high-value financial actions where appropriate.

Never provide generic editing of posted ledger balances.

# 19. CMS, BRANDING AND WEBSITE CUSTOMIZATION

Create a flexible CMS and settings system.

Administrators should be able to manage:

- Website name.
- Logo.
- Favicon.
- Tagline.
- Description.
- Contact information.
- Social links.
- SEO title.
- SEO description.
- SEO keywords.
- Homepage sections.
- Hero content.
- Hero images.
- Service categories.
- Navigation menus.
- Footer columns.
- Announcements.
- Legal content.
- FAQ.
- Theme colors.
- Light/dark mode.
- Email branding.

Support draft, preview, publish, unpublish and section ordering.

Use allowlisted CMS components and validated settings.

Never allow arbitrary executable JavaScript or Blade templates through CMS content.

# 20. DESIGN SYSTEM AND VISUAL DIRECTION

The Greenland interface must look like a premium, modern fintech and digital-commerce product.

Do not create a generic Bootstrap-style marketplace.

Use the uploaded PDF as the main visual and product reference.

### Design characteristics

- Premium and professional.
- Clean and modern.
- Trustworthy fintech appearance.
- Elegant typography.
- Strong visual hierarchy.
- Generous spacing.
- Rounded cards and panels.
- Restrained shadows.
- Subtle borders.
- Carefully selected icons.
- Clear status indicators.
- Consistent navigation.
- Excellent mobile responsiveness.

### Brand direction

Use Greenland's emerald-green identity.

Suggested starting palette:

| Purpose | Color |
|---|---|
| Primary | #16A34A |
| Accent | #22C55E |
| Background | #F6F8FB |
| Surface | #FFFFFF |
| Main text | #0F172A |
| Muted text | #64748B |
| Dark surfaces | Deep navy |
| Success | Green |
| Warning | Amber |
| Danger | Red |

Centralize colors in CSS variables and support administrator-controlled theme customization.

### Typography

Use a professional font system such as:

- Plus Jakarta Sans.
- Instrument Sans.

### Reusable components

Create consistent components for:

- Buttons.
- Inputs.
- Selects.
- Cards.
- Badges.
- Tables.
- Dropdowns.
- Modals.
- Drawers.
- Alerts.
- Tabs.
- Breadcrumbs.
- Pagination.
- Skeleton loaders.
- Empty states.
- Error states.
- Status indicators.

### Responsive design

Every major page must work on:

- Desktop.
- Tablet.
- Mobile.

Use dedicated public, authentication, customer, seller and administrator layouts.

Do not force all user types into the same navigation layout.

### Visual reference requirements

Study the blueprint's frontend section and use the page-by-page design descriptions as guidance.

Pay particular attention to:

- Public homepage.
- Service catalog.
- Customer dashboard.
- Seller dashboard.
- Authentication screens.
- Marketplace listing cards.
- Order interfaces.
- Provider administration screens.
- Financial dashboards.
- Mobile navigation.

Animations must be handled according to the selected implementation phase.

For a static prototype, follow the blueprint's no-animation requirement.

For the production application, preserve the intended motion and interactions, respect reduced-motion settings and do not introduce unnecessary animation.

# 21. DATABASE AND DOMAIN ARCHITECTURE

Design the database around reusable platform foundations and clearly separated service domains.

Core domains should include:

- Users and identity.
- Administrator accounts.
- Permissions.
- Seller profiles.
- Seller plans.
- Subscriptions.
- Entitlements.
- Categories.
- Products.
- Variants.
- Orders.
- Order items.
- Deliveries.
- Disputes.
- Messages.
- Payments.
- Wallets.
- Ledger.
- Deposits.
- Withdrawals.
- Payouts.
- Providers.
- Provider accounts.
- Provider capabilities.
- Provider mappings.
- Provider attempts.
- Provider webhooks.
- FX.
- Referrals.
- Support.
- KYC.
- Notifications.
- CMS.
- Settings.
- Audit logs.

Service-specific domains should include:

- Temporary numbers.
- Number activations.
- Number rentals.
- Number messages.
- Social marketing services.
- Proxy products.
- Proxy orders.
- Proxy credentials.
- Top-up products.
- Top-up orders.
- Bill products.
- Bill orders.
- eSIM products and orders.
- Gift cards.
- Digital gifts.
- Premium subscriptions.
- Domain orders.
- Website packages.
- Website projects.
- Freelance projects.
- P2P assets and orders.

Before adding a table, check whether an existing model or table already provides the required functionality.

Use database constraints, foreign keys, indexes, unique references and transactions appropriately.

# 22. SECURITY, COMPLIANCE AND DATA PROTECTION

Security is a core requirement.

Implement:

- Strong authentication.
- Email verification.
- Two-factor authentication.
- Passkeys where supported.
- Secure password reset.
- Role-based authorization.
- Rate limiting.
- CAPTCHA and anti-abuse controls.
- Secure sessions.
- Webhook signature verification.
- Replay protection.
- Idempotency.
- Encrypted sensitive information.
- Private file storage.
- Upload validation.
- Malware scanning.
- Audit logs.
- Secret management.
- Account activity monitoring.
- Secure API responses.

Never expose:

- API secrets.
- Private credentials.
- KYC documents.
- Sensitive customer information.
- Payment secrets.
- Private delivery codes.
- Proxy credentials.
- Security hashes.

Ensure applicable data privacy, payment, telecom, identity verification and marketplace regulations are reviewed before production launch.

# 23. PERFORMANCE AND RELIABILITY

The application must be built for long-term growth.

Requirements:

- Queue external API requests.
- Separate queue workloads by priority.
- Use Redis where appropriate.
- Optimize database queries.
- Avoid N+1 queries.
- Use pagination.
- Cache public catalog data safely.
- Use indexes.
- Optimize media.
- Use object storage for large files.
- Monitor queue failures.
- Monitor provider availability.
- Monitor application errors.
- Maintain database backups.
- Test backup restoration.
- Implement reconciliation.
- Track application performance.

Do not allow slow external provider requests to block ordinary customer page rendering.

# 24. IMPLEMENTATION ROADMAP

Do not attempt to build every provider integration simultaneously.

Implement Greenland in controlled phases.

## Phase 1 — Product foundation and design system

Build:

- Laravel application foundation.
- Global design tokens.
- Public layout.
- Authentication layout.
- Customer layout.
- Business layout.
- Admin layout.
- Navigation.
- Reusable components.
- CMS foundation.
- Responsive behavior.

Deliverable: A consistent and navigable frontend foundation.

## Phase 2 — Public website and customer experience

Build:

- Homepage.
- Service directory.
- Category pages.
- Product details.
- Public marketplace.
- Customer registration.
- Login.
- Customer dashboard.
- Account settings.
- Notifications.

Deliverable: A complete customer-facing application.

## Phase 3 — Seller and marketplace foundation

Build:

- Seller onboarding.
- KYC workflow.
- Seller plans.
- Subscription management.
- Storefronts.
- Product creation.
- Listing moderation.
- Customer orders.
- Seller dashboard.
- Seller messaging.
- Reviews.
- Analytics.

Deliverable: A working independent seller marketplace.

## Phase 4 — Shared financial and order infrastructure

Build:

- Payment provider contracts.
- Payment intents.
- Wallet infrastructure where approved.
- Double-entry ledger.
- Deposits.
- Withdrawals.
- Refunds.
- Seller earnings.
- Payout accounts.
- Reconciliation.
- Order state management.
- Dispute handling.

Deliverable: Tested financial and order foundations, initially using sandbox integrations.

## Phase 5 — Provider management infrastructure

Build:

- Provider registry.
- Provider accounts.
- Credentials management.
- Provider adapters.
- Provider capabilities.
- Service mappings.
- Catalog synchronization.
- Price snapshots.
- Health checks.
- Provider priority.
- Default selection.
- Failure monitoring.
- Webhook inbox.
- Administrative provider interface.

Deliverable: A reusable provider integration framework.

## Phase 6 — Pilot service integrations

Start with a small number of approved providers.

Prioritize:

1. Payment collection.
2. Identity verification.
3. Social marketing.
4. Temporary numbers.
5. Mobile top-ups.
6. Bill payments.
7. One proxy provider.
8. Email and SMS communication.

Test every integration independently before expanding.

Deliverable: Operational service categories using approved integrations.

## Phase 7 — Remaining service categories

Implement:

- eSIM.
- Digital gifts.
- Gift cards.
- Premium subscriptions.
- Domains.
- Website services.
- Freelance marketplace.
- P2P preview and approved functionality.

Deliverable: Expanded multi-service platform.

## Phase 8 — Administrator operations

Complete:

- Filament administration.
- User management.
- Seller management.
- Financial management.
- Provider management.
- CMS.
- Settings.
- Support.
- Analytics.
- Audit logs.
- System monitoring.

Deliverable: Full platform administration.

## Phase 9 — Testing and launch preparation

Complete:

- Functional tests.
- Security tests.
- Financial tests.
- Provider integration tests.
- Browser tests.
- Responsive UI tests.
- Performance tests.
- Backup restoration tests.
- Deployment configuration.
- Monitoring.
- Documentation.

Launch only the categories and payment flows that have passed the relevant operational, commercial and compliance requirements.

---

# 25. TESTING AND ACCEPTANCE REQUIREMENTS

Every feature must have appropriate tests.

At minimum, verify:

### Authentication
- Registration.
- Login.
- Email verification.
- Password reset.
- Two-factor authentication.
- Unauthorized access.

### Marketplace
- Listing creation.
- Listing approval.
- Seller restrictions.
- Product purchases.
- Stock management.
- Order delivery.
- Reviews.
- Disputes.

### Subscriptions
- New subscription.
- Renewal.
- Failed payment.
- Expiration.
- Plan upgrade.
- Plan downgrade.
- Entitlement enforcement.

### Providers
- Successful API requests.
- Invalid credentials.
- Provider downtime.
- Timeout.
- Duplicate requests.
- Webhook verification.
- Catalog synchronization.
- Provider mapping.
- Pricing changes.
- Safe retry behavior.

### Finance
- Payment verification.
- Ledger balancing.
- Duplicate webhook prevention.
- Deposits.
- Withdrawals.
- Refunds.
- Payouts.
- Currency conversion.
- Reconciliation.

### Messaging
- Conversation authorization.
- Message delivery.
- Unread counts.
- Attachment validation.
- Unauthorized access prevention.

### Administration
- Permission enforcement.
- Admin isolation.
- Audit logs.
- Financial approval.
- Provider configuration.
- CMS publishing.

### User interface
- Desktop responsiveness.
- Tablet responsiveness.
- Mobile responsiveness.
- Light theme.
- Dark theme.
- Empty states.
- Loading states.
- Validation errors.
- Keyboard navigation.
- Accessibility.

---

# 26. REQUIRED IMPLEMENTATION DELIVERABLES

The final implementation must provide:

1. Complete Laravel application architecture.
2. Full database migrations.
3. Models and relationships.
4. Enums and domain services.
5. Controllers and Livewire components.
6. Reusable Blade components.
7. Public website.
8. Customer dashboard.
9. Seller/business workspace.
10. Filament administration.
11. Provider integration framework.
12. Provider-specific adapters.
13. Payment and financial infrastructure.
14. Order and fulfillment system.
15. Messaging and notifications.
16. KYC and verification.
17. Seller subscriptions.
18. Referral program.
19. CMS and settings.
20. Queued jobs and scheduled tasks.
21. Seeders and appropriate demo fixtures.
22. Automated tests.
23. Environment configuration documentation.
24. Provider integration documentation.
25. Deployment and production-readiness checklist.

Do not create fake production data or mark an integration as operational when it is not.

Clearly distinguish between:

- Implemented.
- Sandbox tested.
- Connected but unverified.
- Awaiting credentials.
- Awaiting commercial approval.
- Disabled.
- Coming soon.

# 27. HOW YOU MUST WORK AS THE IMPLEMENTATION AGENT

Follow these instructions throughout the project.

### Rule 1 — Understand before coding

Read the relevant source files and understand the existing workflow before changing anything.

### Rule 2 — Build complete features

Do not create a button without implementing its intended action.

Do not create a dashboard card that displays fabricated statistics.

Do not create a form that merely looks functional without server-side validation and persistence.

### Rule 3 — Reuse shared infrastructure

Use the shared order, payment, wallet, provider, notification, messaging and audit systems.

Avoid creating separate financial or order systems for every category.

### Rule 4 — Make every service extensible

A new provider should be addable through an adapter and administrative configuration without rewriting the entire category.

A new service category should be able to reuse the shared catalog and order infrastructure where appropriate.

### Rule 5 — Keep the user experience consistent

All pages must follow the Greenland design system.

Use the same visual language, component patterns, spacing, typography and status conventions.

### Rule 6 — Protect financial and customer data

Implement server-side authorization, validation, encryption, audit logging, transaction safety and webhook verification.

### Rule 7 — Do not enable unapproved functionality

Provider research is not provider approval.

A configured API key is not proof of commercial permission.

A demo balance is not real money.

A payment gateway is not automatically an escrow provider.

A catalog entry is not proof of available inventory.

### Rule 8 — Work incrementally

Do not attempt to generate the entire application in one uncontrolled implementation.

Complete one domain at a time, verify it, then proceed to the next.

### Rule 9 — Report actual progress

At the end of each implementation phase, report:

- What was created.
- What was modified.
- What is fully functional.
- What is still incomplete.
- What integrations require credentials.
- What requires administrative configuration.
- What requires commercial or legal approval.
- Which tests passed.
- Which tests failed.

Never claim a feature is complete merely because its frontend has been created.

---

# 28. FINAL PRODUCT VISION

Greenland should become a unified digital-commerce ecosystem where customers can access multiple digital services through one platform, independent merchants can operate their businesses, external providers can fulfill integrated services, and Greenland administrators can control the entire ecosystem from one central administration system.

The architecture must make it possible to add new:

- Service categories.
- External providers.
- Countries.
- Currencies.
- Payment methods.
- Digital products.
- Seller tools.
- Subscription plans.
- Fulfillment workflows.

Without rebuilding the entire application every time a new provider or service is introduced.

**Build Greenland as a complete, modular, scalable and professionally designed platform. Prioritize correct architecture, reliable operations, financial integrity, provider flexibility, excellent user experience and maintainability over simply producing a large number of pages.**

The final result must be a real, extensible Laravel platform — not a collection of disconnected modules or a generic marketplace template.

**PRIMARY DESIGN REFERENCE:** `Greenland_Platform_Blueprint_Final.pdf`

**PRIMARY TECHNICAL REFERENCE:** The supplied Greenland implementation specification and the actual project repository.

**IMPLEMENTATION PRIORITY:** Understand → Architect → Design → Build → Integrate → Test → Verify → Document.
