<?php

return [
    'copy' => [
        'catalog' => [
            'eyebrow' => 'Premium subscriptions',
            'headline' => 'Upgrade your account with a premium plan',
            'description' => 'Choose a service and plan, then submit your request securely from your wallet. We only ask for the account details needed by the selected plan.',
            'disclaimer_title' => 'Independent service',
            'disclaimer' => 'Greenland is not affiliated with or endorsed by the brands listed. Brand names belong to their respective owners.',
        ],
        'how_it_works' => [
            'eyebrow' => 'Premium subscriptions',
            'title' => 'How it works',
            'intro' => 'We help you arrange a premium subscription for your own account.',
            'steps' => [
                [
                    'title' => 'Choose a service and plan',
                    'description' => 'Compare available subscriptions, durations and prices. Check the plan requirements before continuing.',
                ],
                [
                    'title' => 'Enter your account details',
                    'description' => 'Provide only the account identifier requested by that plan, such as a username, phone number or profile link.',
                ],
                [
                    'title' => 'Review and pay',
                    'description' => 'Check the account details and full price, then submit the order using your wallet balance.',
                ],
                [
                    'title' => 'Track your order',
                    'description' => 'Check My orders for the latest status. You can cancel an order for a wallet refund while it is still queued and work has not started.',
                ],
            ],
            'safety_title' => 'Keep your account secure',
            'safety' => 'We never need your password, one-time login code, session cookie or recovery phrase. Do not share them with anyone.',
            'close' => 'Got it',
        ],
        'checkout' => [
            'step_labels' => [
                1 => 'Plan',
                2 => 'Account',
                3 => 'Review',
            ],
            'account_heading' => 'Your account details',
            'region_label' => 'Your account country or region',
            'region_help' => 'Only regions supported by this plan are listed.',
            'region_required' => 'Select your account country or region.',
            'region_review_label' => 'Account region',
            'estimate_label' => 'Estimated fulfillment: :time',
            'note_label' => 'A note for our team',
            'note_placeholder' => 'Share helpful context about your subscription request. Do not include passwords or login codes.',
            'fulfillment_notice' => 'The estimate is a guide, not a guarantee. Check My orders for the latest status.',
            'review_heading' => 'Account to upgrade',
            'confirm_account' => 'I checked the details above and they belong to the account I want to upgrade.',
            'confirm_disclaimer' => 'Incorrect details may prevent us from completing your request.',
            'payment_note' => ':amount will be charged from your wallet when you submit the order. You can cancel for a wallet refund while the order is queued and work has not started. Contact support if you need help.',
            'order_placed' => 'Payment was taken from your wallet. Your request is in the queue; check My orders for its latest status.',
        ],
        'orders' => [
            'account_label' => 'Account',
            'account_heading' => 'Account details',
            'region_label' => 'Region: :region',
            'account_masked_notice' => 'Account details are masked here to protect your privacy.',
            'empty_title' => 'No premium orders yet',
            'empty_description' => 'Subscription requests you place will appear here so you can check their status.',
        ],
        'statuses' => [
            'queued' => 'Your payment is confirmed and the order is queued. You can cancel it for a wallet refund while it remains queued and work has not started.',
            'processing' => 'Your subscription request is being handled. Check this order for its latest status.',
            'awaiting_recipient' => 'We need an update from you before we can continue. Check the instructions on this order.',
            'manual_review' => 'Your subscription request is under review. Check back here for its status.',
            'completed' => 'This subscription request has been marked complete.',
            'failed' => 'We could not complete this order. Contact support about next steps.',
            'canceled' => 'This order was canceled and refunded to your wallet.',
        ],
        'notification' => [
            'placed_title' => 'Premium order placed',
            'placed_body' => 'Your order :number for :service is in the queue. Open My orders to check its status.',
        ],
        'canceled_toast' => 'The order was canceled and refunded to your wallet.',
    ],
];
