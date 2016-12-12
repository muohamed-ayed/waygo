<?php

/**
 * WAYGO — reset the demo database to a clean, populated state.
 *
 *   php waygo-reset-demo.php
 *
 * Order of work:
 *   1. Wipes the activity tables (rides, trips, seats, bookings, payments, chat, support,
 *      queue, desert journeys) — everything a demo night leaves behind.
 *   2. Makes sure the demo accounts exist, then re-seeds the intercity board on top of the
 *      stations and routes it keeps.
 *   3. Deletes every account that is not in the keep list and sets the kept passwords from
 *      WAYGO_DEMO_PASSWORD in .env.
 *   4. Prints what it wiped and what it kept.
 *
 * Keeps: stations, intercity_routes, zones, promo_codes, platform_settings, the demo accounts,
 * and the departures/trips it reseeds. Idempotent: running it twice ends in the same state.
 *
 * Add to .env before running:  WAYGO_DEMO_PASSWORD=YourPasswordHere
 */

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * The accounts that survive.
 *
 * centers@waygo.test is here on purpose: it is the station captain the intercity seeder and the
 * station console are built around (DemoIntercitySeeder looks it up by that email and silently
 * seeds nothing without it). khaled.kharga@waygo.test does not exist anywhere in the code, so it
 * is created here as a copy of the station-captain profile. Delete either line if you want fewer.
 */
const KEEP = [
    'admin@waygo.test'         => ['name' => 'مدير WAYGO',          'role' => 'admin',     'phone' => '01000000001'],
    'rider@waygo.test'         => ['name' => 'راكب تجريبي',          'role' => 'passenger', 'phone' => '01000000002'],
    'city@waygo.test'          => ['name' => 'كابتن المدينة',        'role' => 'driver',    'phone' => '01000000004'],
    'centers@waygo.test'       => ['name' => 'كابتن موقف المراكز',   'role' => 'driver',    'phone' => '01000000005'],
    'villages@waygo.test'      => ['name' => 'كابتن موقف القرى',     'role' => 'driver',    'phone' => '01000000006'],
];

$password = trim((string) env('WAYGO_DEMO_PASSWORD'));
if ($password === '') {
    fwrite(STDERR, "STOP: WAYGO_DEMO_PASSWORD is empty.\n");
    fwrite(STDERR, "Add this line to .env, put your password after it, then run again:\n");
    fwrite(STDERR, "    WAYGO_DEMO_PASSWORD=YourPasswordHere\n");
    fwrite(STDERR, "Nothing was changed.\n");
    exit(1);
}

$has = fn (string $table) => DB::getSchemaBuilder()->hasTable($table);

/* Children first: MySQL enforces the foreign keys, SQLite does not. */
$activity = [
    'support_replies', 'support_tickets', 'ride_messages', 'seat_bookings',
    'payment_transactions', 'intercity_bookings', 'station_turns', 'station_queue_entries',
    'desert_checkpoints', 'intercity_departures', 'desert_journeys', 'trips', 'rides',
    'membership_cards', 'saved_places', 'vehicle_photos', 'assistant_messages',
    'notifications', 'safari_bookings',
];

echo "=== before ===\n";
foreach (array_merge($activity, ['users', 'stations', 'intercity_routes']) as $table) {
    if ($has($table)) {
        echo str_pad($table, 24), DB::table($table)->count(), "\n";
    }
}

echo "\n=== wiping ===\n";
$wiped = 0;
foreach ($activity as $table) {
    if (! $has($table)) {
        continue;
    }
    $deleted = DB::table($table)->delete();
    if ($deleted > 0) {
        echo str_pad($table, 24), 'deleted ', $deleted, "\n";
        $wiped += $deleted;
    }
}
echo '  total rows wiped: ', $wiped, "\n";

