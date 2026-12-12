<?php

use App\Notifications\AccountTemporarilyLocked;
use App\Notifications\GiftCardOrderNotification;
use App\Notifications\P2pOrderNotification;
use App\Notifications\PremiumOrderNotification;

$monthlyPlanPrices = [
    'starter' => env('GREENLAND_PLAN_STARTER_MONTHLY_PRICE', '10.00'),
    'professional' => env('GREENLAND_PLAN_PROFESSIONAL_MONTHLY_PRICE', '25.00'),
    'business' => env('GREENLAND_PLAN_BUSINESS_MONTHLY_PRICE', '60.00'),
];

$yearlyPlanPrices = [
    'starter' => env('GREENLAND_PLAN_STARTER_YEARLY_PRICE'),
    'professional' => env('GREENLAND_PLAN_PROFESSIONAL_YEARLY_PRICE'),
    'business' => env('GREENLAND_PLAN_BUSINESS_YEARLY_PRICE'),
];

$planCommissionRates = [
    'starter' => env('GREENLAND_PLAN_STARTER_COMMISSION_PERCENT', '10.0000'),
    'professional' => env('GREENLAND_PLAN_PROFESSIONAL_COMMISSION_PERCENT', '10.0000'),
    'business' => env('GREENLAND_PLAN_BUSINESS_COMMISSION_PERCENT', '10.0000'),
];

$sellerPlans = [
    [
        'slug' => 'starter',
        'name' => 'Starter',
        'description' => 'The essentials for an independent seller getting started.',
        'icon' => 'store',
        'color' => '#16a34a',
        'is_active' => true,
        'is_public' => true,
        'is_popular' => false,
        'sort_order' => 10,
        'commission_rate' => $planCommissionRates['starter'],
        'trial_days' => 0,
        'grace_days' => 3,
        'monthly_price_label' => '$'.$monthlyPlanPrices['starter'].' / month',
        'prices' => [
            ['billing_cycle' => 'monthly', 'currency_code' => 'USD', 'amount' => $monthlyPlanPrices['starter']],
            ['billing_cycle' => 'yearly', 'currency_code' => 'USD', 'amount' => $yearlyPlanPrices['starter']],
        ],
        'features' => [
            ['feature_key' => 'active_listings', 'label' => 'Active listings', 'value_type' => 'limit', 'limit_value' => 10, 'is_unlimited' => false, 'sort_order' => 10],
            ['feature_key' => 'stories_per_month', 'label' => 'Stories per month', 'value_type' => 'limit', 'limit_value' => 5, 'is_unlimited' => false, 'sort_order' => 20],
            ['feature_key' => 'featured_placement', 'label' => 'Featured placement', 'value_type' => 'boolean', 'bool_value' => false, 'sort_order' => 30],
            ['feature_key' => 'order_chat', 'label' => 'Order chat', 'value_type' => 'boolean', 'bool_value' => true, 'sort_order' => 40],
            ['feature_key' => 'marketplace_reviews', 'label' => 'Marketplace reviews', 'value_type' => 'boolean', 'bool_value' => true, 'sort_order' => 50],
            ['feature_key' => 'p2p_listings', 'label' => 'P2P sell offers', 'value_type' => 'boolean', 'bool_value' => true, 'sort_order' => 60],
            ['feature_key' => 'gift_card_listings', 'label' => 'Gift-card sell offers', 'value_type' => 'boolean', 'bool_value' => true, 'sort_order' => 70],
        ],
    ],
    [
        'slug' => 'professional',
        'name' => 'Professional',
        'description' => 'More room to grow your catalogue and promote your offers.',
        'icon' => 'zap',
        'color' => '#0ea5e9',
        'is_active' => true,
        'is_public' => true,
        'is_popular' => true,
        'sort_order' => 20,
        'commission_rate' => $planCommissionRates['professional'],
        'trial_days' => 0,
        'grace_days' => 3,
        'monthly_price_label' => '$'.$monthlyPlanPrices['professional'].' / month',
        'prices' => [
            ['billing_cycle' => 'monthly', 'currency_code' => 'USD', 'amount' => $monthlyPlanPrices['professional']],
            ['billing_cycle' => 'yearly', 'currency_code' => 'USD', 'amount' => $yearlyPlanPrices['professional']],
        ],
        'features' => [
            ['feature_key' => 'active_listings', 'label' => 'Active listings', 'value_type' => 'limit', 'limit_value' => 50, 'is_unlimited' => false, 'sort_order' => 10],
            ['feature_key' => 'stories_per_month', 'label' => 'Stories per month', 'value_type' => 'limit', 'limit_value' => 25, 'is_unlimited' => false, 'sort_order' => 20],
            ['feature_key' => 'featured_placement', 'label' => 'Featured placement', 'value_type' => 'boolean', 'bool_value' => true, 'sort_order' => 30],
            ['feature_key' => 'order_chat', 'label' => 'Order chat', 'value_type' => 'boolean', 'bool_value' => true, 'sort_order' => 40],
            ['feature_key' => 'marketplace_reviews', 'label' => 'Marketplace reviews', 'value_type' => 'boolean', 'bool_value' => true, 'sort_order' => 50],
            ['feature_key' => 'p2p_listings', 'label' => 'P2P sell offers', 'value_type' => 'boolean', 'bool_value' => true, 'sort_order' => 60],
            ['feature_key' => 'gift_card_listings', 'label' => 'Gift-card sell offers', 'value_type' => 'boolean', 'bool_value' => true, 'sort_order' => 70],
        ],
    ],
    [
        'slug' => 'business',
        'name' => 'Business',
        'description' => 'Room to manage a larger catalogue and a steady content schedule.',
        'icon' => 'shopping-bag',
        'color' => '#8b5cf6',
        'is_active' => true,
        'is_public' => true,
        'is_popular' => false,
        'sort_order' => 30,
        'commission_rate' => $planCommissionRates['business'],
        'trial_days' => 0,
        'grace_days' => 3,
        'monthly_price_label' => '$'.$monthlyPlanPrices['business'].' / month',
        'prices' => [
            ['billing_cycle' => 'monthly', 'currency_code' => 'USD', 'amount' => $monthlyPlanPrices['business']],
            ['billing_cycle' => 'yearly', 'currency_code' => 'USD', 'amount' => $yearlyPlanPrices['business']],
        ],
        'features' => [
            ['feature_key' => 'active_listings', 'label' => 'Active listings', 'value_type' => 'limit', 'limit_value' => null, 'is_unlimited' => true, 'sort_order' => 10],
            ['feature_key' => 'stories_per_month', 'label' => 'Stories per month', 'value_type' => 'limit', 'limit_value' => null, 'is_unlimited' => true, 'sort_order' => 20],
            ['feature_key' => 'featured_placement', 'label' => 'Featured placement', 'value_type' => 'boolean', 'bool_value' => true, 'sort_order' => 30],
            ['feature_key' => 'order_chat', 'label' => 'Order chat', 'value_type' => 'boolean', 'bool_value' => true, 'sort_order' => 40],
            ['feature_key' => 'marketplace_reviews', 'label' => 'Marketplace reviews', 'value_type' => 'boolean', 'bool_value' => true, 'sort_order' => 50],
            ['feature_key' => 'p2p_listings', 'label' => 'P2P sell offers', 'value_type' => 'boolean', 'bool_value' => true, 'sort_order' => 60],
            ['feature_key' => 'gift_card_listings', 'label' => 'Gift-card sell offers', 'value_type' => 'boolean', 'bool_value' => true, 'sort_order' => 70],
        ],
    ],
];

