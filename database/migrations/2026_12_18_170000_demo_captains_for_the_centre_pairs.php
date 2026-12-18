<?php

use App\Models\Station;
use App\Models\User;
use Database\Seeders\DemoAccountsSeeder;
use Database\Seeders\StationNamesSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Hash;

/**
 * A demo centres captain for each of the two pairs he named: Dakhla to Farafra and
 * Kharga to Farafra.
 *
 * The accounts are the same shape as the seeded demo captain (approved, is_demo, the demo
 * password from .env through the seeder), with the pair on the account so the console offers both
 * directions. Nothing about fares is touched here: Dakhla to Farafra already carries the published
 * fare, and Kharga to Farafra has no published fare in the statement, so its line stays off sale
 * and this migration invents no number for it.
 *
 * It also puts the short stand names back. The demo reset re-seeds the stations, and that seed
 * wrote the registry sentence over "Kharga stand" every time it ran, so the captain's console
 * kept showing the registry sentence on his queue card.
 */
return new class extends Migration
{
    /** The two pairs, as [email, name, city, phone, home slug, partner slug, class]. */
    private const CAPTAINS = [
        ['centers-dakhla-farafra@waygo.test', 'كابتن مراكز الداخلة والفرافرة', 'Dakhla', '01000000011', 'mut-station', 'farafra-station', 'regular'],
        ['centers-kharga-farafra@waygo.test', 'كابتن مراكز الخارجة والفرافرة', 'El Kharga', '01000000012', 'kharga-regional-station', 'farafra-station', 'turbo'],
    ];

    /** Applies the migration. */
    public function up(): void
    {
        (new StationNamesSeeder())->run();

        foreach (self::CAPTAINS as [$email, $name, $city, $phone, $homeSlug, $partnerSlug, $class]) {
            $home = Station::where('slug', $homeSlug)->first();
            $partner = Station::where('slug', $partnerSlug)->first();

            // Without both stands there is no pair to give him, and a half line is worse than none.
            if (! $home || ! $partner) {
                continue;
            }

            $existing = User::where('email', $email)->first();

            $user = $existing ?: new User();
            $user->forceFill([
                'name' => $name,
                'email' => $email,
                'password' => $existing ? $existing->password : Hash::make(DemoAccountsSeeder::password()),
                'role' => 'driver',
                'city' => $city,
                'phone' => $phone,
                'captain_kind' => 'centers_station',
                'vehicle_type' => 'microbus',
                'vehicle_class' => $class,
                'vehicle_capacity' => $class === 'turbo' ? 15 : 14,
                'vehicle_details' => 'ميكروباص تويوتا هايس',
                'home_station_id' => $home->id,
                'partner_station_id' => $partner->id,
                'verification_status' => 'approved',
                'email_verified_at' => $existing?->email_verified_at ?? now(),
                'phone_verified_at' => $existing?->phone_verified_at ?? now(),
                'is_demo' => true,
            ])->save();
        }
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // The demo accounts stay: they are fixtures of the demo world, not schema.
    }
};