echo "\n=== accounts ===\n";
$template = DB::table('users')->where('email', 'centers@waygo.test')->first();
foreach (KEEP as $email => $meta) {
    if (DB::table('users')->where('email', $email)->exists()) {
        continue;
    }
    if ($template) {
        $row = (array) $template;
        unset($row['id']);
        $row['email'] = $email;
        $row['name'] = $meta['name'];
        $row['phone'] = $meta['phone'];
        $row['role'] = $meta['role'];
        $row['password'] = Hash::make($password);
        $row['created_at'] = now();
        $row['updated_at'] = now();
        DB::table('users')->insert($row);
        echo '  created ', $email, " (copy of the station-captain profile)\n";
    } else {
        DB::table('users')->insert([
            'name' => $meta['name'],
            'email' => $email,
            'phone' => $meta['phone'],
            'role' => $meta['role'],
            'password' => Hash::make($password),
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'verification_status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        echo '  created ', $email, "\n";
    }
}

echo "\n=== seeding the intercity board back ===\n";
try {
    Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\DemoIntercitySeeder', '--force' => true]);
    echo '  departures: ', DB::table('intercity_departures')->count(),
         ' · trips: ', DB::table('trips')->count(),
         ' · seat bookings: ', DB::table('seat_bookings')->count(), "\n";
} catch (\Throwable $e) {
    echo '  WARNING: intercity seed failed: ', $e->getMessage(), "\n";
}

echo "\n=== a small in-city sample ===\n";
$rider = DB::table('users')->where('email', 'rider@waygo.test')->first();
$captain = DB::table('users')->where('email', 'city@waygo.test')->first();
if ($rider && $captain && $has('rides')) {
    /* Three in-city rides on the kept accounts, so the rider home, the captain console and the
       admin dashboard have something real to show. Same shape DemoDataSeeder writes, and the
       same identity key (rider + pickup + dropoff), so a second run updates instead of adding. */
    $samples = [
        ['pending',   'جامعة الوادي الجديد', 'موقف الخارجة',      25.4520, 30.5470, 25.4514, 30.5464, 3.4],
        ['accepted',  'حي الزهور',            'ميدان البساتين',    25.4495, 30.5445, 25.4514, 30.5464, 5.1],
        ['completed', 'سوق الخارجة',          'المستشفى العام',    25.4548, 30.5492, 25.4514, 30.5464, 4.8],
    ];
    foreach ($samples as [$status, $pickup, $dropoff, $plat, $plng, $dlat, $dlng, $km]) {
        $fare = round(5 + ($km * 3), 2);
        $fee = $status === 'completed' ? round($fare * 0.15, 2) : 0.0;
        \App\Models\Ride::updateOrCreate(
            ['user_id' => $rider->id, 'pickup_point' => $pickup, 'dropoff_point' => $dropoff],
            [
                'driver_id' => $status === 'pending' ? null : $captain->id,
                'city' => 'El Kharga',
                'distance_km' => $km,
                'route_provider' => 'estimate',
                'fare_egp' => $fare,
                'payment_method' => 'cash',
                'status' => $status,
                'pickup_lat' => $plat, 'pickup_lng' => $plng,
                'dropoff_lat' => $dlat, 'dropoff_lng' => $dlng,
                'accepted_at' => $status === 'pending' ? null : now()->subMinutes(20),
                'arrived_at' => $status === 'completed' ? now()->subMinutes(12) : null,
                'started_at' => $status === 'completed' ? now()->subMinutes(9) : null,
                'completed_at' => $status === 'completed' ? now()->subHours(2) : null,
                'commission_rate' => $status === 'completed' ? 15 : null,
                'platform_fee_egp' => $fee,
                'driver_earnings_egp' => $status === 'completed' ? round($fare - $fee, 2) : 0.0,
                'is_demo' => true,
            ]
        );
        echo '  ', str_pad($status, 10), $pickup, ' → ', $dropoff, "\n";
    }
}

echo "\n=== pruning accounts ===\n";
$removed = DB::table('users')->whereNotIn('email', array_keys(KEEP))->delete();
echo '  removed ', $removed, " account(s)\n";
foreach (array_keys(KEEP) as $email) {
    $row = DB::table('users')->where('email', $email)->first();
    if ($row) {
        DB::table('users')->where('email', $email)->update([
            'password' => Hash::make($password),
            'email_verified_at' => $row->email_verified_at ?? now(),
            'phone_verified_at' => $row->phone_verified_at ?? now(),
            'verification_status' => 'approved',
            'updated_at' => now(),
        ]);
        echo '  password set: ', $email, "\n";
    }
}

/* The demo rider needs enough in his wallet to pay an intercity deposit on camera, so the
   deposit screen shows its pay button instead of the top-up card. 500 covers every demo line. */
DB::table('users')->where('email', 'rider@waygo.test')->update([
    'wallet_balance_egp' => 500,
    'updated_at' => now(),
]);
echo "  wallet topped to 500.00 for rider@waygo.test\n";

echo "\n=== after ===\n";
foreach (['users', 'stations', 'intercity_routes', 'intercity_departures', 'trips', 'rides', 'seat_bookings', 'intercity_bookings'] as $table) {
    if ($has($table)) {
        echo str_pad($table, 24), DB::table($table)->count(), "\n";
    }
}
echo "\nAccounts left:\n";
foreach (DB::table('users')->orderBy('id')->get(['email', 'role']) as $u) {
    echo '  ', str_pad($u->email, 30), $u->role, "\n";
}
echo "\nDone. Log in with any of these emails and the password from WAYGO_DEMO_PASSWORD.\n";