return [
    'seller_plans' => $sellerPlans,
    'business_onboarding' => [
        'eyebrow' => 'Greenland for business',
        'title' => 'Build a trusted business on Greenland.',
        'description' => 'Create your storefront, showcase what you offer, and manage customer activity from one business dashboard. Choose a seller plan to get started; the plan price is charged from your wallet.',
        'benefits' => [
            [
                'icon' => 'building-storefront',
                'title' => 'A storefront that is yours',
                'description' => 'Set your store name, public link, country, and a clear introduction for customers.',
            ],
            [
                'icon' => 'shopping-bag',
                'title' => 'Tools to grow your sales',
                'description' => 'Your plan includes listing and promotion features for selling across Greenland.',
            ],
            [
                'icon' => 'shield-check',
                'title' => 'A safer marketplace',
                'description' => 'Customer payments use the platform’s order-protection flow, with clear delivery and support expectations.',
            ],
        ],
        'verification' => [
            'title' => 'Verify your identity',
            'description' => 'Identity verification helps build trust with customers. Start now or return from account settings later; some seller features require approval.',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Auth panel (left side of login / register screens)
    |
    */
    'auth_panel' => [
        'image' => 'https://images.pexels.com/photos/7439763/pexels-photo-7439763.jpeg',

        'headline' => 'One marketplace for every digital service.',

        'description' => 'Buy and sell digital products, subscriptions, gift cards and online services from verified sellers, all from one account.',

        'points' => [
            [
                'icon' => 'shield-check',
                'title' => 'Verified sellers',
                'text' => 'Sellers complete identity checks before they can publish listings.',
            ],
            [
                'icon' => 'lock-closed',
                'title' => 'Order protection',
                'text' => 'Every order has a delivery deadline, a review window and a dispute process.',
            ],
            [
                'icon' => 'wallet',
                'title' => 'Multi-currency wallet',
                'text' => 'View balances in USD or your local currency, with the rate shown before you pay.',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Cookie consent banner
    */
    'cookie_consent' => [
        'banner' => [
            'title' => 'We use cookies',
            'description' => 'We use cookies to keep you signed in, remember your preferences, and understand how :site_name is used. Read our',
            'policy_link' => 'Cookie Policy',
        ],

        'customize' => [
            'title' => 'Customize your choices',
            'description' => 'Choose which categories of cookies you allow.',
            'close' => 'Close customization',
        ],

        'categories' => [
            'necessary' => [
                'title' => 'Strictly necessary',
                'badge' => 'Required',
                'description' => 'Required for the platform to work — signing in, keeping your session, protecting against fraud, and remembering your theme.',
                'always_on' => 'Always on',
            ],
            'preferences' => [
                'title' => 'Preferences',
                'description' => 'Remember choices like your currency, language, and any tips you have dismissed.',
            ],
            'analytics' => [
                'title' => 'Analytics',
                'description' => 'Help us understand how the platform is used so we can improve it. We never sell this data.',
            ],
            'marketing' => [
                'title' => 'Marketing',
                'description' => 'Measure the effectiveness of our advertising and show you relevant content on other platforms.',
            ],
        ],

        'actions' => [
            'reject_all' => 'Reject all',
            'customize' => 'Customize',
            'accept_all' => 'Accept all',
            'save_preferences' => 'Save preferences',
        ],
    ],

    'public_header' => [

        // Dismissible bar above the header. Change 'id' to show it again to people who closed it.
        'announcement' => [
            'enabled' => true,
            'id' => 'p2p-preview-1',
            'message' => 'Crypto P2P is coming. See the preview.',
            'link_label' => 'Take a look',
            'link_url' => '/crypto-p2p',
            'dismissible' => true,
        ],

        // type: link | menu | mega. 'match' = URL patterns that mark the item as the current page.
        'nav' => [
            ['id' => 'services', 'label' => 'Services', 'type' => 'mega', 'menu' => 'services', 'match' => ['services', 'services/*']],
            ['id' => 'p2p', 'label' => 'Crypto P2P', 'type' => 'link', 'url' => '/crypto-p2p', 'badge' => 'Preview', 'match' => ['crypto-p2p', 'crypto-p2p/*']],
            ['id' => 'business', 'label' => 'For business', 'type' => 'menu', 'menu' => 'business', 'match' => ['business', 'business/*']],
            ['id' => 'resources', 'label' => 'Resources', 'type' => 'menu', 'menu' => 'resources', 'match' => ['help', 'help/*', 'safety', 'status', 'legal', 'legal/*']],
        ],

        // Item keys: label, description, route|url, icon (a Flux icon name), tone, soon, enabled.
        // tone: primary | success | info | warning | danger | purple | pink | muted
        'menus' => [
            'services' => [
                'label' => 'Services',
                'items' => [
                    ['label' => 'Social marketing', 'description' => 'Grow your profiles', 'url' => '/services/social', 'icon' => 'chart-bar', 'tone' => 'primary'],
                    ['label' => 'Temporary numbers', 'description' => 'Receive verification codes', 'url' => '/services/numbers', 'icon' => 'device-phone-mobile', 'tone' => 'info'],
                    ['label' => 'eSIM and data', 'description' => 'Stay online abroad', 'url' => '/services/esim', 'icon' => 'signal', 'tone' => 'purple'],
                    ['label' => 'Gift cards', 'description' => 'Digital cards, instant codes', 'url' => '/services/gift-cards', 'icon' => 'gift', 'tone' => 'warning'],
                    ['label' => 'Proxies', 'description' => 'Residential, datacenter, ISP', 'url' => '/services/proxies', 'icon' => 'server-stack', 'tone' => 'success'],
                    ['label' => 'Domains', 'description' => 'Search and register', 'url' => '/services/domains', 'icon' => 'globe-alt', 'tone' => 'primary'],
                    ['label' => 'Websites built for you', 'description' => 'Designed by our team', 'url' => '/services/websites', 'icon' => 'paint-brush', 'tone' => 'purple'],
                    ['label' => 'Freelance work', 'description' => 'Hire and pay by milestone', 'url' => '/services/freelance', 'icon' => 'users', 'tone' => 'pink'],
                    ['label' => 'Mobile top-ups', 'description' => 'Airtime and data, anywhere', 'url' => '/services/top-ups', 'icon' => 'bolt', 'tone' => 'warning'],
                ],
                'footer_intro' => 'Not sure where to start?',
                'footer' => [
                    ['label' => 'Browse all services', 'url' => '/services'],
                    ['label' => 'Compare seller plans', 'url' => '/pricing'],
                ],
                // Promo card beside the mega menu. Have counsel review the wording before launch, or set enabled to false.
                'feature' => [
                    'enabled' => true,
                    'chip' => 'Preview',
                    'icon' => 'arrows-right-left',
                    'title' => 'Trade crypto with people you can verify',
                    'body' => 'A locked rate, a chat on every trade and a dispute button.',
                    'cta_label' => 'See the preview',
                    'url' => '/crypto-p2p',
                ],
            ],

            'business' => [
                'label' => 'For business',
                'items' => [
                    ['label' => 'Business account', 'description' => 'Its own balance, storefront and chat', 'url' => '/business', 'icon' => 'building-storefront', 'tone' => 'primary'],
                    ['label' => 'Seller plans', 'description' => 'Starter, Professional, Business', 'url' => '/pricing', 'icon' => 'tag', 'tone' => 'warning'],
                    ['label' => 'Payouts', 'description' => 'Withdraw to your account', 'url' => '/business/payouts', 'icon' => 'banknotes', 'tone' => 'info'],
                    ['label' => 'API and webhooks', 'description' => 'Order events sent to your server', 'icon' => 'link', 'tone' => 'purple', 'soon' => true],
                ],
                'cta' => ['text' => 'Ready to sell?', 'label' => 'Open a business account', 'url' => '/business'],
            ],

            'resources' => [
                'label' => 'Help',
                'items' => [
                    ['label' => 'Help center', 'description' => 'Guides and answers', 'url' => '/help', 'icon' => 'question-mark-circle', 'tone' => 'primary'],
                    ['label' => 'Safety and rules', 'description' => 'How we keep trades clean', 'url' => '/safety', 'icon' => 'shield-check', 'tone' => 'success'],
                    ['label' => 'System status', 'description' => 'Monitoring coverage and service updates', 'url' => '/status', 'icon' => 'chart-bar-square', 'tone' => 'info'],
                    ['label' => 'Legal and policies', 'description' => 'Terms, privacy and refunds', 'url' => '/legal', 'icon' => 'document-text', 'tone' => 'muted'],
                ],
            ],
        ],

        // Search palette (Ctrl or Cmd + K). It lists every menu item above, plus these extra pages.
        'search' => [
            'enabled' => true,
            'pages_label' => 'Pages',
            'pages' => [
                ['label' => 'Crypto P2P', 'description' => 'Preview of verified person-to-person trading', 'url' => '/crypto-p2p', 'icon' => 'arrows-right-left', 'tone' => 'success'],
                ['label' => 'Business account', 'description' => 'A storefront, business balance and order tools', 'url' => '/business', 'icon' => 'building-storefront', 'tone' => 'primary'],
                ['label' => 'Safety and rules', 'description' => 'Protect your account and understand order safety', 'url' => '/safety', 'icon' => 'shield-check', 'tone' => 'success'],
                ['label' => 'All services', 'description' => 'Explore the Greenland service catalog', 'url' => '/services', 'icon' => 'globe-alt', 'tone' => 'primary'],
                ['label' => 'Create an account', 'description' => 'Join Greenland for free', 'route' => 'register', 'icon' => 'user-plus', 'tone' => 'primary'],
                ['label' => 'Sign in', 'description' => 'Go to your account', 'route' => 'login', 'icon' => 'user-circle', 'tone' => 'info'],
            ],
        ],
    ],

    'app_shell' => [
        'workspaces' => [
            'personal' => [
                'label' => 'Personal',
                'description' => '',
                'icon' => 'user-round',
            ],
            'business' => [
                'label' => 'Business',
                'description' => '',
                'icon' => 'briefcase-business',
            ],
        ],
        'navigation' => [
            'personal' => [
                [
                    'title' => 'Your space',
                    'icon' => 'layout-dashboard',
                    'description' => 'Open your account workspace and recent activity.',
                    'items' => [
                        ['label' => 'Overview', 'description' => 'A snapshot of your account.', 'icon' => 'layout-dashboard', 'route' => 'dashboard'],
                        ['label' => 'Marketplace', 'description' => 'Discover products and services from verified sellers.', 'icon' => 'store', 'route' => 'marketplace.index', 'active_routes' => ['marketplace.*', 'product.show', 'store.show']],
                        ['label' => 'P2P crypto', 'description' => 'Buy or sell crypto with peer-to-peer offers.', 'icon' => 'arrow-left-right', 'route' => 'p2p.market', 'active_routes' => ['p2p.*']],
                        ['label' => 'Gift cards', 'description' => 'Purchase and manage digital gift cards.', 'icon' => 'gift', 'route' => 'giftcards', 'active_routes' => ['giftcards.*']],
                    ],
                ],
                [
                    'title' => 'Services',
                    'icon' => 'store',
                    'description' => 'Browse digital products and on-demand services.',
                    'items' => [
                        ['label' => 'Ready-made websites', 'description' => 'Buy established or prebuilt website assets.', 'icon' => 'panels-top-left', 'route' => 'websites.index', 'active_routes' => ['websites.index', 'websites.show', 'websites.projects', 'websites.project', 'websites.project.deliverable']],
                        ['label' => 'Gifting', 'description' => 'Send Gift to your loved ones', 'icon' => 'gift', 'route' => 'gift.index', 'active_routes' => ['gift.*']],
                        ['label' => 'Social media boosting', 'description' => 'Increase engagement across supported platforms.', 'icon' => 'rocket', 'route' => 'boost.new', 'active_routes' => ['boost.*']],
                        ['label' => 'Temporary numbers', 'description' => 'Use virtual numbers for verification and privacy.', 'icon' => 'smartphone', 'route' => 'numbers.index'],
                        ['label' => 'Proxy services', 'description' => 'Purchase and manage approved proxy access.', 'icon' => 'shield-check', 'route' => 'proxies.index', 'active_routes' => ['proxies.*']],
                        ['label' => 'Premium subscriptions', 'description' => 'Purchase supported digital subscriptions.', 'icon' => 'sparkles', 'route' => 'premium', 'active_routes' => ['premium.*']],
                        ['label' => 'Airtime & data', 'description' => 'Top up mobile airtime and data worldwide.', 'icon' => 'smartphone-charging', 'route' => 'topups.index'],
                        ['label' => 'Bill payments', 'description' => 'Pay supported utilities and recurring bills.', 'icon' => 'receipt-text', 'route' => 'bill-payments.index'],
                        ['label' => 'Gaming & entertainment', 'description' => 'Purchase gaming credits and entertainment vouchers.', 'icon' => 'gamepad-2', 'route' => 'gaming.index'],
                    ],
                ],
                [
                    'title' => 'Business tools',
                    'icon' => 'briefcase-business',
                    'description' => 'Get support for websites, freelance work and growth.',
                    'items' => [
                        ['label' => 'Website development', 'description' => 'Request a custom website project.', 'icon' => 'code-xml', 'route' => 'websites.request', 'active_routes' => ['websites.request']],
                        ['label' => 'Domains & hosting', 'description' => 'Manage domains, hosting and business email.', 'icon' => 'globe', 'route' => 'domains.index', 'active_routes' => ['domains.*']],
                        ['label' => 'Freelance services', 'description' => 'Hire professionals for design, writing and development.', 'icon' => 'users-round', 'route' => 'freelance.index'],
                        ['label' => 'Business packages', 'description' => 'Start with bundled branding and website resources.', 'icon' => 'package-open', 'route' => 'business-packages.index'],
                        ['label' => 'Business tools', 'description' => 'Find useful digital tools for day-to-day work.', 'icon' => 'wrench', 'route' => 'business-tools.index'],
                    ],
                ],
                [
                    'title' => 'Account',
                    'icon' => 'user-round',
                    'description' => 'Track purchases, payments and account preferences.',
                    'items' => [
                        ['label' => 'My orders', 'description' => 'Track deliveries and order progress.', 'icon' => 'package-check', 'route' => 'orders', 'active_routes' => ['orders', 'orders.*']],
                        ['label' => 'Messages', 'description' => 'Chat with sellers and get order support.', 'icon' => 'messages-square', 'route' => 'messages', 'active_routes' => ['messages', 'messages.*']],
                        ['label' => 'Wallet', 'description' => 'View balances, deposits and withdrawals.', 'icon' => 'wallet', 'route' => 'wallet', 'active_routes' => ['wallet', 'wallet.*']],
                        ['label' => 'Saved', 'description' => 'Revisit listings and services you saved.', 'icon' => 'bookmark', 'route' => 'saved'],
                        ['label' => 'Refer & earn', 'description' => 'Invite people and track referral rewards.', 'icon' => 'users', 'route' => 'referral'],
                        ['label' => 'Notifications', 'description' => 'Review account and activity updates.', 'icon' => 'bell', 'route' => 'notifications'],
                        ['label' => 'Support', 'description' => 'Get help with your account or orders.', 'icon' => 'circle-help', 'route' => 'support.index'],
                        ['label' => 'Settings', 'description' => 'Manage profile, security and preferences.', 'icon' => 'settings-2', 'route' => 'profile.edit', 'active_routes' => ['profile.edit', 'appearance.edit', 'security.edit']],
                    ],
                ],
            ],
            'business' => [
                [
                    'title' => 'Business home',
                    'icon' => 'layout-dashboard',
                    'description' => 'A dedicated workspace for running your Greenland business.',
                    'items' => [
                        ['label' => 'Overview', 'description' => 'Your business workspace at a glance.', 'icon' => 'layout-dashboard', 'route' => 'seller.dashboard', 'active_routes' => ['seller.dashboard']],
                        ['label' => 'Products', 'description' => 'Create and manage your offers.', 'icon' => 'boxes', 'route' => 'seller.products.index', 'active_routes' => ['seller.products.*']],
                        ['label' => 'P2P sell offers', 'description' => 'Post crypto sell offers and manage buyer orders.', 'icon' => 'arrow-left-right', 'route' => 'merchant.p2p.ads', 'active_routes' => ['merchant.p2p.ads', 'merchant.p2p.orders', 'merchant.p2p.order']],
                        ['label' => 'Gift-card offers', 'description' => 'Create and manage your gift-card selling offers.', 'icon' => 'gift', 'route' => 'giftcards.merchant-offers', 'active_routes' => ['giftcards.merchant-offers']],
                    ],
                ],
                [
                    'title' => 'Fulfillment',
                    'icon' => 'package-check',
                    'description' => 'Keep orders moving and customer conversations organized.',
                    'items' => [
                        ['label' => 'Customer orders', 'description' => 'Review work in progress and completed orders.', 'icon' => 'package-check', 'route' => 'seller.orders.index', 'active_routes' => ['seller.orders.*']],
                        ['label' => 'Gift-card orders', 'description' => 'Deliver cards and track buyer confirmations.', 'icon' => 'gift', 'route' => 'seller.giftcards.orders', 'active_routes' => ['seller.giftcards.orders']],
                        ['label' => 'Customer messages', 'description' => 'Reply to service and order conversations.', 'icon' => 'messages-square', 'route' => 'seller.conversations.index', 'active_routes' => ['seller.conversations.*']],
                        ['label' => 'Reviews', 'description' => 'Read feedback from your customers.', 'icon' => 'star', 'route' => 'seller.reviews.index', 'active_routes' => ['seller.reviews.*']],
                    ],
                ],
                [
                    'title' => 'Earnings & growth',
                    'icon' => 'chart-no-axes-combined',
                    'description' => 'Understand your earnings, plan and business performance.',
                    'items' => [
                        ['label' => 'Business wallet', 'description' => 'Review available and pending earnings.', 'icon' => 'wallet', 'route' => 'seller.wallet'],
                        ['label' => 'Payouts', 'description' => 'Manage payout methods and requests.', 'icon' => 'landmark', 'route' => 'seller.payouts.index', 'active_routes' => ['seller.payouts.*']],
                        ['label' => 'Seller plan', 'description' => 'Review plan features and usage.', 'icon' => 'badge-check', 'route' => 'seller.plan'],
                        ['label' => 'Analytics', 'description' => 'See how your store is performing.', 'icon' => 'chart-no-axes-combined', 'route' => 'seller.analytics'],
                        ['label' => 'Stories & promotions', 'description' => 'Share updates and highlight your offers.', 'icon' => 'megaphone', 'route' => 'seller.stories.index', 'active_routes' => ['seller.stories.*']],
                    ],
                ],
                [
                    'title' => 'Business settings',
                    'icon' => 'settings-2',
                    'description' => 'Keep your seller details and account preferences current.',
                    'items' => [
                        ['label' => 'Store profile', 'description' => 'Manage your public seller identity.', 'icon' => 'store', 'route' => 'seller.profile.edit', 'active_routes' => ['seller.profile.*']],
                        ['label' => 'P2P merchant profile', 'description' => 'Manage your P2P identity, application status and performance.', 'icon' => 'user-round', 'route' => 'merchant.p2p.profile', 'active_routes' => ['merchant.p2p.profile']],
                        ['label' => 'Gift-card seller profile', 'description' => 'Review your account identity, storefront and gift-card selling requirements.', 'icon' => 'gift', 'route' => 'seller.giftcards.profile', 'active_routes' => ['seller.giftcards.profile']],
                        ['label' => 'Business settings', 'description' => 'Manage verification and business preferences.', 'icon' => 'settings-2', 'route' => 'seller.settings'],
                    ],
                ],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Wallet page
    |--------------------------------------------------------------------------
    | routes: candidate route names, first one that exists wins. A button whose
    | route doesn't exist yet is shown disabled instead of breaking the page.
    */
    'wallet' => [
        'per_page' => 15,
        'routes' => [
            'deposit' => ['wallet.deposit.index', 'wallet.deposit'],
            'withdraw' => ['wallet.withdraw.index', 'wallet.withdraw'],
            'browse' => ['marketplace', 'marketplace.index', 'services'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Refer & Earn
    |--------------------------------------------------------------------------
    | link_template: {url} = site root, {code} = the referral code. Must match what
    |                the CaptureReferral middleware reads.
    | defaults:      used only when a referrals.* admin setting has no stored value.
    */
    'referrals' => [
        'per_page' => 10,
        'code_length' => 8,
        'link_template' => '{url}/register?ref={code}',

        'defaults' => [
            'enabled' => false,
            'reward_amount' => '5',
            'reward_currency' => 'USD',
            'seller_reward_amount' => '25',
            'qualifying_events' => ['first_completed_order', 'seller_verified'],
            'reward_hold_days' => 7,
            'attribution_days' => 30,
            'max_rewards_per_user' => 0,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Notifications page
    |--------------------------------------------------------------------------
    | types: which notification classes belong to which category (the page shows
    |        an icon and a filter chip from this). Class names that don't exist yet
    |        are harmless: matching is a plain string comparison on notifications.type.
    |        A class that isn't listed shows under "General".
    */
    'notifications' => [
        'per_page' => 15,

        'types' => [
            'orders' => [
                'App\Notifications\Orders\OrderPlaced',
                'App\Notifications\Orders\OrderDelivered',
                'App\Notifications\Orders\OrderDisputed',
                GiftCardOrderNotification::class,
                P2pOrderNotification::class,
                PremiumOrderNotification::class,
            ],
            'wallet' => [
                'App\Notifications\Wallet\DepositConfirmed',
                'App\Notifications\Wallet\WithdrawalProcessed',
                'App\Notifications\Wallet\ReferralRewardPaid',
            ],
            'messages' => [
                'App\Notifications\Messages\NewMessage',
            ],
            'merchant' => [
                'App\Notifications\Merchant\KycApproved',
                'App\Notifications\Merchant\PlanRenewalFailed',
            ],
            'security' => [
                AccountTemporarilyLocked::class,
                'App\Notifications\Security\NewDeviceLogin',
            ],
            'promo' => [
                'App\Notifications\Promotions\NewAnnouncement',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Public footer defaults
    |--------------------------------------------------------------------------
    */
    'public_footer' => [
        'columns' => [
            [
                'label' => 'Explore',
                'items' => [
                    ['label' => 'Browse all services', 'url' => '/services'],
                    ['label' => 'Crypto P2P', 'url' => '/crypto-p2p'],
                    ['label' => 'Pricing', 'url' => '/pricing'],
                ],
            ],
            [
                'label' => 'Services',
                'items' => [
                    ['label' => 'Social marketing', 'url' => '/services/social'],
                    ['label' => 'Temporary numbers', 'url' => '/services/numbers'],
                    ['label' => 'eSIM and data', 'url' => '/services/esim'],
                    ['label' => 'Gift cards', 'url' => '/services/gift-cards'],
                    ['label' => 'Proxies', 'url' => '/services/proxies'],
                    ['label' => 'Domains', 'url' => '/services/domains'],
                    ['label' => 'Websites built for you', 'url' => '/services/websites'],
                    ['label' => 'Freelance work', 'url' => '/services/freelance'],
                    ['label' => 'Mobile top-ups', 'url' => '/services/top-ups'],
                ],
            ],
            [
                'label' => 'For business',
                'items' => [
                    ['label' => 'Business account', 'url' => '/business'],
                    ['label' => 'Seller plans', 'url' => '/pricing'],
                    ['label' => 'Payouts', 'url' => '/business/payouts'],
                ],
            ],
            [
                'label' => 'Resources',
                'items' => [
                    ['label' => 'Help center', 'url' => '/help'],
                    ['label' => 'Safety and rules', 'url' => '/safety'],
                    ['label' => 'System status', 'url' => '/status'],
                    ['label' => 'Legal and policies', 'url' => '/legal'],
                ],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Home page sections
    */
    'home' => [
        'hero' => [
            'label' => 'Greenland services',
            'autoplay' => true,
            'interval' => 7000,   // milliseconds, clamped to 3000-20000
            'image' => null,      // optional fallback background for every slide
            'disclaimer' => 'Preview with demo data. Prices and availability are examples only.',

            'slides' => [
                [
                    'key' => 'Social marketing',
                    'badge' => 'Social marketing',
                    'title' => 'Promote your profiles with services you can compare first',
                    'description' => 'Pick a platform, see the delivery estimate, refill terms and quality notes, then order from verified providers. We never ask for your password.',
                    'image' => 'https://images.pexels.com/photos/7989131/pexels-photo-7989131.jpeg',
                    'from' => '#16a34a',
                    'to' => '#065f46',
                    'cta' => ['label' => 'Browse services', 'url' => '/services/social'],
                    'cta2' => ['label' => 'How it works', 'url' => '#how'],
                    'screen' => [
                        'app' => 'Social boost',
                        'head' => 'Choose a service',
                        'chips' => ['Instagram', 'TikTok', 'YouTube'],
                        'rows' => [
                            ['title' => 'Followers', 'meta' => '0–30 min start · 30-day refill', 'price' => '$2.90 / 1K'],
                            ['title' => 'Video views', 'meta' => '0–15 min start', 'price' => '$0.28 / 1K'],
                            ['title' => 'Subscribers', 'meta' => '1–12 h start · 30-day refill', 'price' => '$9.50 / 1K'],
                        ],
                        'cta' => 'Order service',
                    ],
                ],
                [
                    'key' => 'Temporary numbers',
                    'badge' => 'Temporary numbers',
                    'title' => 'Receive verification codes without using your own number',
                    'description' => 'Choose a country and service, get a number for a short rental period and see the code arrive in your dashboard. For lawful verification only.',
                    'image' => 'https://images.pexels.com/photos/5686079/pexels-photo-5686079.jpeg',
                    'from' => '#0ea5e9',
                    'to' => '#1e3a8a',
                    'cta' => ['label' => 'Get a number', 'url' => '/services/numbers'],
                    'cta2' => ['label' => 'Usage rules', 'url' => '#rules'],
                    'screen' => [
                        'app' => 'Numbers',
                        'head' => 'Available now',
                        'chips' => ['Country', 'Service'],
                        'rows' => [
                            ['title' => 'Telegram · United Kingdom', 'meta' => '91% success · 102 in stock', 'price' => '$0.18'],
                            ['title' => 'WhatsApp · Nigeria', 'meta' => '84% success · 63 in stock', 'price' => '$0.15'],
                            ['title' => 'Google · Germany', 'meta' => '93% success · 74 in stock', 'price' => '$0.22'],
                        ],
                        'cta' => 'Get number',
                    ],
                ],
                [
                    'key' => 'eSIM and data',
                    'badge' => 'eSIM and mobile data',
                    'title' => 'Stay connected in every country you travel to',
                    'description' => 'Buy eSIM data plans and mobile top-ups with clear coverage, validity and price. Pay in your currency and activate in minutes.',
                    'image' => 'https://images.pexels.com/photos/5686102/pexels-photo-5686102.jpeg',
                    'from' => '#a855f7',
                    'to' => '#581c87',
                    'cta' => ['label' => 'See data plans', 'url' => '/services/esim'],
                    'cta2' => ['label' => 'Coverage', 'url' => '#coverage'],
                    'screen' => [
                        'app' => 'eSIM',
                        'head' => 'Popular plans',
                        'chips' => ['Regional', 'Global'],
                        'rows' => [
                            ['title' => 'Europe · 5 GB', 'meta' => '30 days · 35 countries', 'price' => '$12.00'],
                            ['title' => 'Nigeria · 3 GB', 'meta' => '7 days · local', 'price' => '$6.00'],
                            ['title' => 'Global · 10 GB', 'meta' => '30 days · 100+ countries', 'price' => '$24.00'],
                        ],
                        'cta' => 'Buy plan',
                    ],
                ],
                [
                    'key' => 'Gift cards',
                    'badge' => 'Gift cards and subscriptions',
                    'title' => 'Send gifts and renew subscriptions from one wallet',
                    'description' => 'Buy digital gift cards and authorized subscriptions from verified sellers. Your payment is protected until you confirm delivery.',
                    'image' => 'https://images.pexels.com/photos/5686076/pexels-photo-5686076.jpeg',
                    'from' => '#f59e0b',
                    'to' => '#b45309',
                    'cta' => ['label' => 'Shop gift cards', 'url' => '/services/gift-cards'],
                    'cta2' => ['label' => 'Buyer protection', 'url' => '#protection'],
                    'screen' => [
                        'app' => 'Gift cards',
                        'head' => 'Top picks',
                        'chips' => ['Gift cards', 'Subscriptions'],
                        'rows' => [
                            ['title' => 'Amazon gift card', 'meta' => 'Instant code · US region', 'price' => '$100.00'],
                            ['title' => 'Steam wallet', 'meta' => 'Instant code · Global', 'price' => '$19.20'],
                            ['title' => 'Telegram Premium', 'meta' => '12 months · your account', 'price' => '$21.00'],
                        ],
                        'cta' => 'Buy now',
                    ],
                ],
                [
                    'key' => 'Proxies',
                    'badge' => 'Proxies',
                    'title' => 'Choose the proxy type that fits your project',
                    'description' => 'Compare residential, mobile, datacenter and static ISP proxies by region, rotation and bandwidth. Acceptable-use rules apply to every order.',
                    'image' => 'https://images.pexels.com/photos/8134090/pexels-photo-8134090.jpeg',
                    'from' => '#14b8a6',
                    'to' => '#0f766e',
                    'cta' => ['label' => 'Compare proxies', 'url' => '/services/proxies'],
                    'cta2' => ['label' => 'Acceptable use', 'url' => '#aup'],
                    'screen' => [
                        'app' => 'Proxies',
                        'head' => 'Proxy plans',
                        'chips' => ['Residential', 'Datacenter', 'ISP'],
                        'rows' => [
                            ['title' => 'Residential · rotating', 'meta' => '1 GB · 195 countries', 'price' => '$4.50'],
                            ['title' => 'Datacenter · static', 'meta' => '30 days · 1 IP', 'price' => '$1.80'],
                            ['title' => 'Static ISP', 'meta' => '30 days · US / UK', 'price' => '$3.20'],
                        ],
                        'cta' => 'Choose plan',
                    ],
                ],
            ],
        ],
        'features' => [
            'eyebrow' => 'Greenland, built for trust',
            'title' => 'Every step of an order is covered, from checkout to payout',
            'description' => 'Verified sellers, clear order updates and a conversation tied to every order. Shared tools help keep each marketplace service organized.',
            'cta' => ['label' => 'See all features', 'url' => '#gl-feature-cards'],
            'disclaimer' => 'Protection, payouts and service availability depend on eligible providers, local requirements and the payment setup.',
            'services_duration' => 44,
            'features' => [
                [
                    'icon' => 'shield-check',
                    'tone' => '#16a34a',
                    'title' => 'Verified sellers',
                    'text' => 'Identity checks and listing review help buyers choose trustworthy providers.',
                ],
                [
                    'icon' => 'lock',
                    'tone' => '#0ea5e9',
                    'title' => 'Order protection',
                    'text' => 'Track order status, delivery and dispute steps in one clear flow.',
                ],
                [
                    'icon' => 'wallet',
                    'tone' => '#f59e0b',
                    'title' => 'Flexible payments',
                    'text' => 'Review available payment methods, currencies and fees before checkout.',
                ],
                [
                    'icon' => 'message-circle',
                    'tone' => '#a855f7',
                    'title' => 'Order-linked chat',
                    'text' => 'Keep seller conversations and order updates together.',
                ],
                [
                    'icon' => 'play',
                    'tone' => '#ec4899',
                    'title' => 'Seller stories',
                    'text' => 'Discover seller updates, new offers and price changes.',
                ],
                [
                    'icon' => 'clipboard-check',
                    'tone' => '#14b8a6',
                    'title' => 'Clear dispute process',
                    'text' => 'Share details and evidence so issues can be reviewed fairly.',
                ],
                [
                    'icon' => 'users',
                    'tone' => '#8b5cf6',
                    'title' => 'Referral rewards',
                    'text' => 'Invite friends and qualify for rewards when they complete eligible orders.',
                ],
                [
                    'icon' => 'life-buoy',
                    'tone' => '#ef4444',
                    'title' => 'Human and AI support',
                    'text' => 'Find quick answers and a path to human help for sensitive issues.',
                ],
            ],
            'services' => [
                ['label' => 'Social marketing', 'icon' => 'share-2', 'tone' => '#1877f2'],
                ['label' => 'Temporary numbers', 'icon' => 'smartphone', 'tone' => '#0ea5e9'],
                ['label' => 'eSIM and data', 'icon' => 'signal', 'tone' => '#a855f7'],
                ['label' => 'Gift cards', 'icon' => 'gift', 'tone' => '#f59e0b'],
                ['label' => 'Proxies', 'icon' => 'server', 'tone' => '#14b8a6'],
                ['label' => 'Domains', 'icon' => 'globe', 'tone' => '#16a34a'],
                ['label' => 'Website builds', 'icon' => 'monitor', 'tone' => '#ec4899'],
                ['label' => 'Freelance work', 'icon' => 'briefcase', 'tone' => '#8b5cf6'],
                ['label' => 'Subscriptions', 'icon' => 'repeat', 'tone' => '#ef4444'],
                ['label' => 'Mobile top-ups', 'icon' => 'smartphone', 'tone' => '#0ea5e9'],
            ],
        ],
        'services' => [
            'title' => 'Nine services. One simple path.',
            'description' => 'Choose, pay, receive. Hover or tap a service to watch how it works.',
            'play_all_label' => 'Play all',
            'disclaimer' => 'Demo copy with sample prices. Availability depends on providers and your country.',
            'services' => [
                [
                    'name' => 'Social marketing',
                    'icon' => 'users',
                    'tone' => '#15803d',
                    'filled' => true,
                    'wide' => true,
                    'price' => 'From $0.28 per 1K',
                    'description' => 'Grow a profile with services you can compare first.',
                    'note' => 'Compliant services only. We never ask for passwords.',
                    'flow' => [
                        ['icon' => 'search', 'label' => 'Pick a service'],
                        ['icon' => 'wallet', 'label' => 'Pay'],
                        ['icon' => 'chart-bar', 'label' => 'See results'],
                    ],
                    'speed' => 'Starts in minutes',
                    'url' => '/services/social',
                ],
                [
                    'name' => 'Temporary numbers',
                    'icon' => 'smartphone',
                    'tone' => '#0ea5e9',
                    'price' => 'From $0.09',
                    'description' => 'Get a number and receive a verification code.',
                    'note' => 'Lawful verification only.',
                    'flow' => [
                        ['icon' => 'search', 'label' => 'Pick a number'],
                        ['icon' => 'wallet', 'label' => 'Pay'],
                        ['icon' => 'message-circle', 'label' => 'Get the code'],
                    ],
                    'speed' => 'Code in minutes',
                    'url' => '/services/numbers',
                ],
                [
                    'name' => 'eSIM and data',
                    'icon' => 'signal',
                    'tone' => '#a855f7',
                    'price' => 'From $6',
                    'description' => 'Mobile data for the country you’re heading to.',
                    'flow' => [
                        ['icon' => 'search', 'label' => 'Pick a plan'],
                        ['icon' => 'wallet', 'label' => 'Pay'],
                        ['icon' => 'signal', 'label' => 'Go online'],
                    ],
                    'speed' => 'Active in minutes',
                    'url' => '/services/esim',
                ],
                [
                    'name' => 'Gift cards',
                    'icon' => 'gift',
                    'tone' => '#b45309',
                    'filled' => true,
                    'price' => 'From $20',
                    'description' => 'Digital cards and subscriptions, sent as a code.',
                    'flow' => [
                        ['icon' => 'search', 'label' => 'Choose a card'],
                        ['icon' => 'wallet', 'label' => 'Pay'],
                        ['icon' => 'gift', 'label' => 'Get the code'],
                    ],
                    'speed' => 'Instant',
                    'url' => '/services/gift-cards',
                ],
                [
                    'name' => 'Proxies',
                    'icon' => 'shield-check',
                    'tone' => '#0d9488',
                    'price' => 'From $1.80',
                    'description' => 'Residential, datacenter and ISP proxies.',
                    'note' => 'Acceptable-use rules apply.',
                    'flow' => [
                        ['icon' => 'search', 'label' => 'Pick a type'],
                        ['icon' => 'wallet', 'label' => 'Pay'],
                        ['icon' => 'key-round', 'label' => 'Get a login'],
                    ],
                    'speed' => 'Instant',
                    'url' => '/services/proxies',
                ],
                [
                    'name' => 'Domains',
                    'icon' => 'globe',
                    'tone' => '#16a34a',
                    'wide' => true,
                    'price' => 'From $9',
                    'description' => 'Search a name, register it and point it at your site.',
                    'flow' => [
                        ['icon' => 'search', 'label' => 'Search a name'],
                        ['icon' => 'wallet', 'label' => 'Pay'],
                        ['icon' => 'globe', 'label' => 'Go live'],
                    ],
                    'speed' => 'Same day',
                    'url' => '/services/domains',
                ],
                [
                    'name' => 'Websites built for you',
                    'icon' => 'pencil',
                    'tone' => '#7e22ce',
                    'filled' => true,
                    'wide' => true,
                    'price' => 'From $199',
                    'description' => 'Tell us what you need and our team designs and launches it.',
                    'note' => 'Built by the Greenland team.',
                    'flow' => [
                        ['icon' => 'pencil', 'label' => 'Share your brief'],
                        ['icon' => 'wallet', 'label' => 'Pay'],
                        ['icon' => 'globe', 'label' => 'We launch it'],
                    ],
                    'speed' => '7 to 14 days',
                    'url' => '/services/websites',
                ],
                [
                    'name' => 'Freelance work',
                    'icon' => 'users',
                    'tone' => '#db2777',
                    'price' => 'From $15',
                    'description' => 'Hire a pro and pay as you approve the work.',
                    'flow' => [
                        ['icon' => 'search', 'label' => 'Find a pro'],
                        ['icon' => 'wallet', 'label' => 'Fund it'],
                        ['icon' => 'check', 'label' => 'Approve'],
                    ],
                    'speed' => 'Per project',
                    'url' => '/services/freelance',
                ],
                [
                    'name' => 'Mobile top-ups',
                    'icon' => 'bolt',
                    'tone' => '#d97706',
                    'price' => 'From $1',
                    'description' => 'Send airtime or data to any number, anywhere.',
                    'flow' => [
                        ['icon' => 'smartphone', 'label' => 'Enter a number'],
                        ['icon' => 'wallet', 'label' => 'Pay'],
                        ['icon' => 'bolt', 'label' => 'Credit sent'],
                    ],
                    'speed' => 'Instant',
                    'url' => '/services/top-ups',
                ],
            ],
        ],
        'actions' => [
            'title' => 'Tell us the job. We’ll find the seller.',
            'description' => 'Growing a following, receiving a code, staying online abroad or sending a gift. Choose what you’re here to do and see how it works before you spend a cent.',
            'interval' => 7000,
            'actions' => [
                [
                    'scene' => 'social',
                    'label' => 'Social marketing',
                    'tone' => '#0f3d2a',
                    'title' => 'Grow your audience',
                    'meta' => 'From $0.28 per 1K',
                    'text' => 'Compare services by platform, start time and refill terms, then order from a verified provider. We never ask for your password.',
                    'cta' => ['label' => 'Browse social services', 'url' => '/services/social'],
                ],
                [
                    'scene' => 'numbers',
                    'label' => 'Temporary numbers',
                    'tone' => '#0b3b5c',
                    'title' => 'Receive a verification code',
                    'meta' => 'From $0.09',
                    'text' => 'Rent a number for a short window and watch the SMS arrive in your dashboard. For lawful verification only.',
                    'cta' => ['label' => 'Get a number', 'url' => '/services/numbers'],
                ],
                [
                    'scene' => 'esim',
                    'label' => 'eSIM and data',
                    'tone' => '#3b1d5a',
                    'title' => 'Stay online when you travel',
                    'meta' => 'From $6',
                    'text' => 'Pick an eSIM data plan for where you’re headed, pay in your currency and activate it in minutes.',
                    'cta' => ['label' => 'See data plans', 'url' => '/services/esim'],
                ],
                [
                    'scene' => 'gift',
                    'label' => 'Gift cards',
                    'tone' => '#5a3a0a',
                    'title' => 'Send a gift that arrives at once',
                    'meta' => 'Instant delivery',
                    'text' => 'Buy a digital gift card or subscription from a verified seller. The code appears in your order chat.',
                    'cta' => ['label' => 'Shop gift cards', 'url' => '/services/gift-cards'],
                ],
                [
                    'scene' => 'websites',
                    'label' => 'Domains and websites',
                    'tone' => '#12403d',
                    'title' => 'Put your brand on the web',
                    'meta' => 'Built by our team',
                    'text' => 'Search for a domain, then order a website package that the Greenland team designs and delivers for you.',
                    'cta' => ['label' => 'Start a website', 'url' => '/services/websites'],
                ],
            ],
        ],
        'how' => [
            'title' => 'From sign-up to delivery in six steps.',
            'subtitle' => 'Scroll to follow one order from start to finish.',
            'disclaimer' => 'Demo copy. Order protection and payouts depend on the approved payment setup and providers.',

            'cta' => [
                'title' => 'Ready to place your first order?',
                'text' => 'It’s free to sign up.',
                'primary' => ['label' => 'Create an account', 'url' => '/register'],
                'secondary' => ['label' => 'Browse services', 'url' => '/services'],
            ],

            // art: signup | wallet | seller | hold | delivery | confirm
            'steps' => [
                [
                    'who' => 'You',
                    'highlight' => false,
                    'tone' => '#0f3d2a',
                    'art' => 'signup',
                    'title' => 'Create your account',
                    'text' => 'Sign up with your email. It takes a minute.',
                ],
                [
                    'who' => 'You',
                    'highlight' => false,
                    'tone' => '#0b3b5c',
                    'art' => 'wallet',
                    'title' => 'Add money to your wallet',
                    'text' => 'Top up in your own currency.',
                ],
                [
                    'who' => 'You',
                    'highlight' => false,
                    'tone' => '#3b1d5a',
                    'art' => 'seller',
                    'title' => 'Pick a service and a seller',
                    'text' => 'Compare prices and delivery times.',
                ],
                [
                    'who' => 'Greenland',
                    'highlight' => true,
                    'tone' => '#5a3a0a',
                    'art' => 'hold',
                    'title' => 'Pay, and we hold it',
                    'text' => 'The seller isn’t paid until you confirm.',
                ],
                [
                    'who' => 'Seller',
                    'highlight' => false,
                    'tone' => '#12403d',
                    'art' => 'delivery',
                    'title' => 'Your order arrives',
                    'text' => 'The code or file lands in your order chat.',
                ],
                [
                    'who' => 'You',
                    'highlight' => false,
                    'tone' => '#4a1d3d',
                    'art' => 'confirm',
                    'title' => 'Confirm and you’re done',
                    'text' => 'Happy? Confirm. Problem? Report it.',
                ],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Greenland for business page
    |--------------------------------------------------------------------------
    | Figures, account examples, pricing and crypto offers are illustrative.
    | Nothing on this page processes payments, orders or waitlist requests.
    */
    'business_page' => [
        'meta' => [
            'title' => 'Greenland for business',
            'description' => 'A business account for everything you sell on Greenland: its own balance, storefront, order chat and API.',
        ],

        'hero' => [
            'eyebrow' => 'Greenland for business',
            'title' => 'Run your whole shop from one business account.',
            'description' => 'Its own balance, your storefront, a chat on every order and an API for services. All kept apart from your personal account.',
            'primary_cta' => ['label' => 'Open business account', 'url' => '/register'],
            'secondary_cta' => ['label' => 'Read the API docs', 'url' => '#business-pricing', 'badge' => 'Soon'],
            'claims' => ['Separate balance', 'Signed webhooks', 'Payouts to your account'],
            'order_states' => ['Waiting for payment', 'Payment held', 'Delivered', 'Released to you'],
            'order_events' => ['order.paid', 'order.paid', 'order.delivered', 'order.released'],
            'order_colors' => ['#f59e0b', '#0ea5e9', '#a855f7', '#16a34a'],
            'demo_orders' => [
                ['item' => 'Telegram Premium', 'amount_cents' => 2100, 'color' => '#229ed9', 'icon' => 'zap'],
                ['item' => 'Amazon gift card', 'amount_cents' => 10000, 'color' => '#f59e0b', 'icon' => 'gift'],
                ['item' => 'Europe eSIM · 5 GB', 'amount_cents' => 1200, 'color' => '#a855f7', 'icon' => 'globe'],
            ],
            'starting_balance_cents' => 124800,
            'starting_hold_cents' => 0,
            'fee_rate_percent' => 10,
            'currency_label' => 'Get paid in the currency your customers use',
            'currencies' => ['USD', 'NGN', 'EUR', 'GBP', 'CAD', 'GHS'],
            'demo_note' => 'Demo data. Holding and release depend on the approved payment setup.',
        ],

        'benefits' => [
            'title' => 'Open for business, from the first listing to the payout.',
            'description' => 'A workspace of its own, with its own balance, history and menu.',
            'cards' => [
                [
                    'type' => 'benefit',
                    'icon' => 'store',
                    'title' => 'Your own storefront',
                    'text' => 'Customers shop on a page with your name. Listings, reviews and a verified badge, all in one place.',
                    'preview' => [
                        'kind' => 'store',
                        'avatar' => 'YS',
                        'name' => 'Your Store',
                        'url' => 'greenland.com/s/yourstore',
                        'badge' => 'Verified',
                        'rows' => [
                            ['label' => 'Telegram Premium · 12 months', 'value' => '$21.00'],
                            ['label' => 'Amazon gift card', 'value' => '$100.00'],
                        ],
                    ],
                ],
                [
                    'type' => 'benefit',
                    'icon' => 'wallet',
                    'title' => 'A balance of its own',
                    'text' => 'Sales land in your business balance, apart from your personal wallet.',
                    'preview' => [
                        'kind' => 'balance',
                        'label' => 'Business balance',
                        'value' => '$1,248.00',
                        'available_label' => 'Available $1,248.00',
                        'hold_label' => 'On hold $273.00',
                        'available_percent' => 82,
                    ],
                ],
                [
                    'type' => 'benefit',
                    'icon' => 'zap',
                    'title' => 'Sell Greenland’s services',
                    'text' => 'Numbers, eSIM and social marketing from one API, as providers are approved.',
                    'preview' => [
                        'kind' => 'chips',
                        'items' => ['SMS numbers', 'eSIM', 'Social marketing', 'Gift cards'],
                    ],
                ],
                [
                    'type' => 'benefit',
                    'icon' => 'webhook',
                    'title' => 'Signed webhooks',
                    'text' => 'Your server hears about every order the moment it changes.',
                    'preview' => [
                        'kind' => 'events',
                        'items' => [
                            ['label' => 'order.paid', 'status' => '200'],
                            ['label' => 'order.delivered', 'status' => '200'],
                            ['label' => 'order.released', 'status' => '200'],
                        ],
                    ],
                ],
                [
                    'type' => 'benefit',
                    'icon' => 'arrow-up',
                    'title' => 'Withdraw to your account',
                    'text' => 'Move your available balance to a payout account you’ve verified.',
                    'preview' => [
                        'kind' => 'payouts',
                        'items' => [
                            ['label' => 'Bank account', 'value' => '$500.00'],
                            ['label' => 'PayPal', 'value' => '$250.00'],
                        ],
                    ],
                ],
            ],
            'guarantees' => [
                'Every transaction recorded once',
                'API keys stored only as a hash',
                'Retries never charge twice',
            ],
            'disclaimer' => 'Demo copy with sample figures. The API, payouts and available services depend on approved providers.',
        ],

        'advantages' => [
            'title' => 'Why Greenland for business, instead of building it yourself',
            'description' => 'The parts every online shop needs, already working together.',
            'rows' => [
                ['type' => 'row', 'title' => 'Storefront', 'greenland' => 'Ready, on a page with your name', 'diy' => 'Build and host your own'],
                ['type' => 'row', 'title' => 'Seller checks', 'greenland' => 'Identity verification built in', 'diy' => 'Contract a KYC provider'],
                ['type' => 'row', 'title' => 'Digital services', 'greenland' => 'Numbers, eSIM and marketing from one API', 'diy' => 'A contract per supplier'],
                ['type' => 'row', 'title' => 'Money', 'greenland' => 'One business balance, many currencies', 'diy' => 'Several provider accounts'],
                ['type' => 'row', 'title' => 'Order events', 'greenland' => 'Signed webhooks, retried', 'diy' => 'Build your own'],
                ['type' => 'row', 'title' => 'Disputes and support', 'greenland' => 'Order chat and a dispute flow included', 'diy' => 'Build a help desk'],
                ['type' => 'row', 'title' => 'Getting started', 'greenland' => 'Minutes, from your account', 'diy' => 'Weeks of setup'],
            ],
            'disclaimer' => 'Demo copy. Services, payouts and the API depend on approved providers.',
        ],

        'crypto_preview' => [
            'eyebrow' => 'Preview · opens after legal and provider approval',
            'title' => 'Trade crypto with real people, step by step.',
            'description' => 'Pick a verified trader, pay them directly, and get your crypto once they confirm. Every trade has its own chat and a dispute button.',
            'notify_label' => 'Notify me when it opens',
            'notify_success' => 'You’re on the list (demo). Nothing was sent.',
            'stats' => [
                ['value' => '30 min', 'label' => 'to pay the seller'],
                ['value' => 'Chat', 'label' => 'on every trade'],
                ['value' => 'Verified', 'label' => 'traders only'],
            ],
            'offers' => [
                ['type' => 'offer', 'name' => 'Kelechi O.', 'initials' => 'KO', 'color' => '#16a34a', 'rating' => 99, 'trades' => 412, 'price' => 1512, 'minimum' => 20000, 'maximum' => 400000, 'method' => 'Bank transfer'],
                ['type' => 'offer', 'name' => 'Amara T.', 'initials' => 'AT', 'color' => '#a855f7', 'rating' => 98, 'trades' => 288, 'price' => 1515, 'minimum' => 10000, 'maximum' => 250000, 'method' => 'Mobile money'],
                ['type' => 'offer', 'name' => 'Daniel K.', 'initials' => 'DK', 'color' => '#0ea5e9', 'rating' => 97, 'trades' => 176, 'price' => 1509, 'minimum' => 50000, 'maximum' => 600000, 'method' => 'Bank transfer'],
            ],
            'total_usdt' => 100,
            'currency' => 'NGN',
            'steps' => [
                ['type' => 'step', 'title' => 'Offer picked', 'text' => 'You chose :offer: :amount USDT for :currency :total.', 'duration_ms' => 1400],
                ['type' => 'step', 'title' => 'Crypto set aside', 'text' => 'The seller’s USDT is reserved for this trade.', 'duration_ms' => 1600],
                ['type' => 'step', 'title' => 'You pay the seller', 'text' => 'Send :currency :total within 30 minutes, then tap Paid.', 'duration_ms' => 3600],
                ['type' => 'step', 'title' => 'Seller confirms', 'text' => 'They check their own account before releasing.', 'duration_ms' => 1800],
                ['type' => 'step', 'title' => 'USDT released', 'text' => ':amount USDT lands in your Greenland wallet.', 'duration_ms' => 1800],
            ],
            'offer_label' => 'Sample offers · NGN',
            'trade_label' => 'Your trade',
            'ready_label' => 'Ready',
            'progress_label' => 'In progress',
            'complete_label' => 'Complete',
            'security_note' => 'Never release or send anything outside Greenland. Sample data only; crypto trading isn’t live.',
            'disclaimer' => 'Demo only. Crypto P2P depends on legal and provider approval.',
        ],

        'pricing' => [
            'title' => 'Pay only for what you use.',
            'description' => 'Clear plan pricing for the tools around your store.',
            'features' => [
                ['type' => 'feature', 'title' => 'Service orders at the listed price'],
                ['type' => 'feature', 'title' => 'The seller commission is shown with each plan'],
                ['type' => 'feature', 'title' => 'Failed orders refunded to your business balance'],
                ['type' => 'feature', 'title' => 'Payout fees shown before you confirm'],
            ],
            'plans' => array_map(
                static fn (array $plan): array => [
                    'type' => 'plan',
                    'title' => $plan['name'],
                    'price' => $plan['monthly_price_label'],
                ],
                $sellerPlans,
            ),
            'sample_note' => 'Compare current prices and plan features on the seller plans page.',
            'api_title' => 'Example API request',
            'api_endpoint' => 'POST /business/v1/orders',
            'api_badge' => 'Example · API soon',
            'api_example' => [
                'service' => 'esim',
                'plan' => 'europe-5gb',
                'reference' => 'order_1042',
            ],
            'api_comment' => 'Returns an order id. Status updates arrive by webhook.',
        ],

        'faq' => [
            'title' => 'Questions, answered.',
            'description' => 'Short answers to what sellers ask most.',
            'support_title' => 'Still have a question?',
            'support_description' => 'Our support team answers from the chat in your account.',
            'support_cta' => ['label' => 'Ask support', 'url' => '/dashboard'],
            'faqs' => [
                ['type' => 'faq', 'question' => 'Is my business balance separate from my personal one?', 'answer' => 'Yes. Business has its own balance, history and menu. You switch between Personal and Business in the app.'],
                ['type' => 'faq', 'question' => 'Can I move money to my personal wallet?', 'answer' => 'Yes, from your available balance. Money on hold for open orders moves only after those orders complete.'],
                ['type' => 'faq', 'question' => 'Which currencies can I use?', 'answer' => 'USD is the default. You can hold and withdraw the currencies we enable for your country.'],
                ['type' => 'faq', 'question' => 'Do I need a registered company?', 'answer' => 'Any verified account can open Business. Some payout providers may ask for extra checks.'],
                ['type' => 'faq', 'question' => 'When will crypto P2P open?', 'answer' => 'Only after legal review and provider approval. Until then the preview shows how it will work. Use “Notify me” to hear first.'],
                ['type' => 'faq', 'question' => 'Are there limits on the API?', 'answer' => 'The API is still being designed. Limits will be published with the documentation.'],
            ],
            'cta_title' => 'Ready when you are.',
            'cta_description' => 'Open a business account from your Greenland account.',
            'cta_label' => 'Open business account',
            'cta_url' => '/register',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Business payouts page
    |--------------------------------------------------------------------------
    | Payout methods, availability and processing depend on approved providers
    | and local requirements. This page describes the intended experience.
    */
    'business_payouts_page' => [
        'meta' => [
            'title' => 'Business payouts',
            'description' => 'Learn how Greenland business payouts are designed to work, including eligibility, payout destinations, fees and status updates.',
        ],
        'hero' => [
            'eyebrow' => 'Greenland for business · Payouts',
            'title' => 'A clearer path from sale to payout.',
            'description' => 'Understand what can be withdrawn, where it can go and what happens next. The payout experience is designed to make eligibility, costs and status clear before a request is submitted.',
            'primary_cta' => ['label' => 'Explore business accounts', 'url' => '/business'],
            'secondary_cta' => ['label' => 'See how it works', 'url' => '#payout-flow'],
        ],
        'preview' => [
            'label' => 'Payout activity',
            'badge' => 'Illustrative preview',
            'balance_label' => 'Payout eligibility',
            'balance_value' => 'Checked before a request',
            'balance_note' => 'Pending or reserved funds may not be available to withdraw.',
            'destination_label' => 'Payout destination',
            'destination_value' => 'Verified details stay protected',
            'status_label' => 'Request status',
            'status_value' => 'Tracked through provider confirmation',
            'note' => 'This is a design preview, not a live balance or payout.',
        ],
        'benefits' => [
            'title' => 'Know the details before you request.',
            'description' => 'Payout availability and requirements can differ by country, currency and provider. The experience is designed to make the important details visible up front.',
            'items' => [
                [
                    'icon' => 'wallet',
                    'title' => 'Clear eligibility',
                    'text' => 'See which funds are available for payout. Funds tied to open orders or other restrictions may not yet be eligible.',
                ],
                [
                    'icon' => 'shield-check',
                    'title' => 'Verified destinations',
                    'text' => 'Use an eligible payout destination that has passed the checks available for your country and provider.',
                ],
                [
                    'icon' => 'banknote',
                    'title' => 'Fees and conversion explained',
                    'text' => 'Review applicable fees and any provider exchange quote before confirming a payout request.',
                ],
            ],
        ],
        'flow' => [
            'title' => 'From request to confirmed result.',
            'description' => 'Each request should have a clear status, and a provider submission is not the same as a completed payout.',
            'steps' => [
                [
                    'title' => 'Check eligibility',
                    'text' => 'The amount, currency, destination and applicable limits are checked before the request proceeds.',
                ],
                [
                    'title' => 'Review the details',
                    'text' => 'Confirm the selected destination, fees and any currency-conversion quote. Some requests or new destinations may need additional review.',
                ],
                [
                    'title' => 'Follow provider updates',
                    'text' => 'If approved, the request is submitted to an eligible provider and tracked as pending until a result is received.',
                ],
                [
                    'title' => 'Reconcile the result',
                    'text' => 'The payout is treated as paid, failed or reversed only after the provider result is checked and reconciled.',
                ],
            ],
        ],
        'availability' => [
            'eyebrow' => 'Availability varies',
            'title' => 'The right payout option depends on your location.',
            'description' => 'Supported destinations, currencies, limits, fees and processing times depend on the approved payout provider and local requirements. No single method or turnaround time is guaranteed everywhere.',
            'items' => [
                'Check the options available for your country and currency.',
                'Review provider fees and the conversion quote, when conversion applies.',
                'Allow for verification, risk review and provider processing.',
            ],
        ],
        'faqs' => [
            'title' => 'Payout questions, answered.',
            'items' => [
                [
                    'question' => 'Which countries and payout methods are supported?',
                    'answer' => 'Availability depends on the approved provider, your country, currency and account eligibility. Options can vary, and not every method is available in every location.',
                ],
                [
                    'question' => 'How long does a payout take?',
                    'answer' => 'There is no universal timing. Reviews, provider processing, banking networks, weekends and local requirements can affect when a payout completes.',
                ],
                [
                    'question' => 'Are fees or currency conversion involved?',
                    'answer' => 'Applicable fees and any conversion quote depend on the provider and payout route. Review the shown costs and quote before confirming a request.',
                ],
                [
                    'question' => 'What happens if a payout is delayed, fails or is reversed?',
                    'answer' => 'A request should remain distinct from a confirmed payout. Provider updates are reconciled so the status and any required next steps can be shown accurately.',
                ],
            ],
        ],
        'cta' => [
            'title' => 'Build your business on a clearer foundation.',
            'description' => 'Explore the business workspace and the tools designed to support your storefront, orders and seller operations.',
            'primary_cta' => ['label' => 'Explore business', 'url' => '/business'],
            'secondary_cta' => ['label' => 'Visit the Help Center', 'url' => '/help'],
        ],
        'disclaimer' => 'Payouts are subject to provider approval, country and currency availability, verification, applicable limits and local requirements. This page describes the intended experience; it does not initiate or guarantee a payout.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Public system status page
    |--------------------------------------------------------------------------
    */
    'status_page' => [
        'meta' => [
            'title' => 'Greenland system status',
            'description' => 'Check Greenland service monitoring coverage and find support if you need help.',
        ],
        'hero' => [
            'eyebrow' => 'Service status',
            'title' => 'Greenland system status',
            'description' => 'This page is where service availability and incident updates will be shared.',
            'notice_title' => 'Live monitoring is not connected yet',
            'notice_description' => 'Automated service checks and incident reporting are not configured. Availability is currently unknown, so we will not mark services as operational without verified data.',
        ],
        'coverage' => [
            'eyebrow' => 'Monitoring coverage',
            'title' => 'Service areas',
            'description' => 'These are the areas planned for monitoring when verified checks are connected.',
            'status_label' => 'Not monitored',
            'items' => [
                ['title' => 'Account access', 'description' => 'Registration, sign-in and account verification.', 'icon' => 'shield-check'],
                ['title' => 'Marketplace and orders', 'description' => 'Browsing services and placing or managing orders.', 'icon' => 'shopping-bag'],
                ['title' => 'Payments and payouts', 'description' => 'Payment and withdrawal availability through eligible providers.', 'icon' => 'wallet'],
                ['title' => 'Notifications', 'description' => 'Email and in-app messages about account and order activity.', 'icon' => 'mail'],
            ],
        ],
        'incidents' => [
            'eyebrow' => 'Incident updates',
            'title' => 'Incident history',
            'description' => 'Verified maintenance notices and incident updates will appear here once reporting is available.',
            'empty_title' => 'Incident history is not available yet',
            'empty_description' => 'Because incident reporting is not connected, this page cannot confirm whether a service issue is active or list past incidents.',
        ],
        'support' => [
            'eyebrow' => 'Need a hand?',
            'title' => 'Having trouble with an order or your account?',
            'description' => 'Visit the Help Center for account-specific support, or review the safety guide before completing a transaction.',
            'primary_cta' => ['label' => 'Visit the Help Center', 'url' => '/help'],
            'secondary_cta' => ['label' => 'Read the safety guide', 'url' => '/safety'],
        ],
        'disclaimer' => 'This page does not currently receive automated service checks. Status and incident information will be published here only when it can be verified.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Seller plans and pricing page
    |--------------------------------------------------------------------------
    */
    'pricing_page' => [
        'currency_code' => 'USD',
        'meta' => [
            'title' => 'Seller plans and pricing',
            'description' => 'Compare Greenland seller plans, monthly prices, commissions and included marketplace features.',
        ],
        'hero' => [
            'eyebrow' => 'Seller plans',
            'title' => 'A plan that grows with your shop.',
            'description' => 'Compare current subscription prices, seller commissions and included limits. Plan prices are managed from your deployment environment and published after seeding.',
            'primary_cta' => ['label' => 'Create an account', 'url' => '/register'],
            'secondary_cta' => ['label' => 'Explore business tools', 'url' => '/business'],
        ],
        'plans' => [
            'eyebrow' => 'Choose your plan',
            'title' => 'Straightforward plans for sellers.',
            'description' => 'Every plan shows its active listing limits, monthly story allowance, included features and seller commission.',
            'billing_note' => 'Subscription prices are shown per billing period. Any applicable taxes or provider charges are separate.',
            'empty_title' => 'Plans are being updated.',
            'empty_description' => 'There are no public seller plans available right now. Please check back soon.',
            'cta_label' => 'Create an account',
        ],
        'fees' => [
            'eyebrow' => 'Before you choose',
            'title' => 'Know what each amount covers.',
            'description' => 'A seller plan subscription and a transaction commission are separate charges. Any payment or payout provider fees depend on the relevant flow.',
            'items' => [
                ['title' => 'Plan subscription', 'text' => 'The recurring amount and billing period shown on the plan card.'],
                ['title' => 'Seller commission', 'text' => 'The plan-specific rate applied to completed sales, as shown before you subscribe.'],
                ['title' => 'Provider charges', 'text' => 'Payment, conversion or payout charges may vary by provider, currency and location.'],
            ],
        ],
        'faq' => [
            'title' => 'Plan questions, answered.',
            'items' => [
                [
                    'question' => 'Are plan prices the same in every country?',
                    'answer' => 'The current plan cards show the active configured price and its currency. Plan or payment availability can still depend on account and provider eligibility.',
                ],
                [
                    'question' => 'Is the seller commission included in the monthly price?',
                    'answer' => 'No. The subscription price and the seller commission are separate. Each plan displays its configured commission rate alongside the subscription price.',
                ],
                [
                    'question' => 'Can I change or cancel my plan?',
                    'answer' => 'Available plan changes and their effective dates depend on the subscription options shown in your account. Review those terms before confirming a change.',
                ],
                [
                    'question' => 'Can a plan guarantee more sales?',
                    'answer' => 'No. Plan features provide seller tools and limits; they do not guarantee traffic, orders, earnings or a particular marketplace outcome.',
                ],
            ],
        ],
        'disclaimer' => 'Prices and included features are subject to the active plan terms shown before subscription. Seller eligibility, available services, taxes and third-party fees may vary. A plan does not guarantee sales.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Crypto P2P preview page
    |--------------------------------------------------------------------------
    | All figures and identities are illustrative. No live trading or waitlist
    | submission is performed by this preview.
    */
    'crypto_p2p' => [
        'meta' => [
            'title' => 'Crypto P2P preview',
            'description' => 'Preview Greenland Crypto P2P: compare sample offers and explore how a protected peer-to-peer trade could work.',
        ],

        'hero' => [
            'eyebrow' => 'Preview · opens after legal and provider approval',
            'title' => 'Buy and sell crypto with people you can verify.',
            'description' => 'Pick a trader, pay them directly, and get your crypto once they confirm. Every trade has a locked rate, its own chat and a dispute button.',
            'primary_cta' => ['label' => 'See sample offers', 'url' => '#offers'],
            'secondary_cta' => ['label' => 'Become a trader', 'url' => '#trader'],
            'assets' => ['USDT', 'USDC', 'BTC', 'ETH'],
            'assets_note' => 'Assets and payment methods depend on approvals.',
            'buy_label' => 'Buy USDT',
            'sell_label' => 'Sell USDT',
            'pay_label' => 'You pay',
            'sell_amount_label' => 'You sell',
            'receive_label' => 'You receive',
            'best_price_label' => 'Best price',
            'reference_rate_label' => 'Reference rate (sample)',
            'quote_window_label' => 'Quote window',
            'quote_locked_label' => 'Locked once you start',
            'sample_rates_label' => 'Sample rates',
            'start_trade_label' => 'Start a trade',
            'default_amount' => 150000,
            'sell_default_amount' => 100,
        ],

        'offers' => [
            'title' => 'Sample offers',
            'description' => 'Verified traders, their prices and the payment methods they accept.',
            'reference_rate' => 1505,
            'buy_default_amount' => 150000,
            'sell_default_amount' => 100,
            'methods' => ['Bank transfer', 'Mobile money', 'PayPal'],
            'method_filter_label' => 'Filter by payment method',
            'all_methods_label' => 'All',
            'empty_message' => 'No offers use that payment method right now.',
            'disclaimer' => 'Sample traders and prices for the prototype. Real offers appear only after approval.',
            'buy_offers' => [
                ['name' => 'Kelechi O.', 'initials' => 'KO', 'color' => '#16a34a', 'rating' => 99, 'trades' => 412, 'price' => 1512, 'minimum' => 20000, 'maximum' => 400000, 'methods' => ['Bank transfer'], 'reply_minutes' => 4],
                ['name' => 'Amara T.', 'initials' => 'AT', 'color' => '#a855f7', 'rating' => 98, 'trades' => 288, 'price' => 1515, 'minimum' => 10000, 'maximum' => 250000, 'methods' => ['Mobile money', 'Bank transfer'], 'reply_minutes' => 6],
                ['name' => 'Daniel K.', 'initials' => 'DK', 'color' => '#0ea5e9', 'rating' => 97, 'trades' => 176, 'price' => 1509, 'minimum' => 50000, 'maximum' => 600000, 'methods' => ['Bank transfer'], 'reply_minutes' => 9],
                ['name' => 'Zainab M.', 'initials' => 'ZM', 'color' => '#f59e0b', 'rating' => 99, 'trades' => 530, 'price' => 1518, 'minimum' => 5000, 'maximum' => 150000, 'methods' => ['Mobile money', 'PayPal'], 'reply_minutes' => 3],
            ],
            'sell_offers' => [
                ['name' => 'Tunde A.', 'initials' => 'TA', 'color' => '#db2777', 'rating' => 98, 'trades' => 341, 'price' => 1498, 'minimum' => 20000, 'maximum' => 500000, 'methods' => ['Bank transfer'], 'reply_minutes' => 5],
                ['name' => 'Ife B.', 'initials' => 'IB', 'color' => '#14b8a6', 'rating' => 96, 'trades' => 122, 'price' => 1494, 'minimum' => 10000, 'maximum' => 200000, 'methods' => ['Mobile money'], 'reply_minutes' => 8],
                ['name' => 'Chidi N.', 'initials' => 'CN', 'color' => '#8b5cf6', 'rating' => 99, 'trades' => 604, 'price' => 1501, 'minimum' => 30000, 'maximum' => 700000, 'methods' => ['Bank transfer', 'PayPal'], 'reply_minutes' => 4],
                ['name' => 'Sade L.', 'initials' => 'SL', 'color' => '#ef4444', 'rating' => 97, 'trades' => 209, 'price' => 1491, 'minimum' => 5000, 'maximum' => 120000, 'methods' => ['Mobile money', 'Bank transfer'], 'reply_minutes' => 7],
            ],
        ],

        'features' => [
            'title' => 'Built for both sides of the trade.',
            'description' => 'Pick your side to see what you get.',
            'audiences' => ['buyer' => 'For buyers', 'seller' => 'For sellers'],
            'cards' => [
                'buyer' => [
                    ['icon' => 'shield-check', 'title' => 'Verified traders', 'text' => 'Every trader passes identity checks first.'],
                    ['icon' => 'lock', 'title' => 'A locked rate', 'text' => 'Your quote holds for the whole trade, even if the market moves.'],
                    ['icon' => 'wallet', 'title' => 'Pay your way', 'text' => 'Use any method the seller accepts.'],
                    ['icon' => 'message-circle', 'title' => 'A chat on every trade', 'text' => 'Ask questions and share proof in one place.'],
                    ['icon' => 'flag', 'title' => 'A dispute button', 'text' => 'Release freezes while our team reviews the evidence.'],
                    ['icon' => 'zap', 'title' => 'Crypto to your wallet', 'text' => 'Released straight to your Greenland wallet.'],
                ],
                'seller' => [
                    ['icon' => 'tag', 'title' => 'Set your own price', 'text' => 'Pick a margin over the reference rate.'],
                    ['icon' => 'wallet', 'title' => 'Choose your methods', 'text' => 'Offer only the ones you can check quickly.'],
                    ['icon' => 'lock', 'title' => 'Crypto set aside per trade', 'text' => 'Reserved for the buyer once a trade starts.'],
                    ['icon' => 'users', 'title' => 'Limits and filters', 'text' => 'Set minimum and maximum amounts.'],
                    ['icon' => 'chart-no-axes-column-increasing', 'title' => 'Ad analytics', 'text' => 'See views, trades and completion rate.'],
                    ['icon' => 'clock-3', 'title' => 'Go offline any time', 'text' => 'Pause your ads without cancelling open trades.'],
                ],
            ],
        ],

        'trade_room' => [
            'title' => 'Try a trade room.',
            'description' => 'Press the buttons to move a sample trade forward and see what each side does.',
            'buyer_label' => 'View as buyer',
            'seller_label' => 'View as seller',
            'step_labels' => ['Trade started', 'Payment sent', 'Seller confirms', 'Released'],
            'status_labels' => ['Waiting for payment', 'Waiting for seller', 'Completed', 'In dispute'],
            'chat_label' => 'Trade chat',
            'trade_prefix' => 'Trade',
            'seller_prefix' => 'Seller',
            'buyer_prefix' => 'Buyer',
            'bank_label' => 'Bank',
            'sample_bank' => 'Sample Bank',
            'account_label' => 'Account',
            'sample_account' => '•••• 4821',
            'reference_label' => 'Reference',
            'sample_reference' => 'GL-2093',
            'amount_label' => 'Amount',
            'buyer_pays_label' => 'Buyer pays',
            'seller_account_label' => 'To your account',
            'payment_window_label' => 'Payment window · 30 min (demo)',
            'waiting_payment' => 'Waiting for the buyer to pay.',
            'buyer_paid' => 'You marked the payment as sent. The seller is checking their account.',
            'check_account' => 'Check your own account. Never release on a screenshot.',
            'released' => 'released to the buyer’s wallet.',
            'dispute_open' => 'Dispute open. Release is frozen while our team reviews the chat and evidence. Add anything that helps in the chat.',
            'paid_action' => 'I’ve paid',
            'release_action' => 'Payment received · release crypto',
            'dispute_action' => 'Open a dispute',
            'reset_action' => 'Start over',
            'no_action' => 'Nothing for you to do yet. Try switching the view above.',
            'demo_disclaimer' => 'Demo only. Holding and release depend on the approved payment, custody and legal setup.',
        ],

        'ad_builder' => [
            'title' => 'Selling? Build your ad.',
            'description' => 'Set a margin over the reference rate and see how your ad will look.',
            'margin_label' => 'Margin over reference',
            'minimum_label' => 'Minimum (NGN)',
            'maximum_label' => 'Maximum (NGN)',
            'methods_label' => 'Payment methods you accept',
            'requirements_title' => 'Before your ad can go online',
            'requirements' => [
                'Verify your identity',
                'Add the payment methods you use',
                'Fund your wallet with the crypto to sell',
            ],
            'preview_label' => 'Preview of your ad',
            'new_trader_label' => 'New trader · Offline until verified',
            'invalid_limits' => 'Set a valid minimum and maximum',
            'choose_method' => 'Pick at least one method',
            'reference_note' => 'Reference rate NGN :rate (sample). Your price moves with your margin.',
            'default_margin_basis_points' => 50,
            'minimum_basis_points' => -300,
            'maximum_basis_points' => 300,
            'step_basis_points' => 25,
            'default_minimum' => 20000,
            'default_maximum' => 400000,
            'default_methods' => ['Bank transfer'],
        ],

        'faq_waitlist' => [
            'title' => 'Good to know.',
            'faq' => [
                ['question' => 'When does crypto P2P open?', 'answer' => 'Only after legal review and provider approval. Until then this page is a preview. Join the waitlist to hear first.'],
                ['question' => 'Does Greenland hold my crypto?', 'answer' => 'During a trade the seller’s crypto is set aside for that trade. The exact arrangement depends on legal and provider approval, so it isn’t live yet.'],
                ['question' => 'Which price will I get?', 'answer' => 'The price on the offer you pick. It’s locked when the trade starts, so market moves don’t change it.'],
                ['question' => 'What if the seller doesn’t release?', 'answer' => 'Open a dispute. Release is frozen and our team reviews the chat and your evidence. We can’t promise an outcome in advance.'],
                ['question' => 'Can I pay from someone else’s account?', 'answer' => 'No. Pay from an account in your own name, and only through the details shown in the trade.'],
            ],
            'waitlist' => [
                'title' => 'Be first in line.',
                'description' => 'We’ll email you when crypto P2P opens in your country.',
                'intent_label' => 'I want to',
                'intents' => ['Buy', 'Sell', 'Both'],
                'email_label' => 'Email',
                'email_placeholder' => 'you@email.com',
                'invalid_email' => 'Enter a valid email address.',
                'submit_label' => 'Join the waitlist',
                'success_message' => 'You’re on the list. (Demo: nothing was sent.)',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Safety and rules page
    |--------------------------------------------------------------------------
    | Describe controls as design commitments, not guarantees. Payment and
    | dispute protections depend on the approved provider and published terms.
    */
    'safety_page' => [
        'meta' => [
            'title' => 'Safety and rules',
            'description' => 'Practical guidance for safer orders, account security and responsible use of Greenland services.',
        ],

        'hero' => [
            'eyebrow' => 'Safety and rules',
            'title' => 'A safer marketplace starts with clear steps.',
            'description' => 'Greenland’s blueprint puts seller eligibility, order accountability and a clear way to raise concerns at the heart of the marketplace. Available controls can vary by service, provider and country.',
            'primary_cta' => ['label' => 'How order safety works', 'url' => '#safety-order-guide'],
            'secondary_cta' => ['label' => 'Read the safety checklist', 'url' => '#safety-guidelines'],
            'checkpoints' => [
                ['title' => 'Before you order', 'text' => 'Check the seller, offer and terms.', 'icon' => 'list-checks'],
                ['title' => 'While it is in progress', 'text' => 'Keep messages and evidence with the order.', 'icon' => 'message-circle'],
                ['title' => 'If something goes wrong', 'text' => 'Raise the issue through the order promptly.', 'icon' => 'shield-check'],
            ],
        ],

        'protections' => [
            'eyebrow' => 'Built around accountability',
            'title' => 'Know what to expect at every step.',
            'description' => 'Good safety starts with clear information, careful account handling and a review path when an order does not go to plan.',
            'cards' => [
                ['title' => 'Seller eligibility checks', 'text' => 'Identity checks help establish who may list on Greenland. Verification is not a guarantee of a seller’s conduct, listing quality or outcome.', 'icon' => 'badge-check'],
                ['title' => 'Clear order terms', 'text' => 'Review the price, delivery scope, expected timing and cancellation or refund terms before you confirm an order.', 'icon' => 'file-text'],
                ['title' => 'Order-linked communication', 'text' => 'Keep relevant messages and delivery evidence with the order so a support review has useful context.', 'icon' => 'message-circle'],
                ['title' => 'A route to raise disputes', 'text' => 'Raise an issue within the deadline shown for your order. Disputed orders should not be automatically released while under review.', 'icon' => 'shield-check'],
            ],
            'disclaimer' => 'The exact payment, refund and dispute protections depend on the terms and payment arrangement disclosed for the specific service.',
        ],

        'order_guide' => [
            'eyebrow' => 'A simple safety routine',
            'title' => 'Before, during and after an order.',
            'description' => 'Use these checkpoints to keep a transaction clear and make it easier to get help if you need it.',
            'steps' => [
                ['title' => 'Read before you pay', 'text' => 'Confirm the seller, what is included, total price, delivery estimate and the order’s cancellation or refund terms.', 'icon' => 'clipboard-check'],
                ['title' => 'Keep the conversation on Greenland', 'text' => 'Use the order-linked chat and only follow payment instructions shown in the approved checkout or trade flow.', 'icon' => 'message-circle'],
                ['title' => 'Check delivery before confirming', 'text' => 'Compare what arrived with the listing. Do not mark an order complete until you have checked the service or item.', 'icon' => 'check'],
                ['title' => 'Raise issues promptly', 'text' => 'If delivery is missing or different from the offer, use the order’s dispute or support path before its stated deadline and keep relevant evidence.', 'icon' => 'shield-alert'],
            ],
        ],

        'guidelines' => [
            'eyebrow' => 'Protect your account',
            'title' => 'A few habits make a real difference.',
            'description' => 'Greenland will never need your password, one-time code or recovery phrase to help with an order.',
            'cards' => [
                ['title' => 'Keep credentials private', 'text' => 'Never share your password, one-time code, recovery code, private key or seed phrase with a seller or someone claiming to be support.', 'icon' => 'lock-keyhole'],
                ['title' => 'Check the address', 'text' => 'Sign in through Greenland’s official website or app. Be cautious with unexpected links, urgent payment requests and look-alike domains.', 'icon' => 'globe'],
                ['title' => 'Stay on-platform', 'text' => 'Do not move a Greenland order to an off-platform payment or chat. A payment made outside the approved flow may not be reviewable.', 'icon' => 'credit-card'],
                ['title' => 'Keep useful evidence', 'text' => 'Save the order reference, receipts and relevant messages. Share only information needed to review the issue; never send full card details or login codes.', 'icon' => 'file-check-2'],
            ],
        ],

        'service_rules' => [
            'eyebrow' => 'Rules by service',
            'title' => 'Use every service responsibly.',
            'description' => 'Some products carry extra risks. Follow the service terms and the laws that apply where you are.',
            'categories' => [
                ['title' => 'Social marketing', 'text' => 'Never share your account password. Check the third-party platform’s rules before ordering, and do not treat engagement estimates as guaranteed results.', 'icon' => 'users', 'badge' => 'Keep your password private'],
                ['title' => 'Numbers and verification', 'text' => 'Use verification services lawfully for accounts you own or are authorized to manage. Do not use them for fraud, unauthorized access, mass account creation or ban evasion.', 'icon' => 'smartphone', 'badge' => 'Authorized use only'],
                ['title' => 'Proxies and online access', 'text' => 'Do not use proxies to commit fraud, access systems without permission or evade a service’s safety controls or bans.', 'icon' => 'globe', 'badge' => 'No abuse or evasion'],
                ['title' => 'Crypto P2P', 'text' => 'Crypto P2P is a product preview, not a live trading service. Do not send money or crypto based on sample offers or demo screens.', 'icon' => 'wallet', 'badge' => 'Preview only'],
            ],
            'notice' => 'The blueprint keeps Crypto P2P disabled until legal, compliance and provider approvals are documented. Do not describe a payment gateway or ordinary balance as escrow.',
            'crypto_cta' => ['label' => 'View the Crypto P2P preview', 'url' => '/crypto-p2p'],
        ],

        'faq' => [
            'eyebrow' => 'Good to know',
            'title' => 'Safety questions, answered.',
            'description' => 'Understand what verification, order review and payment protections do — and do not — mean.',
            'faqs' => [
                ['question' => 'Does seller verification guarantee a safe transaction?', 'answer' => 'No. Verification helps establish identity and seller eligibility, but it cannot guarantee a listing, delivery or outcome. Read the offer and terms before ordering.'],
                ['question' => 'Does Greenland hold payments in escrow?', 'answer' => 'Do not assume a payment or displayed balance is escrow. Greenland will only describe a flow as escrow if the payment partner and legal structure explicitly support it. Check the terms for the specific order.'],
                ['question' => 'What should I do if an order is late or incorrect?', 'answer' => 'Use the dispute or support option shown on the order as soon as possible, before its stated deadline. Keep the order reference, messages and delivery evidence available for review.'],
                ['question' => 'Can I trade crypto on Greenland now?', 'answer' => 'No. Crypto P2P is currently a preview. Trading must remain disabled until legal, compliance and provider approvals are documented.'],
                ['question' => 'Will support ask me for my password or one-time code?', 'answer' => 'No. Never share your password, one-time code, recovery code, private key or seed phrase with anyone claiming to help you.'],
            ],
        ],

        'support' => [
            'eyebrow' => 'Need a hand?',
            'title' => 'Concerned about an order or account?',
            'description' => 'Sign in and use the support options available in your account. Include the order reference and relevant evidence, but never send passwords, one-time codes or full payment credentials.',
            'primary_cta' => ['label' => 'Sign in for support', 'url' => '/login'],
            'secondary_cta' => ['label' => 'Back to Greenland', 'url' => '/'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Services catalog page
    |--------------------------------------------------------------------------
    | The service cards themselves are shared with the home page's services
    | section. These defaults provide the additional catalog guidance.
    */
    'services_page' => [
        'meta' => [
            'title' => 'Explore Greenland services',
            'description' => 'Explore digital services for connectivity, digital products, online growth and business, with clear steps before you order.',
        ],

        'hero' => [
            'eyebrow' => 'Explore Greenland',
            'title' => 'Digital services, all in one place.',
            'description' => 'From staying connected to growing a profile or getting a project done, find a service, understand the steps and check the details before you order.',
            'primary_cta' => ['label' => 'Explore services', 'url' => '#gl-services'],
            'secondary_cta' => ['label' => 'Safety and rules', 'url' => '/safety'],
            'highlights' => [
                ['title' => 'Start with your goal', 'text' => 'Browse by the result you need.', 'icon' => 'search'],
                ['title' => 'See the next steps', 'text' => 'Each service preview shows a simple flow.', 'icon' => 'check'],
                ['title' => 'Check what is available', 'text' => 'Providers and countries can differ.', 'icon' => 'globe'],
            ],
        ],

        'benefits' => [
            'eyebrow' => 'A clearer way to choose',
            'title' => 'Know what you are ordering.',
            'description' => 'The service cards bring the first questions together, so you can compare the process before committing.',
            'cards' => [
                ['title' => 'See the steps', 'text' => 'Each service preview outlines what happens from choosing an option to receiving the result.', 'icon' => 'check'],
                ['title' => 'Review the details', 'text' => 'Read the description, sample price, timing and service notes before you continue.', 'icon' => 'file-text'],
                ['title' => 'Check local availability', 'text' => 'Provider coverage, inventory and prices may differ by country and can change.', 'icon' => 'globe'],
                ['title' => 'Find help when needed', 'text' => 'Use the support options in your account for order questions, and keep relevant details with the order.', 'icon' => 'message-circle'],
            ],
        ],

        'how' => [
            'eyebrow' => 'Simple to get started',
            'title' => 'Choose, review, then follow through.',
            'description' => 'A straightforward path helps you know what to expect before and after placing an order.',
            'steps' => [
                ['title' => 'Pick a service', 'text' => 'Start with the category that matches what you need.', 'icon' => 'search'],
                ['title' => 'Read the offer', 'text' => 'Check the total, delivery details, eligibility and terms before you confirm.', 'icon' => 'file-text'],
                ['title' => 'Follow the order', 'text' => 'Use the instructions shown for the service and keep order messages and evidence together.', 'icon' => 'check'],
            ],
        ],

        'faq' => [
            'eyebrow' => 'Good to know',
            'title' => 'Questions before you order?',
            'description' => 'A few useful details about the catalog and its availability.',
            'faqs' => [
                ['question' => 'Are the prices on this page guaranteed?', 'answer' => 'No. The home service cards use sample prices and timing for illustration. Review the current offer and final total shown before placing an order.'],
                ['question' => 'Are every service and provider available in my country?', 'answer' => 'Availability depends on the provider, service, inventory and your country. Check the specific service details before ordering.'],
                ['question' => 'How should I choose between services?', 'answer' => 'Start with the outcome you need, then compare the service description, steps, timing, price and terms. Ask support if something is unclear.'],
                ['question' => 'Where can I get help with an order?', 'answer' => 'Sign in and use the support options available in your account. Keep the order reference and relevant evidence handy, but never share passwords or one-time codes.'],
            ],
        ],

        'cta' => [
            'eyebrow' => 'Find your next step',
            'title' => 'Start with what you need.',
            'description' => 'Explore the catalog, compare the service details and choose the option that fits.',
            'primary_cta' => ['label' => 'Create an account', 'url' => '/register'],
            'secondary_cta' => ['label' => 'Read safety guidance', 'url' => '/safety'],
        ],
    ],

    'service_pages' => [
        'social' => [
            'home_service' => 'Social marketing',
            'meta' => [
                'title' => 'Social marketing services',
                'description' => 'Compare social marketing services, delivery details and eligibility before you order.',
            ],
            'eyebrow' => 'Social marketing',
            'title' => 'Choose social services with the details up front.',
            'description' => 'Compare platform-specific services and review delivery, quantity and eligibility terms before choosing an offer. Never share your social account password.',
            'comparison_title' => 'Know what to compare',
            'comparison_description' => 'Offer details vary. Check these fields before you decide.',
            'listings' => [
                ['type' => 'Engagement', 'title' => 'Profile growth service', 'detail' => 'Compare platform, quantity, delivery estimates and refill terms.', 'price' => 'Provider pricing varies'],
                ['type' => 'Video', 'title' => 'Video visibility service', 'detail' => 'Review eligible content, start time, quality notes and cancellation terms.', 'price' => 'Provider pricing varies'],
            ],
            'comparison' => [
                ['label' => 'Platform and service', 'detail' => 'Confirm the platform, service type and the account or content that is eligible.'],
                ['label' => 'Quantity limits', 'detail' => 'Review the minimum and maximum quantity supported by the offer.'],
                ['label' => 'Delivery estimate', 'detail' => 'Check when delivery is expected to start and how long it may take.'],
                ['label' => 'Refill and cancellation', 'detail' => 'Read whether refill or cancellation is available and the conditions that apply.'],
                ['label' => 'Quality and compliance', 'detail' => 'Review quality notes and ensure the service follows the platform rules.'],
            ],
            'steps' => [
                ['title' => 'Choose a platform', 'detail' => 'Select the platform and service type that match your intended use.'],
                ['title' => 'Review the offer', 'detail' => 'Compare quantity, delivery estimates, quality notes and the full terms.'],
                ['title' => 'Follow the instructions', 'detail' => 'Provide only the information the offer requires. A legitimate service should never need your password.'],
            ],
            'notice' => 'Use services only in ways allowed by the relevant social platform. Results are not guaranteed, and Greenland will never ask for your account password.',
            'faqs' => [
                ['question' => 'Will a service guarantee more engagement?', 'answer' => 'No. Outcomes depend on many factors and cannot be guaranteed. Review the specific offer and the platform rules before ordering.'],
                ['question' => 'Should I share my password to complete an order?', 'answer' => 'No. Never share your password, recovery codes or one-time login codes. Stop and contact support if an offer requests them.'],
            ],
        ],
        'numbers' => [
            'home_service' => 'Temporary numbers',
            'meta' => [
                'title' => 'Temporary numbers',
                'description' => 'Review country, service, rental duration and expiry terms for temporary-number offers.',
            ],
            'eyebrow' => 'Temporary numbers',
            'title' => 'Check the number, service and time window first.',
            'description' => 'Compare the country, supported app or service, rental period and code-delivery status. Use temporary numbers only for legitimate purposes you are authorized to complete.',
            'comparison_title' => 'Review number details',
            'comparison_description' => 'Availability and terms depend on the country and service selected.',
            'listings' => [
                ['type' => 'Short rental', 'title' => 'Single-use verification number', 'detail' => 'Check the supported app, country, code status and expiry before choosing.', 'price' => 'Provider pricing varies'],
                ['type' => 'Rental period', 'title' => 'Time-limited number access', 'detail' => 'Compare the rental window, renewal options and refund conditions.', 'price' => 'Provider pricing varies'],
            ],
            'comparison' => [
                ['label' => 'Country and app', 'detail' => 'Confirm the number country and the specific app or service it supports.'],
                ['label' => 'Rental period and expiry', 'detail' => 'Check when access begins, how long it lasts and when the number expires.'],
                ['label' => 'Code status', 'detail' => 'Understand how incoming codes are displayed and what status updates mean.'],
                ['label' => 'Refund and cancellation', 'detail' => 'Read the conditions for unavailable numbers, failed delivery and cancellation.'],
                ['label' => 'Permitted use', 'detail' => 'Use the service only where you are authorized; do not use it to bypass safeguards or access another person’s account.'],
            ],
            'steps' => [
                ['title' => 'Select a supported service', 'detail' => 'Choose the country and app or service shown on the offer.'],
                ['title' => 'Check the rental window', 'detail' => 'Review the duration, expiry time and refund or cancellation rules.'],
                ['title' => 'Use it lawfully', 'detail' => 'Only complete verification for accounts and services you are authorized to use.'],
            ],
            'notice' => 'Temporary numbers are for legitimate, authorized use only. They must not be used to evade account restrictions, impersonate others or access accounts without permission.',
            'faqs' => [
                ['question' => 'Can I use a temporary number for any app?', 'answer' => 'No. Support varies by offer and country. Check the listed app or service and the number’s current availability before ordering.'],
                ['question' => 'Can I keep using a number after it expires?', 'answer' => 'Access depends on the rental terms. Check the exact expiry and retention details shown for the offer.'],
            ],
        ],
        'esim' => [
            'home_service' => 'eSIM and data',
            'meta' => [
                'title' => 'eSIM and mobile data',
                'description' => 'Compare eSIM coverage, data allowance, validity and device compatibility before you buy.',
            ],
            'eyebrow' => 'eSIM and data',
            'title' => 'Find a data plan that fits your trip and device.',
            'description' => 'Compare coverage, data allowance and validity, then check device compatibility and activation instructions before choosing an eSIM offer.',
            'comparison_title' => 'Check plan compatibility',
            'comparison_description' => 'Coverage, networks and activation rules vary by plan and destination.',
            'listings' => [
                ['type' => 'Regional', 'title' => 'Regional data plan', 'detail' => 'Compare covered destinations, data allowance, validity and supported networks.', 'price' => 'Provider pricing varies'],
                ['type' => 'Single country', 'title' => 'Local data plan', 'detail' => 'Check destination coverage, device support and activation requirements.', 'price' => 'Provider pricing varies'],
            ],
            'comparison' => [
                ['label' => 'Coverage and network', 'detail' => 'Check the countries or regions covered and which local networks are available.'],
                ['label' => 'Data and validity', 'detail' => 'Compare the data allowance, plan duration and when the validity period begins.'],
                ['label' => 'Device compatibility', 'detail' => 'Confirm your device supports eSIM and is not restricted by a carrier lock.'],
                ['label' => 'Activation instructions', 'detail' => 'Review when to install or activate the eSIM and what connection is required.'],
                ['label' => 'Plan restrictions', 'detail' => 'Check hotspot, roaming, top-up and unused-data terms where provided.'],
            ],
            'steps' => [
                ['title' => 'Check your destination', 'detail' => 'Choose a plan that explicitly lists the countries or regions you will visit.'],
                ['title' => 'Confirm your device', 'detail' => 'Verify eSIM support and carrier-unlock status before purchasing.'],
                ['title' => 'Follow activation guidance', 'detail' => 'Install and activate at the time specified by the provider to avoid using validity early.'],
            ],
            'notice' => 'Network coverage and speeds depend on destination, local carrier conditions and device compatibility. Confirm the plan terms before installing or activating it.',
            'faqs' => [
                ['question' => 'Will every eSIM work on my phone?', 'answer' => 'No. Device support and carrier-lock status matter. Check your device specifications and the offer’s compatibility details first.'],
                ['question' => 'When does my data-plan validity start?', 'answer' => 'It depends on the plan. Review the activation and validity terms shown for the offer before installation.'],
            ],
        ],
        'gift-cards' => [
            'home_service' => 'Gift cards',
            'meta' => [
                'title' => 'Gift cards and digital codes',
                'description' => 'Check gift-card region, currency, denomination, delivery and redemption terms before ordering.',
            ],
            'eyebrow' => 'Gift cards and digital codes',
            'title' => 'Check the region and redemption terms before you buy.',
            'description' => 'Compare digital gift cards and eligible subscriptions by brand, region, currency and delivery method. Confirm that the code can be redeemed where you need it.',
            'comparison_title' => 'Check the code details',
            'comparison_description' => 'Digital codes may be region-locked and redemption rules differ by issuer.',
            'listings' => [
                ['type' => 'Gift card', 'title' => 'Digital gift card', 'detail' => 'Verify issuer, region, currency, denomination and redemption rules.', 'price' => 'Provider pricing varies'],
                ['type' => 'Subscription', 'title' => 'Digital subscription code', 'detail' => 'Check account eligibility, subscription term, delivery and renewal conditions.', 'price' => 'Provider pricing varies'],
            ],
            'comparison' => [
                ['label' => 'Brand and region', 'detail' => 'Confirm the issuing brand, eligible country or region and any store restrictions.'],
                ['label' => 'Value and currency', 'detail' => 'Check the denomination, currency and whether the displayed value matches your intended use.'],
                ['label' => 'Delivery method', 'detail' => 'Review how the code is delivered and the expected delivery time.'],
                ['label' => 'Redemption and expiry', 'detail' => 'Read the issuer’s redemption steps, expiry date and applicable restrictions.'],
                ['label' => 'Refund terms', 'detail' => 'Understand the offer’s refund rules, especially after a code has been revealed or redeemed.'],
            ],
            'steps' => [
                ['title' => 'Choose the right region', 'detail' => 'Match the code’s country and currency to the account or store where you will redeem it.'],
                ['title' => 'Review issuer terms', 'detail' => 'Check denomination, expiry, restrictions and refund conditions before confirming.'],
                ['title' => 'Keep the code private', 'detail' => 'Use the delivery instructions in your order and do not post or share the code publicly.'],
            ],
            'notice' => 'A revealed or redeemed digital code may not be refundable. Verify the region, issuer and redemption terms before completing an order.',
            'faqs' => [
                ['question' => 'Can I redeem a gift card in another country?', 'answer' => 'Not always. Issuers may restrict redemption by country, currency or account region, so verify compatibility before ordering.'],
                ['question' => 'What if a delivered code does not work?', 'answer' => 'Follow the order’s support process and provide relevant evidence. Do not share the code publicly or outside the official support channel.'],
            ],
        ],
        'proxies' => [
            'home_service' => 'Proxies',
            'meta' => [
                'title' => 'Proxy services',
                'description' => 'Compare proxy type, location, session behavior, bandwidth and acceptable-use terms.',
            ],
            'eyebrow' => 'Proxy services',
            'title' => 'Compare proxy access and usage terms clearly.',
            'description' => 'Review proxy type, location, session behavior and limits before choosing. Use network services responsibly and in accordance with applicable laws and site policies.',
            'comparison_title' => 'Compare proxy specifications',
            'comparison_description' => 'Check the technical details and acceptable-use policy for each offer.',
            'listings' => [
                ['type' => 'Rotating', 'title' => 'Rotating proxy access', 'detail' => 'Review proxy type, location, rotation behavior, bandwidth and term.', 'price' => 'Provider pricing varies'],
                ['type' => 'Static', 'title' => 'Static proxy access', 'detail' => 'Check location, session duration, connection limits and acceptable use.', 'price' => 'Provider pricing varies'],
            ],
            'comparison' => [
                ['label' => 'Proxy type', 'detail' => 'Check whether the offer is residential, mobile, datacenter or static ISP.'],
                ['label' => 'Location', 'detail' => 'Confirm available countries or regions and any location-specific limits.'],
                ['label' => 'Rotation and sessions', 'detail' => 'Review whether sessions rotate or stay sticky, and the session duration.'],
                ['label' => 'Bandwidth and term', 'detail' => 'Check data limits, connection limits and the length of access.'],
                ['label' => 'Credentials and acceptable use', 'detail' => 'Understand how credentials are delivered and which activities are prohibited.'],
            ],
            'steps' => [
                ['title' => 'Choose the appropriate type', 'detail' => 'Match the proxy type and region to a permitted, legitimate use case.'],
                ['title' => 'Review limits', 'detail' => 'Check session behavior, bandwidth, duration and connection requirements.'],
                ['title' => 'Follow acceptable-use rules', 'detail' => 'Do not use the service for fraud, harassment, unauthorized access or evading a platform’s enforcement.'],
            ],
            'notice' => 'Proxy access must not be used for fraud, unauthorized access, harassment or evading bans and other platform safeguards. Follow the provider’s acceptable-use policy.',
            'faqs' => [
                ['question' => 'Which proxy type should I choose?', 'answer' => 'It depends on your lawful use case. Compare the type, location, session behavior and limitations rather than assuming one type fits every need.'],
                ['question' => 'Can I use proxies to bypass a website ban?', 'answer' => 'No. Do not use proxy services to evade bans, access controls or other safeguards.'],
            ],
        ],
        'domains' => [
            'home_service' => 'Domains',
            'meta' => [
                'title' => 'Domain names',
                'description' => 'Review domain registration, renewal, DNS, ownership and transfer terms before you register.',
            ],
            'eyebrow' => 'Domains',
            'title' => 'Register the right domain with renewal terms in view.',
            'description' => 'Compare domain extensions and registration details. Check renewal pricing, ownership, DNS management and transfer rules before placing a registration request.',
            'comparison_title' => 'Review registration details',
            'comparison_description' => 'A domain is not yours until the registration has been successfully confirmed.',
            'listings' => [
                ['type' => 'Standard', 'title' => 'Standard domain registration', 'detail' => 'Check extension availability, registration term, renewal cost and DNS controls.', 'price' => 'Provider pricing varies'],
                ['type' => 'Premium', 'title' => 'Premium domain request', 'detail' => 'Review the quoted price, ownership details, renewal terms and transfer rules.', 'price' => 'Quote required'],
            ],
            'comparison' => [
                ['label' => 'Extension and availability', 'detail' => 'Confirm the requested name and extension are available and eligible for registration.'],
                ['label' => 'Registration and renewal', 'detail' => 'Check the initial term, renewal price and any recurring charges.'],
                ['label' => 'Registrant ownership', 'detail' => 'Understand how ownership details are recorded and how account access is provided.'],
                ['label' => 'DNS management', 'detail' => 'Review which DNS controls are included and how changes are made.'],
                ['label' => 'Privacy and transfers', 'detail' => 'Check privacy options, transfer restrictions and any applicable waiting periods.'],
            ],
            'steps' => [
                ['title' => 'Check the name', 'detail' => 'Confirm spelling, extension and availability before submitting a request.'],
                ['title' => 'Review ongoing costs', 'detail' => 'Read registration, renewal and transfer terms, not only the initial price.'],
                ['title' => 'Verify ownership', 'detail' => 'After registration, confirm the registrant details and account access are correct.'],
            ],
            'notice' => 'Domain availability can change before registration completes. Check ownership, renewal pricing and transfer rules before submitting your request.',
            'faqs' => [
                ['question' => 'Does a search result mean the domain is registered for me?', 'answer' => 'No. Availability is not ownership. Registration is complete only after the provider confirms it and the registrant details are verified.'],
                ['question' => 'Will the renewal price match the first-year price?', 'answer' => 'Not necessarily. Review renewal and any additional fees before choosing a domain.'],
            ],
        ],
        'websites' => [
            'home_service' => 'Websites built for you',
            'meta' => [
                'title' => 'Custom websites',
                'description' => 'Compare website scope, included pages, revisions, delivery time and handover terms.',
            ],
            'eyebrow' => 'Websites built for you',
            'title' => 'Agree on the scope before your website work begins.',
            'description' => 'Compare website packages by included pages, features, revision terms and delivery. A clear brief helps you understand what will be built and handed over.',
            'comparison_title' => 'Define the project scope',
            'comparison_description' => 'Confirm deliverables and ownership expectations before work starts.',
            'listings' => [
                ['type' => 'Starter', 'title' => 'Starter website project', 'detail' => 'Agree on pages, core features, revisions, timeline and handover.', 'price' => 'Quote required'],
                ['type' => 'Custom', 'title' => 'Custom website project', 'detail' => 'Define integrations, milestones, hosting needs and ongoing support.', 'price' => 'Quote required'],
            ],
            'comparison' => [
                ['label' => 'Pages and features', 'detail' => 'List the pages, integrations and features included in the package.'],
                ['label' => 'Revisions and approvals', 'detail' => 'Check how many revisions are included and how design approvals work.'],
                ['label' => 'Domain and hosting', 'detail' => 'Clarify whether domain registration, hosting and ongoing costs are included.'],
                ['label' => 'Timeline', 'detail' => 'Review estimated delivery dates and what the provider needs from you.'],
                ['label' => 'Handover and support', 'detail' => 'Agree on access, source files, maintenance and post-delivery support.'],
            ],
            'steps' => [
                ['title' => 'Share a useful brief', 'detail' => 'Describe your goals, audience, required pages and examples of the style you want.'],
                ['title' => 'Confirm deliverables', 'detail' => 'Agree on features, revisions, timing, ownership and any ongoing costs.'],
                ['title' => 'Review the handover', 'detail' => 'Test the delivered site and confirm you receive the agreed access and materials.'],
            ],
            'notice' => 'Do not begin work until the scope, milestones, revision limits, ownership and any recurring hosting costs are clear in the order terms.',
            'faqs' => [
                ['question' => 'Does a website package always include hosting?', 'answer' => 'No. Hosting, domain registration and maintenance vary by package. Check each item in the offer before you order.'],
                ['question' => 'Who owns the finished website?', 'answer' => 'Ownership and handover terms depend on the agreement. Confirm access, files and rights in writing before work begins.'],
            ],
        ],
        'freelance' => [
            'home_service' => 'Freelance work',
            'meta' => [
                'title' => 'Freelance services',
                'description' => 'Compare freelancer portfolios, scope, milestones, revisions and delivery terms.',
            ],
            'eyebrow' => 'Freelance work',
            'title' => 'Find the right freelancer by agreeing on the work.',
            'description' => 'Review relevant portfolios and define deliverables, milestones and revision terms before a project starts. Keep decisions and work updates in the order conversation.',
            'comparison_title' => 'Make the project expectations clear',
            'comparison_description' => 'A written scope helps both sides understand what completion means.',
            'listings' => [
                ['type' => 'Fixed scope', 'title' => 'Fixed-scope freelance task', 'detail' => 'Confirm deliverables, revision limits, timing and acceptance criteria.', 'price' => 'Quote required'],
                ['type' => 'Milestones', 'title' => 'Milestone-based project', 'detail' => 'Agree on progress reviews, dependencies and payment terms for each stage.', 'price' => 'Quote required'],
            ],
            'comparison' => [
                ['label' => 'Portfolio and fit', 'detail' => 'Review relevant examples and confirm the provider has experience with your type of work.'],
                ['label' => 'Scope and deliverables', 'detail' => 'Describe exactly what will be delivered and what is not included.'],
                ['label' => 'Milestones and timing', 'detail' => 'Agree on progress checkpoints, dependencies and expected delivery dates.'],
                ['label' => 'Revisions and acceptance', 'detail' => 'Check revision limits and how completed work will be reviewed and accepted.'],
                ['label' => 'Payment and dispute terms', 'detail' => 'Read the platform’s published payment, cancellation and dispute process before you begin.'],
            ],
            'steps' => [
                ['title' => 'Share your brief', 'detail' => 'Explain the outcome, constraints, timeline and materials the freelancer will need.'],
                ['title' => 'Agree on milestones', 'detail' => 'Confirm deliverables, revision limits and review points in the order details.'],
                ['title' => 'Review the work', 'detail' => 'Use the documented process to request agreed changes or confirm delivery.'],
            ],
            'notice' => 'Keep project scope, approvals and payment on the platform. Do not assume escrow or guaranteed outcomes unless the platform’s published terms explicitly provide them.',
            'faqs' => [
                ['question' => 'Should I pay outside the platform?', 'answer' => 'Use the platform’s published payment process. Off-platform payments may not be covered by its support or dispute process.'],
                ['question' => 'What if the delivered work differs from the brief?', 'answer' => 'Refer to the agreed scope and revision terms, keep relevant evidence in the order and follow the platform’s support process.'],
            ],
        ],
        'top-ups' => [
            'home_service' => 'Mobile top-ups',
            'meta' => [
                'title' => 'Mobile top-ups',
                'description' => 'Check country, operator, destination number, denomination and delivery status before topping up.',
            ],
            'eyebrow' => 'Mobile top-ups',
            'title' => 'Verify the operator and number before sending credit.',
            'description' => 'Choose the destination country and mobile operator, then confirm the number and denomination carefully. Delivery and reversal options depend on the operator and top-up provider.',
            'comparison_title' => 'Check recipient and delivery details',
            'comparison_description' => 'Top-ups may be difficult to reverse after they are sent.',
            'listings' => [
                ['type' => 'Airtime', 'title' => 'Mobile airtime top-up', 'detail' => 'Verify country, operator, destination number, denomination and delivery status.', 'price' => 'Provider pricing varies'],
                ['type' => 'Data', 'title' => 'Mobile data bundle', 'detail' => 'Check operator eligibility, bundle validity and how successful delivery is confirmed.', 'price' => 'Provider pricing varies'],
            ],
            'comparison' => [
                ['label' => 'Country and operator', 'detail' => 'Confirm the destination country and the recipient’s current mobile operator.'],
                ['label' => 'Number format', 'detail' => 'Check the country code and number carefully before confirming.'],
                ['label' => 'Amount and currency', 'detail' => 'Review the denomination, currency and any fees shown before payment.'],
                ['label' => 'Delivery status', 'detail' => 'Understand how pending, successful or failed delivery is reported.'],
                ['label' => 'Failure and refund terms', 'detail' => 'Read the provider’s process for failed, delayed or misdirected top-ups.'],
            ],
            'steps' => [
                ['title' => 'Select the destination', 'detail' => 'Choose the correct country and verify the operator supports the number.'],
                ['title' => 'Double-check the number', 'detail' => 'Confirm the country code and every digit with the recipient before paying.'],
                ['title' => 'Track delivery', 'detail' => 'Use the order status and provider instructions if delivery is delayed or unsuccessful.'],
            ],
            'notice' => 'Confirm the recipient number and operator before placing an order. Completed top-ups may not be reversible; check the current failure and refund terms.',
            'faqs' => [
                ['question' => 'Can I reverse a top-up sent to the wrong number?', 'answer' => 'Reversal depends on the operator and provider and may not be possible after completion. Verify the destination carefully before confirming.'],
                ['question' => 'How long does delivery take?', 'answer' => 'Timing varies by country, operator and provider. Check the offer and order status for the current estimate.'],
            ],
        ],
    ],

    'legal_page' => [
        'meta' => [
            'title' => 'Legal and policies',
            'description' => 'Read Greenland’s terms, privacy, cookie, order, seller, payments and acceptable-use policies.',
        ],
        'eyebrow' => 'Legal information',
        'title' => 'Legal and policies',
        'description' => 'Review the policies that explain how Greenland works, what to expect from orders and how we handle your information.',
        'empty_title' => 'No policies are published yet.',
        'empty_description' => 'Please check back later or contact support if you need help with a current order.',
    ],

    'help_page' => [
        'meta' => [
            'title' => 'Help Center',
            'description' => 'Find clear answers about orders, payments, seller verification, account safety, and available services.',
        ],
        'eyebrow' => 'Help Center',
        'title' => 'How can we help?',
        'description' => 'Search practical answers about orders, payments, services, and keeping your account safe.',
        'search_label' => 'Search help answers',
        'search_placeholder' => 'Search FAQs...',
        'search_button' => 'Search',
        'topics_title' => 'Browse by topic',
        'all_topics' => 'All questions',
        'results_title' => 'Answers to help you move forward',
        'empty_title' => 'No answers found',
        'empty_description' => 'Try a different search or choose another topic.',
        'clear_filters' => 'Clear search and filters',
        'support' => [
            'eyebrow' => 'Still need a hand?',
            'title' => 'Talk to our support team',
            'description' => 'For an order question, sign in and use the support options shown with that order. Include the order reference and relevant evidence.',
            'sign_in' => 'Sign in for support',
            'open_account' => 'Open your account',
            'email' => 'Email support',
            'phone' => 'Call support',
            'hours' => 'Support hours',
            'no_contacts' => 'No public email or phone is configured yet. Sign in to check the support options available to your account.',
            'unavailable' => 'Account support is currently unavailable. Please try again later.',
            'safety_note' => 'Support will never ask for your password, one-time code, recovery phrase, private key, or full payment credentials.',
        ],
    ],
];
