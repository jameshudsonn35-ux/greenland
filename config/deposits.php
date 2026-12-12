<?php

use App\Services\Deposits\Adapters\FlutterwaveDepositGateway;
use App\Services\Deposits\Adapters\AdyenDepositGateway;
use App\Services\Deposits\Adapters\BraintreeDepositGateway;
use App\Services\Deposits\Adapters\CheckoutComDepositGateway;
use App\Services\Deposits\Adapters\CoinbaseBusinessDepositGateway;
use App\Services\Deposits\Adapters\ManualBankTransferDepositGateway;
use App\Services\Deposits\Adapters\MangoPayDepositGateway;
use App\Services\Deposits\Adapters\PaystackDepositGateway;
use App\Services\Deposits\Adapters\PayPalDepositGateway;
use App\Services\Deposits\Adapters\StripeDepositGateway;

return [
    // Only drivers listed here can take money. A gateway row whose driver is missing is never offered.
    'drivers' => [
        'paystack' => PaystackDepositGateway::class,
        'flutterwave' => FlutterwaveDepositGateway::class,
        'stripe' => StripeDepositGateway::class,
        'paypal' => PayPalDepositGateway::class,
        'adyen' => AdyenDepositGateway::class,
        'mangopay' => MangoPayDepositGateway::class,
        'checkout_com' => CheckoutComDepositGateway::class,
        'braintree' => BraintreeDepositGateway::class,
        'manual' => ManualBankTransferDepositGateway::class,
        'crypto_invoice' => CoinbaseBusinessDepositGateway::class,
    ],
    'base_urls' => [
        'paystack' => env('PAYSTACK_BASE_URL', 'https://api.paystack.co'),
        'flutterwave' => env('FLUTTERWAVE_BASE_URL', 'https://api.flutterwave.com/v3'),
        'stripe' => env('STRIPE_BASE_URL', 'https://api.stripe.com'),
        'paypal' => [
            'sandbox' => env('PAYPAL_SANDBOX_BASE_URL', 'https://api-m.sandbox.paypal.com'),
            'production' => env('PAYPAL_BASE_URL', 'https://api-m.paypal.com'),
        ],
        'adyen' => [
            'sandbox' => env('ADYEN_SANDBOX_BASE_URL', 'https://checkout-test.adyen.com/v71'),
            'production' => env('ADYEN_BASE_URL', ''),
        ],
        'mangopay' => [
            'sandbox' => env('MANGOPAY_SANDBOX_BASE_URL', 'https://api.sandbox.mangopay.com'),
            'production' => env('MANGOPAY_BASE_URL', 'https://api.mangopay.com'),
        ],
        'checkout_com' => [
            'sandbox' => env('CHECKOUT_COM_SANDBOX_BASE_URL', ''),
            'production' => env('CHECKOUT_COM_BASE_URL', ''),
        ],
        'braintree' => [
            'sandbox' => env('BRAINTREE_SANDBOX_BASE_URL', 'https://payments.sandbox.braintree-api.com/graphql'),
            'production' => env('BRAINTREE_BASE_URL', 'https://payments.braintree-api.com/graphql'),
        ],
        'crypto_invoice' => env('COINBASE_BUSINESS_BASE_URL', 'https://business.coinbase.com'),
    ],
    'checkout_hosts' => [
        'paystack' => ['paystack.com'],
        'flutterwave' => ['flutterwave.com'],
        'stripe' => ['checkout.stripe.com'],
        'paypal' => ['paypal.com'],
        'adyen' => ['adyen.com'],
        'mangopay' => ['mangopay.com'],
        'checkout_com' => ['checkout.com'],
        'crypto_invoice' => ['coinbase.com'],
    ],
    'http' => ['timeout' => 15, 'connect_timeout' => 5],
    'limits' => ['initiations_per_minute' => 5, 'max_open' => 5],
    'verify' => ['min_interval_seconds' => 8, 'reconcile_after_minutes' => 3, 'batch' => 100],
    'late_payment_hours' => 24,
    'reference_prefix' => 'GLD',

    /*
     | 'ready' means an adapter exists. Seeded rows remain inactive; configure account credentials, currency support,
     | commercial approval, bank instructions, and any provider-specific settings before enabling a gateway.
     */
    'catalog' => [
        [
            'slug' => 'paystack',
            'name' => 'Paystack',
            'driver' => 'paystack',
            'type' => 'card',
            'ready' => true,
            'sort' => 10,
            'currencies' => ['NGN'],
            'website' => 'https://paystack.com',
            'docs' => 'https://paystack.com/docs/',
            'credentials' => ['secret_key' => 'PAYSTACK_SECRET_KEY', 'public_key' => 'PAYSTACK_PUBLIC_KEY'],
            'webhook_ref' => 'PAYSTACK_SECRET_KEY',
            'description' => 'Pay with card, bank transfer or USSD.'
        ],
        [
            'slug' => 'flutterwave',
            'name' => 'Flutterwave',
            'driver' => 'flutterwave',
            'type' => 'card',
            'ready' => true,
            'sort' => 20,
            'currencies' => ['NGN'],
            'website' => 'https://flutterwave.com',
            'docs' => 'https://developer.flutterwave.com/',
            'credentials' => ['secret_key' => 'FLUTTERWAVE_SECRET_KEY'],
            'webhook_ref' => 'FLUTTERWAVE_WEBHOOK_SECRET',
            'description' => 'Pay with card, bank transfer or mobile money.'
        ],
        [
            'slug' => 'stripe',
            'name' => 'Stripe',
            'driver' => 'stripe',
            'type' => 'card',
            'ready' => true,
            'sort' => 30,
            'currencies' => [],
            'website' => 'https://stripe.com',
            'docs' => 'https://docs.stripe.com/',
            'credentials' => [
                'secret_key' => ['sandbox' => 'STRIPE_TEST_SECRET_KEY', 'production' => 'STRIPE_LIVE_SECRET_KEY'],
                'webhook_secret' => ['sandbox' => 'STRIPE_TEST_WEBHOOK_SECRET', 'production' => 'STRIPE_LIVE_WEBHOOK_SECRET'],
            ],
            'description' => 'Secure card payments through Stripe Checkout.'
        ],
        [
            'slug' => 'paypal',
            'name' => 'PayPal',
            'driver' => 'paypal',
            'type' => 'wallet',
            'ready' => true,
            'sort' => 40,
            'currencies' => [],
            'website' => 'https://www.paypal.com',
            'docs' => 'https://developer.paypal.com/docs/',
            'credentials' => [
                'client_id' => ['sandbox' => 'PAYPAL_SANDBOX_CLIENT_ID', 'production' => 'PAYPAL_CLIENT_ID'],
                'secret_key' => ['sandbox' => 'PAYPAL_SANDBOX_CLIENT_SECRET', 'production' => 'PAYPAL_CLIENT_SECRET'],
                'webhook_id' => ['sandbox' => 'PAYPAL_SANDBOX_WEBHOOK_ID', 'production' => 'PAYPAL_WEBHOOK_ID'],
            ],
            'description' => 'Pay with PayPal or an eligible card.'
        ],
        [
            'slug' => 'adyen',
            'name' => 'Adyen',
            'driver' => 'adyen',
            'type' => 'card',
            'ready' => true,
            'sort' => 50,
            'currencies' => [],
            'website' => 'https://adyen.com',
            'docs' => 'https://docs.adyen.com/',
            'credentials' => [
                'secret_key' => ['sandbox' => 'ADYEN_SANDBOX_API_KEY', 'production' => 'ADYEN_API_KEY'],
                'merchant_account' => ['sandbox' => 'ADYEN_SANDBOX_MERCHANT_ACCOUNT', 'production' => 'ADYEN_MERCHANT_ACCOUNT'],
                'webhook_secret' => ['sandbox' => 'ADYEN_SANDBOX_WEBHOOK_HMAC_KEY', 'production' => 'ADYEN_WEBHOOK_HMAC_KEY'],
            ],
            'description' => 'Secure card and local payment methods through Adyen.'
        ],
        [
            'slug' => 'mangopay',
            'name' => 'MANGOPAY',
            'driver' => 'mangopay',
            'type' => 'card',
            'ready' => true,
            'sort' => 60,
            'currencies' => [],
            'website' => 'https://mangopay.com',
            'docs' => 'https://docs.mangopay.com/',
            'credentials' => [
                'client_id' => ['sandbox' => 'MANGOPAY_SANDBOX_CLIENT_ID', 'production' => 'MANGOPAY_CLIENT_ID'],
                'secret_key' => ['sandbox' => 'MANGOPAY_SANDBOX_CLIENT_SECRET', 'production' => 'MANGOPAY_CLIENT_SECRET'],
            ],
            'description' => 'Hosted card payments through MANGOPAY.'
        ],
        [
            'slug' => 'checkout-com',
            'name' => 'Checkout.com',
            'driver' => 'checkout_com',
            'type' => 'card',
            'ready' => true,
            'sort' => 70,
            'currencies' => [],
            'website' => 'https://checkout.com',
            'docs' => 'https://www.checkout.com/docs',
            'credentials' => [
                'secret_key' => ['sandbox' => 'CHECKOUT_COM_SANDBOX_SECRET_KEY', 'production' => 'CHECKOUT_COM_SECRET_KEY'],
                'webhook_secret' => ['sandbox' => 'CHECKOUT_COM_SANDBOX_WEBHOOK_SECRET', 'production' => 'CHECKOUT_COM_WEBHOOK_SECRET'],
            ],
            'description' => 'Hosted card payments through Checkout.com.'
        ],
        [
            'slug' => 'braintree',
            'name' => 'Braintree',
            'driver' => 'braintree',
            'type' => 'card',
            'ready' => true,
            'sort' => 80,
            'currencies' => [],
            'website' => 'https://www.braintreepayments.com',
            'docs' => 'https://developer.paypal.com/braintree/docs/',
            'credentials' => [
                'public_key' => ['sandbox' => 'BRAINTREE_SANDBOX_PUBLIC_KEY', 'production' => 'BRAINTREE_PUBLIC_KEY'],
                'secret_key' => ['sandbox' => 'BRAINTREE_SANDBOX_PRIVATE_KEY', 'production' => 'BRAINTREE_PRIVATE_KEY'],
            ],
            'supports_webhooks' => false,
            'description' => 'Secure card payments using Braintree Hosted Fields.'
        ],
        [
            'slug' => 'bank-transfer',
            'name' => 'Bank transfer',
            'driver' => 'manual',
            'type' => 'bank_transfer',
            'ready' => true,
            'sort' => 90,
            'currencies' => [],
            'website' => 'https://www.bankofamerica.com',
            'docs' => null,
            'credentials' => [],
            'supports_webhooks' => false,
            'requires_proof' => true,
            'deposit_needs_approval' => true,
            'description' => 'Pay by bank transfer and upload proof for staff review.'
        ],
        [
            'slug' => 'crypto',
            'name' => 'Crypto',
            'driver' => 'crypto_invoice',
            'type' => 'crypto',
            'ready' => true,
            'sort' => 100,
            'currencies' => [],
            'website' => 'https://www.coinbase.com/business',
            'docs' => 'https://docs.cdp.coinbase.com/commerce-onchain/docs',
            'credentials' => [
                'key_id' => ['sandbox' => 'COINBASE_SANDBOX_CDP_KEY_ID', 'production' => 'COINBASE_CDP_KEY_ID'],
                'secret_key' => ['sandbox' => 'COINBASE_SANDBOX_CDP_PRIVATE_KEY', 'production' => 'COINBASE_CDP_PRIVATE_KEY'],
                'webhook_secret' => ['sandbox' => 'COINBASE_SANDBOX_BUSINESS_WEBHOOK_SECRET', 'production' => 'COINBASE_BUSINESS_WEBHOOK_SECRET'],
            ],
            'description' => 'Crypto checkout through Coinbase Business Checkouts.'
        ],
    ],
];