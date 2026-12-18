<?php

return [
    'driver' => env('PAYMENTS_DRIVER', 'simulated'),
    'show_demo_marker' => (bool) env('PAYMENTS_DEMO_MARKER', false),
    'demo_otp' => env('PAYMENTS_DEMO_OTP', '123456'),
    'declined_card' => '4000000000000002',
    'currency' => 'EGP',
    'methods' => [
        /* No card entry in this build: a rider pays from the wallet or in cash, and a checkout
           that asks for a card number, an expiry and a CVC is a form nobody here can fill. The
           other methods below are real Egyptian wallets, and none of them asks for card data. */
        'vodafone' => ['icon' => 'fa-mobile-screen', 'ar' => 'فودافون كاش', 'en' => 'Vodafone Cash'],
        'instapay' => ['icon' => 'fa-bolt', 'ar' => 'إنستاباي', 'en' => 'InstaPay'],
        'apple' => ['icon' => 'fa-brands fa-apple', 'ar' => 'Apple Pay', 'en' => 'Apple Pay'],
        /* Not checkouts: the wallet is charged in the app and cash is collected by the captain,
           but a payment row can carry either, and a lookup by method must find a label. */
        'wallet' => ['icon' => 'fa-wallet', 'ar' => 'المحفظة', 'en' => 'Wallet'],
        'cash' => ['icon' => 'fa-money-bill-wave', 'ar' => 'كاش', 'en' => 'Cash'],
    ],
];
