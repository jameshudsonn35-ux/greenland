<?php

return [
    // First (and only) admin created by AdminSeeder.
    'bootstrap' => [
        'name'     => env('ADMIN_NAME', 'Super Administrator'),
        'email'    => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    // LOCAL development only. Lets an admin without 2FA open the panel. Ignored in every other environment.
    'skip_mfa_in_local' => (bool) env('ADMIN_SKIP_MFA_LOCAL', false),

    'secure_url' => env('ADMIN_SECURE_URL', 'admin'),

    'ip_restriction' => (bool) env('ADMIN_IP_RESTRICTION', false),
];