<?php

return [
    'driver' => env('PAYMENTS_DRIVER', 'simulated'),
    'show_demo_marker' => (bool) env('PAYMENTS_DEMO_MARKER', true),
    'demo_otp' => env('PAYMENTS_DEMO_OTP', '123456'),
    'declined_card' => '4000000000000002',
    'currency' => 'EGP',
    'methods' => [
        'card' => ['icon' => 'fa-credit-card', 'ar' => 'بطاقة', 'en' => 'Card'],
        'vodafone' => ['icon' => 'fa-mobile-screen', 'ar' => 'فودافون كاش', 'en' => 'Vodafone Cash'],
        'instapay' => ['icon' => 'fa-bolt', 'ar' => 'إنستاباي', 'en' => 'InstaPay'],
        'apple' => ['icon' => 'fa-brands fa-apple', 'ar' => 'Apple Pay', 'en' => 'Apple Pay'],
    ],
];
