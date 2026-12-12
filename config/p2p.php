<?php

return [
    'layout' => env('P2P_LAYOUT', 'layouts::public'),
    'help' => [
        'page_title' => 'How P2P trading works',
        'hero_label' => ':site_name P2P',
        'hero_description' => 'Buy crypto from approved merchants using your :site_name wallet. Your fiat funds stay restricted until you confirm the crypto has arrived.',
        'steps_heading' => 'A safer trade, step by step',
        'safety_kicker' => 'Important protection',
        'safety_heading' => 'Trade safely',
        'safety_description' => 'Keep these checks in mind throughout every P2P order.',
        'safety_disclaimer' => ':site_name provides the order and wallet-hold workflow; crypto transfers are sent directly by merchants and are not independently verified by :site_name.',
        'browse_offers_label' => 'Browse offers',
        'my_orders_label' => 'My orders',
    ],
    'market' => [
        'transfer_notice' => [
            'title' => 'Transfer safety',
            'action_label' => 'Safety tips',
            'checklist_title' => 'Keep these checks in mind',
            'message' => 'The seller transfers crypto directly to the address you provide. The transaction reference is not independently verified by :site_name; check your wallet before confirming receipt.',
        ],
    ],
    'steps' => [
        ['Choose an offer', 'Compare verified merchants, price, order limits, and network before choosing an offer.'],
        ['Place your order', 'Your fiat amount is held in your :site_name wallet while the order is open.'],
        ['Receive the crypto', 'The merchant sends crypto directly to the receiving address and network you selected.'],
        ['Verify before confirming', 'Check that the crypto is visible in your own wallet. :site_name does not independently verify blockchain transfers.'],
        ['Get help if needed', 'Keep communication on :site_name and open a dispute from the order page if something is wrong.'],
    ],
    'safety' => [
        'Only confirm receipt after the crypto is visible in your wallet, not after a screenshot or transaction reference.',
        'Check the asset, network, receiving address, and amount before placing an order.',
        'Never pay, chat, or share personal information outside :site_name.',
        'Never share your password, verification codes, or wallet recovery phrase.',
        'If a transfer is missing or incorrect, keep the order open and use the dispute option.',
    ],
];
