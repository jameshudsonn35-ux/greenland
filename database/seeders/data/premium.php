<?php

/*
|--------------------------------------------------------------------------
| Premium subscription catalogue
|--------------------------------------------------------------------------
| Keep "publish" true only while prices, fulfillment, and provider
| authorization have been reviewed and are ready for customer orders.
*/

$username = static fn (string $label, string $placeholder, string $help, int $max = 64): array => [[
    'key' => 'username',
    'label' => $label,
    'type' => 'username',
    'required' => true,
    'primary' => true,
    'placeholder' => $placeholder,
    'help' => $help,
    'max' => $max,
]];

$telegramFields = [
    [
        'key' => 'phone',
        'label' => 'Phone number linked to your Telegram account',
        'type' => 'phone',
        'required' => true,
        'primary' => true,
        'placeholder' => '+14155550123',
        'help' => 'Include the country code, starting with +.',
    ],
    [
        'key' => 'username',
        'label' => 'Telegram username (optional)',
        'type' => 'username',
        'required' => false,
        'placeholder' => 'jane_doe',
        'help' => 'Helps us verify that we have the right account.',
        'max' => 32,
    ],
];

$linkedinProfile = [[
    'key' => 'profile_url',
    'label' => 'Your LinkedIn profile link',
    'type' => 'url',
    'required' => true,
    'primary' => true,
    'placeholder' => 'https://www.linkedin.com/in/jane-doe',
    'help' => 'Open your profile and copy its link from the browser.',
    'hosts' => ['linkedin.com'],
]];

