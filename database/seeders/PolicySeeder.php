<?php

namespace Database\Seeders;

use App\Models\Policy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PolicySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $policies = [
            [
                'slug' => 'terms-of-service',
                'title' => 'Terms of Service',
                'subtitle' => 'The rules for using Greenland',
                'summary' => 'Read the terms that apply when you use Greenland, place orders, sell services, or interact with other users.',
                'version' => '1.0',
                'content' => <<<'MARKDOWN'
# Terms of Service

These Terms of Service apply to your access to and use of Greenland's website, marketplace, dashboards, and related services (the "Platform"). In these terms, "Greenland", "we", and "us" refer to the operator of the Platform; "you" means a visitor, customer, seller, or other account holder.

## 1. Accepting these terms

By creating an account, placing an order, offering a service, or otherwise using a feature that displays these terms, you agree to them and to the policies linked from the Platform. If you do not agree, do not use the relevant feature. Additional terms shown for a particular product, provider, payment method, or order also apply to that transaction. Mandatory rights provided by the laws that apply to you are not waived by these terms.

## 2. Eligibility and your account

You must be legally able to enter into a contract and meet any age, location, identity, and business requirements that apply to the feature you use. Provide accurate information, keep it current, protect your sign-in credentials, and promptly tell us if you suspect unauthorized access. You are responsible for activity performed through your account unless applicable law says otherwise.

We may request information or identity/business verification when required for seller eligibility, fraud prevention, payment-provider rules, or legal compliance. A verification request or provider redirect is not proof of approval; only a status confirmed by Greenland or the relevant provider counts.

## 3. Greenland is a marketplace platform

Greenland provides tools for discovering services, communicating about orders, and managing marketplace activity. A listing may be supplied by an independent seller or, where identified, fulfilled by Greenland staff. The responsible provider and the scope of an offer should be shown on its listing or at checkout.

Provider names and integrations described on the Platform are not a promise that a provider will accept Greenland, support your country, remain available, or permit a particular use. Services, countries, currencies, and payment methods may be limited, changed, paused, or withdrawn. Check the listing and checkout information before paying.

Unless a specific service is expressly identified as being supplied by Greenland, the seller is responsible for its offer, delivery, and communications. Greenland does not guarantee a seller's results, a provider's uptime, or a particular commercial outcome.

## 4. Orders and payments

Review the description, quantity, delivery estimate, cancellation/refund conditions, currency, fees, and total before confirming an order. An order is not paid merely because a browser returns to Greenland after payment. Payment status is determined from verified provider information or another documented confirmation method.

Order protection, refunds, disputes, payment processing, and currency conversion are described in the Marketplace, Order and Refund Policy and the Payments, Currency and Payouts Policy. A payment gateway or internal record is not, by itself, an escrow, trust, or custody service. Any hold or delayed release is offered only where the relevant legal structure and provider arrangement permit it.

## 5. Your conduct

Use the Platform lawfully and in accordance with the Acceptable Use Policy. Do not misuse other people's accounts, credentials, personal information, intellectual property, or services. Do not use a listing or integration for fraud, harassment, unauthorized access, evasion of law or platform rules, or another prohibited purpose.

## 6. Content and intellectual property

You retain rights you already hold in content you submit. You give Greenland permission to host, display, reproduce, and process that content as reasonably needed to operate, secure, support, and improve the relevant Platform feature and fulfill the related order. You must have the rights and permissions needed to submit it.

Greenland's name, software, design, and Platform materials belong to Greenland or its licensors. These terms do not transfer ownership to you. You may not copy, reverse engineer, or commercially exploit Platform materials except where law permits or we authorize it.

## 7. Suspension and termination

We may restrict or suspend an account, listing, order, or feature to investigate suspected misuse, meet a legal or provider requirement, protect users, or address a security or operational risk. Where reasonably possible, we will explain the restriction and provide a way to contact support. Suspending access does not erase amounts, claims, or duties that arose earlier; any remaining payment or refund will be handled under the applicable policy and law.

You may stop using the Platform and request account closure through the available account or support channel. Some transaction, tax, fraud-prevention, dispute, and legal records may need to be retained after closure.

## 8. Disclaimers and liability

The Platform and provider availability can change. To the extent permitted by law, Greenland does not promise uninterrupted access, error-free operation, or that a third-party service will meet a particular purpose. Nothing here limits a right or remedy that applicable law does not allow us to limit.

To the extent permitted by applicable law, Greenland is not liable for indirect or consequential loss arising from use of the Platform or an independent seller's or provider's conduct. This does not exclude liability for fraud, intentional misconduct, or any other liability that cannot legally be excluded.

## 9. Changes and contact

We may revise these terms when the Platform, law, or operating arrangements change. The current version and effective date will be shown on this page. If a change materially affects an acceptance-required policy, we will request acceptance again where the Platform's process and applicable law require it.

Questions or complaints may be sent through the Platform's support or contact channel. The legal entity operating Greenland and any governing-law or dispute-resolution terms applicable to your market must be identified in the relevant legal or transaction disclosures before use.
MARKDOWN,
                'content_format' => 'markdown',
                'meta_title' => 'Terms of Service',
                'meta_description' => 'Terms for using Greenland and its marketplace services.',
                'is_published' => true,
                'show_in_footer' => true,
                'footer_label' => 'Terms',
                'sort_order' => 10,
                'requires_acceptance' => true,
                'acceptance_required_at_signup' => true,
                'acceptance_required_at_deposit' => false,
                'locale' => 'en',
            ],
            [
                'slug' => 'privacy-notice',
                'title' => 'Privacy Notice',
                'subtitle' => 'How personal information is handled',
                'summary' => 'Learn what information may be used to operate Greenland, fulfill orders, protect accounts, and meet legal obligations.',
                'version' => '1.0',
                'content' => <<<'MARKDOWN'
# Privacy Notice

This notice explains how the Greenland Platform may collect, use, disclose, and retain information relating to you. The exact information handled depends on which features you use, your location, and the providers involved. This notice should be read with the cookie notice and any just-in-time notice shown during verification, checkout, or support.

## 1. Information we handle

Depending on your use of the Platform, information may include:

- Account and profile details, such as your name, email address, phone number, country, preferences, and account settings.
- Seller onboarding and verification information, including business details or information collected by an identity-verification provider when verification is required.
- Order, listing, payment, refund, payout, referral, and support records needed to operate the marketplace and maintain financial or audit records.
- Messages, files, and other information you choose to send through order, project, or support tools.
- Device, browser, security, and service-usage information used to keep accounts and systems working, prevent abuse, and diagnose errors.
- Cookie, local-storage, and consent-preference information as described in the Cookie Policy.

Do not send passwords, payment-card security codes, one-time passcodes, or unnecessary identity documents through ordinary chat or support messages.

## 2. Why information is used

Information may be used to create and secure accounts; display profiles and listings; process orders and communicate delivery status; facilitate payments, refunds, and payouts through eligible providers; conduct seller or identity checks; respond to support requests; prevent fraud, abuse, and security incidents; maintain accounting, audit, and dispute records; operate and improve the Platform; and meet legal or provider obligations.

We use information for a purpose that is relevant to the feature and the notice shown when it is collected. Where consent is required, we will request it. You may withdraw consent where the applicable law and feature allow, although this may affect that feature.

## 3. When information is shared

Information may be shared, as needed, with:

- The other party to an order, limited to information needed to communicate and fulfill that order.
- Payment, payout, identity-verification, messaging, hosting, storage, analytics, security, and other service providers that support a feature you use.
- Greenland staff or authorized service personnel who need access to handle support, verification, disputes, security, or operations.
- Government, regulators, courts, or other parties when disclosure is required by law or reasonably necessary to protect rights, users, or the Platform.
- A successor or adviser involved in a lawful business reorganization, subject to appropriate confidentiality and legal safeguards.

Providers may process information under their own terms and privacy notices. Provider availability and processing locations vary. We do not make a blanket claim that every provider is available in every country.

## 4. Retention and security

We retain information for as long as needed for the purpose collected, including account operation, order fulfillment, financial reconciliation, disputes, fraud prevention, security, and legal obligations. Retention periods depend on the information and applicable requirements. When information is no longer needed, we aim to delete it or remove identifying details, subject to lawful retention and backup cycles.

We use access controls and other safeguards appropriate to the information and service. No website, provider, or storage system can be guaranteed completely secure. Access to sensitive verification and financial information should be limited to authorized purposes. Report suspected account or privacy issues through the support channel promptly.

## 5. Your choices and requests

You can review or update profile details through account settings where those controls are available. You may also contact support to ask about access, correction, deletion, objection, restriction, portability, or withdrawal of consent rights available under the law that applies to you. We may need to verify your identity and may retain some records where law or an active transaction requires it.

Marketing communications, if offered, should provide an unsubscribe or preference control. Transactional messages about security, orders, payments, or support may still be sent when needed to provide the service.

## 6. International processing and children

The Platform and its providers may operate in more than one country. Where information is transferred internationally, the safeguards and legal basis required by applicable law should be used. Do not use a feature if local law prohibits its use or the relevant provider does not support your location.

The Platform is not designed for children who are not legally permitted to use the relevant service. We do not knowingly seek personal information from children in violation of applicable law. A parent or guardian who believes a child has provided information should contact support.

## 7. Updates and contact

We may update this notice when our data practices or legal obligations change. The current version and effective date appear on this page. For privacy questions or requests, use the Platform's support or contact channel. The responsible legal entity and any market-specific privacy contact must be identified in the applicable local disclosure.
MARKDOWN,
                'content_format' => 'markdown',
                'meta_title' => 'Privacy Notice',
                'meta_description' => 'How Greenland handles account, order, verification, and service information.',
                'is_published' => true,
                'show_in_footer' => true,
                'footer_label' => 'Privacy',
                'sort_order' => 20,
                'requires_acceptance' => false,
                'acceptance_required_at_signup' => false,
                'acceptance_required_at_deposit' => false,
                'locale' => 'en',
            ],
            [
                'slug' => 'cookie-policy',
                'title' => 'Cookie Policy',
                'subtitle' => 'Cookies, local storage, and your choices',
                'summary' => 'Understand how Greenland uses essential browser storage and how optional cookie categories are controlled.',
                'version' => '1.0',
                'content' => <<<'MARKDOWN'
# Cookie Policy

This policy describes cookies and similar browser storage used by Greenland. A cookie is a small value stored by a website in your browser. Similar technologies include local storage, which can retain a preference in your browser without sending it with every request.

## 1. Essential storage

Greenland may use essential cookies or browser storage to support sign-in sessions, security, request protection, and the basic operation of a feature you request. If you block essential storage, some parts of the Platform may not work.

The cookie-consent interface may save your consent version and category choices in local storage. If local storage is unavailable, it may use a first-party cookie as a fallback. This record lets the Platform remember your choice and whether a policy update requires you to choose again.

## 2. Optional categories

Where these technologies are used, the consent interface may offer:

- **Preferences:** remember choices such as language, currency display, or dismissed tips.
- **Analytics:** help assess how the Platform is used and where it needs improvement.
- **Marketing:** measure advertising or support relevant promotional content.

Optional categories should remain off unless you choose to allow them, subject to local law. A category may have no active technology on a particular deployment. We will not treat the category label alone as proof that a vendor or tracking tool is active.

## 3. Managing your choices

Use the cookie-consent controls to accept all, reject optional categories, or customize your choices. You can change browser settings to block or remove cookies and clear local storage. Blocking essential storage may affect sign-in, security, or other requested services.

If the consent version changes, Greenland may ask you to review your choices again. The exact duration and technology inventory can depend on the deployment and browser. Before enabling a new analytics or advertising provider, Greenland should update the notice and disclose any provider-specific details required by law.

## 4. Contact and updates

We may update this policy when browser technologies or the Platform change. The current version and effective date appear on this page. For questions, contact us through the Platform's support or contact channel.
MARKDOWN,
                'content_format' => 'markdown',
                'meta_title' => 'Cookie Policy',
                'meta_description' => 'How Greenland uses cookies and similar browser storage.',
                'is_published' => true,
                'show_in_footer' => true,
                'footer_label' => 'Cookies',
                'sort_order' => 30,
                'requires_acceptance' => false,
                'acceptance_required_at_signup' => false,
                'acceptance_required_at_deposit' => false,
                'locale' => 'en',
            ],
            [
                'slug' => 'acceptable-use',
                'title' => 'Acceptable Use Policy',
                'subtitle' => 'Safe and lawful use of Greenland services',
                'summary' => 'Activities and service uses that are not allowed on Greenland.',
                'version' => '1.0',
                'content' => <<<'MARKDOWN'
# Acceptable Use Policy

This policy applies to all Greenland users, sellers, listings, orders, messages, integrations, and services. It supplements the Terms of Service. A provider's own rules and the laws that apply to you may be stricter.

## 1. Prohibited activity

You must not use the Platform to:

- Commit, facilitate, or conceal fraud, theft, payment abuse, money laundering, sanctions evasion, harassment, threats, exploitation, or another unlawful act.
- Access, control, impersonate, or interfere with another person's account, device, system, identity, or private information without authorization.
- Collect, disclose, or use personal information without a lawful basis or the required permission.
- Upload malware, exploit a vulnerability, disrupt Platform operations, evade security controls, scrape restricted data, or bypass account limits.
- Offer counterfeit, stolen, restricted, illegal, or unauthorized products or services.
- Misrepresent a seller, provider, result, price, delivery status, verification outcome, or refund entitlement.
- Manipulate ratings, referrals, reviews, engagement metrics, or payment/order records.
- Use Greenland for spam, unsolicited marketing, or communications that violate consent, opt-out, telecom, or privacy requirements.

## 2. Category-specific restrictions

**Social marketing and engagement:** Do not sell or describe artificial followers, likes, views, or other engagement as organic, guaranteed, or endorsed by a social platform. Use only services you are authorized to provide and that comply with applicable platform rules and law.

**Temporary numbers and messaging:** Do not use number, SMS, or verification features for unauthorized account creation, bypassing identity checks, ban evasion, fraud, harassment, or access to another person's account. Marketing messages require the consent and opt-out controls required by law. Login verification, transactional alerts, and marketing messages are separate purposes.

**Proxies and network services:** Do not use or market proxies to commit fraud, evade lawful restrictions, conduct unauthorized access, harass people, or conceal prohibited activity. Sellers must describe the product, location, session, usage, and limitations accurately and follow the provider's acceptable-use rules.

**Crypto and peer-to-peer activity:** Do not represent a payment gateway, platform balance, or order hold as escrow or custody unless Greenland has explicitly enabled a legally and provider-approved service for that purpose. Crypto or other regulated trading features must not be used unless they are expressly available and authorized for your location.

**Digital services and subscriptions:** You must have the right to resell, fulfill, or provide each item. Never request a customer's social-media password or another person's account credentials.

## 3. Reporting and enforcement

Report suspected abuse, prohibited listings, or security concerns through the Platform's support channel. Provide enough information to identify the relevant listing or order, but do not send passwords or unnecessary sensitive documents.

Greenland may remove content, pause an order, restrict a feature, request information, or suspend an account when reasonably needed to investigate risk, comply with law or provider terms, protect users, or enforce this policy. We may preserve relevant records and refer suspected unlawful activity to appropriate authorities where permitted or required.

## 4. Updates

We may update this policy as laws, provider rules, and service categories change. The current version and effective date appear on this page. You are responsible for reviewing the restrictions that apply to a service before offering or purchasing it.
MARKDOWN,
                'content_format' => 'markdown',
                'meta_title' => 'Acceptable Use Policy',
                'meta_description' => 'Rules for safe, lawful, and authorized use of Greenland.',
                'is_published' => true,
                'show_in_footer' => true,
                'footer_label' => 'Acceptable Use',
                'sort_order' => 40,
                'requires_acceptance' => true,
                'acceptance_required_at_signup' => true,
                'acceptance_required_at_deposit' => false,
                'locale' => 'en',
            ],
            [
                'slug' => 'marketplace-order-protection',
                'title' => 'Marketplace, Order and Refund Policy',
                'subtitle' => 'How orders, delivery, disputes, and refunds work',
                'summary' => 'Understand marketplace roles, delivery expectations, dispute handling, and refund limitations before ordering.',
                'version' => '1.0',
                'content' => <<<'MARKDOWN'
# Marketplace, Order and Refund Policy

This policy explains the intended order process on Greenland. The listing, checkout, and order record for a particular purchase control its exact scope, price, deadline, and any category-specific conditions. Mandatory consumer rights remain unaffected.

## 1. Marketplace roles

Greenland provides marketplace tools. Unless a listing says that Greenland staff will fulfill the service, the seller is responsible for the description, authorization, delivery, and order communications. A seller's offer is not an endorsement or guarantee by Greenland.

Website-building packages identified as Greenland-administered services are created and fulfilled by assigned Greenland staff, not by an independent seller by default. Scope, included pages, delivery estimate, revisions, hosting/domain inclusions, and handover details should be shown before purchase.

## 2. Before you order

Check the listing and checkout for what is included and excluded, quantity or project scope, delivery estimate, supported country or provider, currency, total price and fees, cancellation conditions, and refund rules. Provider coverage, prices, and availability can change. A service may be unavailable even if a provider or country appears in general information.

For digital services, delivery may depend on a provider, seller, customer-supplied requirements, or third-party platform. Estimated start and completion times are not guarantees unless the offer expressly says otherwise. Do not share passwords or one-time passcodes to enable fulfillment.

## 3. Payment and order status

An order moves through payment, seller acceptance or assignment, fulfillment, delivery, review, and completion or another resolution. Greenland records order events and may ask both parties for relevant evidence.

Payment is confirmed only when verified provider information or another documented method confirms it. A browser redirect, screenshot, or unverified message is not proof of payment. An order is not a seller-available balance merely because a customer initiated payment.

The blueprint for Greenland describes a possible restricted order-hold and release workflow, but this policy does not promise escrow or custody. Funds are held, delayed, released, or refunded only through a structure that is legally permitted and supported by the applicable payment provider. If that structure is not available, Greenland must disclose the actual payment arrangement before checkout.

## 4. Delivery and buyer review

The seller or assigned staff member should deliver the item or agreed work through the order's supported delivery method and record the delivery. Review the delivery promptly. If it is incomplete, materially different from the agreed scope, or not received by the stated deadline, contact the seller through the order and raise a support request before the review period shown for that order ends.

For website projects, the brief, milestones, included revisions, staging review, deliverables, and handover should be recorded with the project. Work outside the agreed scope requires a separate quote and your approval before additional charges are incurred.

## 5. Disputes and refunds

If you and the seller cannot resolve an issue, submit a dispute through the available support process and include the order reference and relevant evidence. Greenland may request information from both parties and review the listing, order history, delivery evidence, provider status, and applicable terms. Outcomes may include completion, a full or partial refund, cancellation, or another remedy available under the transaction and law.

Refund eligibility depends on the listing, the order stage, the service's delivery or use, provider rules, payment method, and mandatory local rights. A refund request is not a guarantee of approval. If approved, a refund may need to be processed by the original payment provider; processing time is outside Greenland's control. We will distinguish a refund requested or initiated from one confirmed as completed.

If delivery is late or a provider response is ambiguous, Greenland may pause automatic completion or release and review the order. A timeout does not guarantee that a cash refund can be completed immediately. Provider settlement, available funds, card-network processing, or manual reconciliation may affect timing.

## 6. Reviews and abuse

Reviews must reflect your genuine experience and must not contain threats, private information, unlawful content, or manipulated claims. Do not submit a dispute or chargeback with false information. Greenland may restrict abusive conduct while preserving any rights you have under applicable law.

## 7. Policy changes and contact

The current version and effective date appear on this page. The terms shown at checkout and in your order record apply to that purchase, subject to mandatory law. Contact support using the order or help channel if you need assistance.
MARKDOWN,
                'content_format' => 'markdown',
                'meta_title' => 'Marketplace, Order and Refund Policy',
                'meta_description' => 'How Greenland orders, delivery, disputes, and refunds are handled.',
                'is_published' => true,
                'show_in_footer' => true,
                'footer_label' => 'Orders & Refunds',
                'sort_order' => 50,
                'requires_acceptance' => false,
                'acceptance_required_at_signup' => false,
                'acceptance_required_at_deposit' => false,
                'locale' => 'en',
            ],
            [
                'slug' => 'seller-terms',
                'title' => 'Seller Terms',
                'subtitle' => 'Requirements for offering services on Greenland',
                'summary' => 'Seller eligibility, verification, listing, fulfillment, fees, and payout responsibilities.',
                'version' => '1.0',
                'content' => <<<'MARKDOWN'
# Seller Terms

These Seller Terms apply to individuals and businesses offering products or services through Greenland. They supplement the Terms of Service, Acceptable Use Policy, and the order-specific terms. If you do not agree, do not publish or accept orders.

## 1. Eligibility and verification

You must be eligible to sell in your location and in each market you serve. Provide accurate identity, business, tax, service, and payout information when requested, and keep it current. Greenland or a verification provider may review information before a seller account, listing, or payout feature is enabled. Provider candidates named in platform materials are not guaranteed to accept Greenland or any seller.

Do not misstate your identity, location, verification status, provider relationship, or authorization. Keep provider credentials and customer information secure, and never request a customer's social password or one-time passcode.

## 2. Listings, plans, and fees

Describe the service, seller role, deliverables, supported countries, quantity limits, expected timing, cancellation/refund conditions, and relevant risks accurately. You must own or have permission to sell and fulfill each offer, and must comply with provider terms, intellectual-property rights, consumer rules, and the Acceptable Use Policy.

Seller plans, subscriptions, listing limits, usage quotas, commissions, and other fees may vary by plan and may change. The active plan and fee schedule displayed to you when you subscribe or accept an order apply, subject to applicable law. Greenland should disclose material fees and plan limits before you commit.

## 3. Orders and fulfillment

Respond to orders within the time shown, fulfill only the agreed scope, keep order communications on the supported channel, and record delivery evidence when requested. Do not mark an order delivered unless the agreed work has actually been delivered. Notify the customer and Greenland if a provider delay or other event puts delivery at risk.

For website-building services marked as Greenland-administered, Greenland staff create and fulfill the package. Sellers must not claim responsibility for those projects unless separately authorized and identified in the order.

## 4. Payments, refunds, and payouts

A payment is confirmed only after verified provider confirmation or another documented method. Seller earnings, a pending balance, and payout eligibility are distinct from a customer's payment and from provider settlement. Amounts may remain unavailable while an order is pending, disputed, under review, or subject to a provider or legal restriction.

Payout methods, countries, currencies, fees, limits, verification steps, and processing times depend on the approved provider and your eligibility. Review the current terms shown before requesting a payout. Do not represent a platform balance or payment gateway arrangement as escrow or custody.

If an order is refunded, reversed, disputed, or affected by a provider correction, the related seller proceeds and fees may be adjusted through an auditable correction. Greenland will not represent a requested or pending provider refund or payout as completed until its status is confirmed or otherwise handled under the disclosed process.

## 5. Records, taxes, and customer data

Keep records needed to substantiate listings, authorization, delivery, fees, and applicable taxes. You are responsible for determining and meeting your own tax, licensing, consumer, and business obligations. Greenland does not provide tax or legal advice.

Use customer information only to communicate about and fulfill the relevant order or as otherwise permitted by law. Do not export, resell, or use it for unrelated marketing without a lawful basis and required consent. Protect files and credentials, and promptly report suspected exposure or account compromise.

## 6. Enforcement and changes

Greenland may hide a listing, pause an order or payout, request evidence, or restrict a seller account to investigate risk, protect users, enforce these terms, or comply with law or provider requirements. Where reasonably possible, we will explain the action and provide a support channel. You may contact support to challenge an action or resolve an order issue.

These terms may be updated as services, provider approvals, or law change. The current version and effective date appear on this page. The terms shown for a particular plan or order remain relevant to that transaction, subject to mandatory law.
MARKDOWN,
                'content_format' => 'markdown',
                'meta_title' => 'Seller Terms',
                'meta_description' => 'Requirements for sellers and service providers using Greenland.',
                'is_published' => true,
                'show_in_footer' => true,
                'footer_label' => 'Seller Terms',
                'sort_order' => 60,
                'requires_acceptance' => true,
                'acceptance_required_at_signup' => false,
                'acceptance_required_at_deposit' => false,
                'locale' => 'en',
            ],
            [
                'slug' => 'payments-currency-payouts',
                'title' => 'Payments, Currency and Payouts',
                'subtitle' => 'Payment confirmation, exchange rates, and payout disclosures',
                'summary' => 'How payment status, currency conversion, fees, refunds, and payout availability are presented.',
                'version' => '1.0',
                'content' => <<<'MARKDOWN'
# Payments, Currency and Payouts

This policy explains payment and currency information on Greenland. Available methods, currencies, provider services, fees, and countries depend on the transaction and the approvals in place. The amount and terms presented at checkout or in a payout request are specific to that transaction.

## 1. Payment confirmation

A payment is confirmed only after Greenland receives verified provider information or another documented confirmation. A successful browser redirect, receipt image, or customer message is not sufficient by itself. If a payment remains pending or its result is ambiguous, do not submit it again unless the Platform instructs you to do so.

Payment collection, order status, seller proceeds, and payout are separate events. A payment provider's acceptance of a transaction does not establish that it supports marketplace settlement, delayed release, stored balances, escrow, or custody.

## 2. Display currency and transaction currency

Greenland's default website display currency is USD. The amount charged, received, refunded, or paid out may use a different currency where that currency and payment method are supported. Your display-currency preference is informational and does not change the currency of funds held or a completed transaction.

Before confirming a transaction, review the actual charge currency and amount, fees, any displayed USD equivalent, and the transaction-specific quote or rate information. A displayed market or reference rate is informational and may not be the rate a bank, card network, payment provider, or payout provider will execute.

Where a transaction quote is provided, its rate, direction, fees, currency precision, and expiry should be shown before you confirm. Once accepted and recorded, the transaction's rate and amounts are not silently changed because a later reference rate changes. Refunds generally follow the original transaction and provider's supported process; any conversion difference or additional fee should be disclosed where applicable.

## 3. Deposits, balances, and fees

Deposits or platform balances may be offered only where the relevant feature is enabled and legally and provider-approved. A balance display is not a bank account, deposit guarantee, escrow, or custody service unless Greenland expressly identifies a regulated and approved arrangement for your location.

Payment, service, conversion, deposit, withdrawal, and payout fees vary by method, provider, currency, and location. The applicable fee should be shown before you confirm. Provider fees, bank charges, taxes, or intermediary deductions may also apply where disclosed or permitted by law.

## 4. Refunds and reversals

Refund eligibility and timing are described in the Marketplace, Order and Refund Policy, the order terms, and applicable law. A refund may be pending while the provider processes it. Greenland will distinguish an initiated refund from one confirmed as completed. Provider settlement, available funds, card-network timelines, and reconciliation can affect completion.

If a payment is reversed, disputed, or corrected by a provider, Greenland may investigate the related order and record an auditable adjustment. Posted financial records should not be silently edited; corrections should be made through documented reversal or adjustment entries.

## 5. Payouts

Payout availability depends on your country, verification status, payout destination, currency, provider approval, order status, risk review, applicable limits, and any required settlement period. A requested or approved payout is not necessarily submitted or completed. The Platform should show the payout state and any required action.

Keep payout details accurate and secure. A payout may be delayed, rejected, reviewed, or reversed by Greenland or a provider where necessary to verify the destination, investigate risk, comply with law, or correct an error. Notify support promptly if you do not recognize a payout or destination change.

## 6. Availability and updates

Provider candidates and currencies described in planning materials are not promises of current availability, prices, or approval. Check the live listing and transaction screen. If a method or currency is not available for your location, do not assume it can be used.

The current version and effective date appear on this page. Contact support with the transaction reference for payment, conversion, refund, or payout questions. Market-specific provider, fee, and legal disclosures should be shown before the affected transaction.
MARKDOWN,
                'content_format' => 'markdown',
                'meta_title' => 'Payments, Currency and Payouts',
                'meta_description' => 'Payment confirmation, exchange-rate, fee, refund, and payout information.',
                'is_published' => true,
                'show_in_footer' => true,
                'footer_label' => 'Payments',
                'sort_order' => 70,
                'requires_acceptance' => true,
                'acceptance_required_at_signup' => false,
                'acceptance_required_at_deposit' => true,
                'locale' => 'en',
            ],
        ];

        // Bump a policy's version whenever its terms change so acceptance can be renewed.
        foreach ($policies as $attributes) {
            $existingPolicy = Policy::withTrashed()
                ->where('slug', $attributes['slug'])
                ->first();

            $versionChanged = $existingPolicy === null
                || $existingPolicy->version !== $attributes['version'];

            $attributes['uuid'] = $existingPolicy?->uuid ?? (string) Str::uuid();
            $attributes['effective_date'] = $versionChanged
                ? now()->toDateString()
                : $existingPolicy->effective_date->toDateString();

            if ($versionChanged) {
                $attributes['last_reviewed_at'] = null;
            }

            $policy = Policy::withTrashed()->updateOrCreate(
                ['slug' => $attributes['slug']],
                $attributes,
            );

            if ($policy->trashed()) {
                $policy->restore();
            }
        }
    }
}
