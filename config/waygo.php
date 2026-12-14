<?php

return [
    /*
    | Default state of the admin "demo mode" switch before anyone presses it.
    | true  = demo accounts/rides are counted like real ones in the admin dashboard.
    | false = real data only.
    | The button on the admin dashboard overrides this at runtime.
    */
    'demo_default' => (bool) env('WAYGO_DEMO_DEFAULT', false),

    /*
    | Ride types. The fare of a type is the normal fare multiplied by "multiplier".
    */
    'ride_types' => [
        'economy' => ['label' => 'اقتصادي', 'hint' => 'سيارة بسعر موفر', 'multiplier' => 1.0, 'seats' => 4, 'icon' => 'fa-car-side', 'vehicle' => 'car'],
        'comfort' => ['label' => 'مريح', 'hint' => 'سيارة أحدث وتكييف', 'multiplier' => 1.25, 'seats' => 4, 'icon' => 'fa-car-side', 'vehicle' => 'car'],
        'xl' => ['label' => 'إكس إل', 'hint' => 'حتى 6 ركاب', 'multiplier' => 1.5, 'seats' => 6, 'icon' => 'fa-car', 'vehicle' => 'car'],
        'motorcycle' => ['label' => 'سكوتر', 'hint' => 'سكوتر، الأسرع', 'multiplier' => 0.8, 'seats' => 1, 'icon' => 'fa-motorcycle', 'vehicle' => 'motorcycle'],
    ],

    /* Run the first-run setup automatically on the first web request (migrate, seed, storage link).
       Off by default: the first public visitor must never be the one who migrates and seeds a
       live site. A fresh install turns it on for one run: WAYGO_AUTO_SETUP=true. */
    'auto_setup' => (bool) env('WAYGO_AUTO_SETUP', false),

    /* Create the ready-made demo accounts (admin, rider, city captain, centers captain,
       villages captain) on setup. Turn off before a real launch. */
    'seed_demo_accounts' => (bool) env('WAYGO_SEED_DEMO_ACCOUNTS', true),

    /* The demo accounts' password. It is not written in any file that ships: set it in .env,
       and the seeders and the upgrade migration both read it from here. Empty means a random
       password, so a tree without a .env value has no working demo login. */
    'demo_password' => env('WAYGO_DEMO_PASSWORD'),

    /* The admin's own password, used when an existing admin account still carries the published
       demo password. Empty falls back to the demo password, then to a random one. */
    'admin_password' => env('WAYGO_ADMIN_PASSWORD'),

    /* The install's own admin. When it is set, the demo seeder creates no admin at all. */
    'admin_email' => env('WAYGO_ADMIN_EMAIL'),
    'admin_name' => env('WAYGO_ADMIN_NAME', 'مدير WAYGO'),

    /* Demo phone OTP: show the verification code on screen (no SMS gateway). Set false once a real SMS provider sends it. */
    'demo_otp' => (bool) env('WAYGO_DEMO_OTP', true),

    /* Wallet top-up amounts offered in the demo (no real payment gateway is connected). */
    'wallet_topups' => [100, 200, 500],

    /* The demo wallet top-up route adds credit with no payment behind it. A production install
       has to turn it on by name; a local or testing install is the prototype and is open without
       it. Never turn it on for a build people use. */
    'demo_wallet_topup' => env('WAYGO_DEMO_WALLET_TOPUP', false),

    /* The money every demo account starts with. A walkthrough pays a real intercity deposit out
       of the wallet, so a demo that starts at zero never shows the money moving. The seeder and
       waygo:demo-reset both put every @waygo.test wallet back to this number. */
    'demo_wallet_egp' => (float) env('WAYGO_DEMO_WALLET_EGP', 500),

    /*
    | AI chat providers (all optional free tiers; the assistant always works without any key
    | because the local New Valley engine answers first). Order: Gemini -> Groq -> OpenRouter
    | -> custom OpenAI-compatible -> anonymous (off by default) -> local grounded engine.
    | Get a free key in 2 minutes: https://aistudio.google.com/apikey (Gemini) or
    | https://console.groq.com/keys (Groq). Put it in .env and clear the config cache.
    */
    'assistant' => [
        'gemini_key' => env('GEMINI_API_KEY'),
        'gemini_model' => env('GEMINI_MODEL', 'gemini-flash-lite-latest,gemini-flash-latest,gemini-3.6-flash,gemini-3.5-flash,gemini-2.5-flash'),
        'groq_key' => env('GROQ_API_KEY'),
        'groq_model' => env('GROQ_MODEL', 'llama-3.3-70b-versatile,llama-3.1-8b-instant'),
        'openrouter_key' => env('OPENROUTER_API_KEY'),
        'openrouter_model' => env('OPENROUTER_MODEL', 'meta-llama/llama-3.3-70b-instruct:free'),
        /* Any OpenAI-compatible endpoint (self-hosted model, company gateway). */
        'openai_base' => env('WAYGO_ASSISTANT_BASE_URL'),
        'openai_key' => env('WAYGO_ASSISTANT_API_KEY'),
        'openai_model' => env('WAYGO_ASSISTANT_MODEL', 'gpt-4o-mini'),
        /* Anonymous keyless provider: off by default, it is rate limited and meant only as a demo crutch. */
        'free_provider' => (bool) env('WAYGO_ASSISTANT_ANON', false),
        'timeout' => (int) env('WAYGO_ASSISTANT_TIMEOUT', 8),
        /* The app's own budget in front of free tiers. */
        'per_user_per_hour' => (int) env('WAYGO_ASSISTANT_PER_USER_HOUR', 40),
        'global_per_day' => (int) env('WAYGO_ASSISTANT_GLOBAL_DAY', 1200),
        /* Google Places for nearby questions. On by default when a key exists (falls back to OpenStreetMap on any failure); needs GOOGLE_MAPS_API_KEY with Places API (New). */
        'google_places' => (bool) env('WAYGO_ASSISTANT_GOOGLE_PLACES', true),
    ],

    /*
     * Ride packages shown beside the membership card. Every number lives here: change a price, a bundle
     * size or the validity in one place and the membership page follows. Empty it and the block
     * disappears again.
     *
     * The saving printed next to each package is rides x package_fare - price, measured against the
     * published economical in-city fare, so it can never drift from the fare table.
     */
    'package_fare' => 37.46,

    'packages' => [
        'rides5' => ['name' => 'باقة 5 رحلات', 'rides' => 5, 'price' => 169.00, 'valid_days' => 30, 'hint' => 'داخل المدينة · اقتصادي'],
        'rides10' => ['name' => 'باقة 10 رحلات', 'rides' => 10, 'price' => 329.00, 'valid_days' => 30, 'hint' => 'داخل المدينة · اقتصادي'],
        'rides20' => ['name' => 'باقة 20 رحلة', 'rides' => 20, 'price' => 629.00, 'valid_days' => 30, 'hint' => 'داخل المدينة · اقتصادي'],
    ],
];
