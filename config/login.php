<?php

return [
    // Name of the invisible bait field. Bots hard-code names, so change it any time.
    'honeypot_field' => env('LOGIN_HONEYPOT_FIELD', 'website_url'),

    'challenge_field' => '_login_challenge',

    // Hard input limits (stops oversized-input abuse before any hashing happens).
    'max_email_length' => 190,
    'max_password_length' => 256,
];