return [
    'currency' => 'USD',
    'publish' => true,
    'categories' => [
        [
            'name' => 'Social Media',
            'slug' => 'social-media',
            'icon' => 'users',
            'description' => 'Premium subscriptions for social platforms.',
            'services' => [
                [
                    'code' => 'x_premium',
                    'name' => 'X Premium',
                    'icon' => 'at-symbol',
                    'image' => 'social/X-icon.png',
                    'color' => '#111827',
                    'featured' => true,
                    'short' => 'Upgrade your X account with a Premium subscription.',
                    'description' => 'Choose an X Premium plan for your own account. We help arrange the subscription using the details you provide.',
                    'identifiers' => ['username'],
                    'eligibility' => [
                        'Your X account must already exist and be active.',
                        'Availability can depend on your account country.',
                    ],
                    'restrictions' => 'Check your username carefully before placing an order. We cannot redirect a subscription after work has started.',
                    'guide' => [
                        'intro' => 'We only need your public X username. A quick check helps make sure the request is for your account.',
                        'steps' => [
                            ['title' => 'Find your username', 'body' => 'Open your X profile. Your username is the @handle shown beneath your display name.'],
                            ['title' => 'Enter the handle', 'body' => 'Type it with or without the @ sign, and do not include spaces.'],
                            ['title' => 'Check the spelling', 'body' => 'Compare underscores and numbers carefully; similar handles can belong to different accounts.'],
                        ],
                        'checklist' => [
                            'The username matches my X profile exactly.',
                            'My account is active.',
                            'I have not entered a password or login code.',
                        ],
                        'after_order' => [
                            'Your payment is taken from your wallet and the order appears in My orders.',
                            'Check the order page for its latest status and any instructions.',
                            'If the order is still queued and work has not started, you can cancel it for a wallet refund.',
                        ],
                        'warnings' => ['Greenland is not affiliated with or endorsed by X Corp.'],
                    ],
                    'plans' => [
                        ['code' => 'm1', 'duration' => [1, 'month'], 'price' => '9.00', 'minutes' => 60, 'featured' => true, 'fields' => $username('X username', 'jane_doe', 'The @handle shown on your profile.', 15)],
                        ['code' => 'm12', 'duration' => [12, 'month'], 'price' => '89.00', 'was' => '108.00', 'minutes' => 120, 'fields' => $username('X username', 'jane_doe', 'The @handle shown on your profile.', 15)],
                    ],
                ],
                [
                    'code' => 'snapchat_plus',
                    'name' => 'Snapchat+',
                    'icon' => 'camera',
                    'image' => 'social/snapchat.png',
                    'color' => '#FACC15',
                    'short' => 'Upgrade your Snapchat account to Snapchat+.',
                    'description' => 'Choose a Snapchat+ duration for your own account. Enter the username shown on your Snapchat profile.',
                    'identifiers' => ['username'],
                    'eligibility' => [
                        'Your Snapchat account must already exist and be active.',
                        'Availability can depend on your account country.',
                    ],
                    'guide' => [
                        'intro' => 'Snapchat shows both a username and a display name. We need the username.',
                        'steps' => [
                            ['title' => 'Open your profile', 'body' => 'Your username appears on your profile beneath your display name.'],
                            ['title' => 'Enter your username', 'body' => 'Use the username, not your display name or phone number.'],
                        ],
                        'checklist' => [
                            'I entered my username, not my display name.',
                            'The spelling matches my profile exactly.',
                        ],
                        'after_order' => [
                            'Your order appears in My orders after payment.',
                            'Check the order details for its current status and any instructions.',
                        ],
                        'warnings' => ['Greenland is not affiliated with or endorsed by Snap Inc.'],
                    ],
                    'plans' => [
                        ['code' => 'm1', 'duration' => [1, 'month'], 'price' => '4.50', 'minutes' => 60, 'fields' => $username('Snapchat username', 'jane.doe', 'The username shown on your profile.', 15)],
                        ['code' => 'm6', 'duration' => [6, 'month'], 'price' => '24.00', 'was' => '27.00', 'minutes' => 120, 'fields' => $username('Snapchat username', 'jane.doe', 'The username shown on your profile.', 15)],
                        ['code' => 'm12', 'duration' => [12, 'month'], 'price' => '44.00', 'was' => '54.00', 'minutes' => 120, 'fields' => $username('Snapchat username', 'jane.doe', 'The username shown on your profile.', 15)],
                    ],
                ],
            ],
        ],
        [
            'name' => 'Messaging',
            'slug' => 'messaging',
            'icon' => 'chat-bubble-left-right',
            'description' => 'Premium subscriptions for chat and messaging apps.',
            'services' => [
                [
                    'code' => 'telegram_premium',
                    'name' => 'Telegram Premium',
                    'icon' => 'paper-airplane',
                    'image' => 'social/telegram.png',
                    'color' => '#229ED9',
                    'featured' => true,
                    'short' => 'Upgrade your Telegram account to Premium.',
                    'description' => 'Choose a Telegram Premium plan for your own account. We identify the account using its linked phone number.',
                    'identifiers' => ['phone', 'username'],
                    'eligibility' => [
                        'Your phone number must be linked to an existing Telegram account.',
                        'Your account must be able to receive a Premium subscription.',
                    ],
                    'restrictions' => 'Check the phone number carefully, including its country code. We cannot redirect a subscription after work has started.',
                    'guide' => [
                        'intro' => 'Telegram accounts are linked to phone numbers, so enter the exact number connected to your account.',
                        'steps' => [
                            ['title' => 'Use your linked number', 'body' => 'Enter the number connected to your Telegram account, including its country code.'],
                            ['title' => 'Start with +', 'body' => 'For example, use +1 for the United States or +234 for Nigeria, followed by your number.'],
                            ['title' => 'Add your username if available', 'body' => 'This optional detail can help us verify that the request is for your account.'],
                        ],
                        'checklist' => [
                            'The number starts with + and has the correct country code.',
                            'The number is linked to my Telegram account.',
                            'I have not entered a password or login code.',
                        ],
                        'after_order' => [
                            'Your order appears in My orders after payment.',
                            'Check the order page for its latest status and any instructions.',
                        ],
                        'warnings' => ['Greenland is not affiliated with or endorsed by Telegram. Never share a Telegram login code.'],
                    ],
                    'plans' => [
                        ['code' => 'm3', 'duration' => [3, 'month'], 'price' => '16.00', 'minutes' => 30, 'featured' => true, 'fields' => $telegramFields],
                        ['code' => 'm6', 'duration' => [6, 'month'], 'price' => '30.00', 'was' => '32.00', 'minutes' => 30, 'fields' => $telegramFields],
                        ['code' => 'm12', 'duration' => [12, 'month'], 'price' => '55.00', 'was' => '64.00', 'minutes' => 30, 'fields' => $telegramFields],
                    ],
                ],
                [
                    'code' => 'discord_nitro',
                    'name' => 'Discord Nitro',
                    'icon' => 'chat-bubble-oval-left',
                    'image' => 'social/discord.png',
                    'color' => '#5865F2',
                    'short' => 'Upgrade your Discord account with Nitro.',
                    'description' => 'Choose a Discord Nitro plan for your own account using the username shown on your profile.',
                    'identifiers' => ['username'],
                    'eligibility' => ['Your Discord account must already exist and be in good standing.'],
                    'guide' => [
                        'intro' => 'Use your Discord username, not a nickname used in a server.',
                        'steps' => [
                            ['title' => 'Open your profile', 'body' => 'Find the unique username shown on your Discord profile.'],
                            ['title' => 'Enter the username', 'body' => 'Use the profile username and check its spelling before continuing.'],
                        ],
                        'checklist' => [
                            'I entered my Discord username, not a server nickname.',
                            'The spelling matches my profile.',
                        ],
                        'after_order' => [
                            'Your order appears in My orders after payment.',
                            'Check the order details for its current status and any instructions.',
                        ],
                        'warnings' => ['Greenland is not affiliated with or endorsed by Discord.'],
                    ],
                    'plans' => [
                        ['code' => 'm1', 'duration' => [1, 'month'], 'price' => '10.00', 'minutes' => 60, 'fields' => $username('Discord username', 'jane_doe', 'The unique username shown on your profile.', 32)],
                        ['code' => 'm12', 'duration' => [12, 'month'], 'price' => '95.00', 'was' => '120.00', 'minutes' => 120, 'fields' => $username('Discord username', 'jane_doe', 'The unique username shown on your profile.', 32)],
                    ],
                ],
            ],
        ],
        [
            'name' => 'Productivity',
            'slug' => 'productivity',
            'icon' => 'briefcase',
            'description' => 'Premium plans for work and learning.',
            'services' => [
                [
                    'code' => 'linkedin_premium',
                    'name' => 'LinkedIn Premium',
                    'icon' => 'briefcase',
                    'image' => 'social/linkedin.png',
                    'color' => '#0A66C2',
                    'short' => 'Premium career tools for your LinkedIn profile.',
                    'description' => 'Choose a LinkedIn Premium plan for your own profile. We use its public profile link to identify the account.',
                    'identifiers' => ['url'],
                    'eligibility' => ['Your profile link must be a public linkedin.com address.'],
                    'guide' => [
                        'intro' => 'We need the link to your LinkedIn profile page.',
                        'steps' => [
                            ['title' => 'Open your profile in a browser', 'body' => 'Go to your LinkedIn profile page.'],
                            ['title' => 'Copy the profile link', 'body' => 'Copy the link from the browser address bar. It should look like https://www.linkedin.com/in/your-name.'],
                        ],
                        'checklist' => [
                            'The link starts with https:// and is a linkedin.com profile address.',
                            'The profile belongs to the account I want to upgrade.',
                        ],
                        'after_order' => [
                            'Your order appears in My orders after payment.',
                            'Check the order details for its current status and any instructions.',
                        ],
                        'warnings' => ['Greenland is not affiliated with or endorsed by LinkedIn.'],
                    ],
                    'plans' => [
                        ['code' => 'm1', 'duration' => [1, 'month'], 'price' => '35.00', 'minutes' => 120, 'fields' => $linkedinProfile],
                        ['code' => 'm12', 'duration' => [12, 'month'], 'price' => '299.00', 'was' => '420.00', 'minutes' => 240, 'fields' => $linkedinProfile],
                    ],
                ],
            ],
        ],
    ],
];
