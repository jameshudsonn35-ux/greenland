<?php

return [
    // Name of the invisible bait field. Change it any time; bots hard-code names.
    'honeypot_field' => env('REGISTRATION_HONEYPOT_FIELD', 'company_website'),

    'challenge_field' => '_challenge',
    'referral_cookie' => 'gl_ref',

    // Exact names nobody may register.
    'reserved_usernames' => [
        'admin', 'administrator', 'root', 'system', 'support', 'help', 'helpdesk', 'staff', 'moderator', 'mod',
        'security', 'billing', 'finance', 'official', 'verified', 'api', 'www', 'mail', 'email', 'ftp', 'test',
        'demo', 'null', 'undefined', 'me', 'you', 'user', 'users', 'seller', 'sellers', 'store', 'shop',
        'marketplace', 'wallet', 'orders', 'login', 'logout', 'register', 'signup', 'signin', 'settings',
        'dashboard', 'about', 'contact', 'legal', 'privacy', 'terms', 'status', 'blog', 'news', 'press',
        'careers', 'abuse', 'postmaster', 'webmaster', 'noreply', 'info', 'sales', 'team',
    ],

    // Usernames containing any of these are refused (brand and authority impersonation).
    'reserved_fragments' => ['greenland', 'admin', 'support', 'staff', 'official', 'moderator', 'security', 'billing'],

    'common_passwords' => [
        'password', 'password1', 'password123', '12345678', '123456789', '1234567890', 'qwertyuiop', 'qwerty123',
        'iloveyou', 'admin123', 'welcome1', 'welcome123', 'letmein123', 'abc12345', 'passw0rd', 'p@ssw0rd',
        '11111111', '00000000', 'greenland', 'greenland1', 'greenland123', 'changeme', 'trustno1', 'monkey123',
    ],
];