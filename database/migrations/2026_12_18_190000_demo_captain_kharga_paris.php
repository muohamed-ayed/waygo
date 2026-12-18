<?php

use App\Models\IntercityRoute;
use App\Models\Station;
use App\Models\User;
use Database\Seeders\DemoAccountsSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Hash;

/**
 * The third centres captain: Kharga to Paris.
 *
 * The two pairs he already had are Dakhla to Farafra and Kharga to Farafra. Paris became a centre
 * again on 18 December, so its pair with Kharga needs a captain of its own before he can test the
 * line. The account is the same shape as the other two demo captains (approved, is_demo, the demo
 * password from .env through the seeder), with the pair on the account so the console offers both
 * directions.
 *
 * No fare is written here. Kharga to Paris already carries the published governorate tariff
 * (58 EGP, fares-2026-12-10.csv), and Kharga to Farafra stays off sale because the statement does
 * not price it. Either way this migration invents no number and changes no price.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        $kharga = Station::where('slug', 'kharga-regional-station')->first();
        $paris = Station::where('slug', 'paris-station')->first();

        // Without both stands there is no pair to give him, and a half line is worse than none.
        if (! $kharga || ! $paris) {
            return;
        }

        $email = 'centers-kharga-paris@waygo.test';
        $existing = User::where('email', $email)->first();

        $user = $existing ?: new User();
        $user->forceFill([
            'name' => 'كابتن مراكز الخارجة وباريس',
            'email' => $email,
            'password' => $existing ? $existing->password : Hash::make(DemoAccountsSeeder::password()),
            'role' => 'driver',
            'city' => 'El Kharga',
            'phone' => '01000000013',
            'captain_kind' => 'centers_station',
            'vehicle_type' => 'microbus',
            'vehicle_class' => 'turbo',
            'vehicle_capacity' => 15,
            'vehicle_details' => 'ميكروباص تويوتا هايس',
            'home_station_id' => $kharga->id,
            'partner_station_id' => $paris->id,
            'verification_status' => 'approved',
            'email_verified_at' => $existing?->email_verified_at ?? now(),
            'phone_verified_at' => $existing?->phone_verified_at ?? now(),
            'is_demo' => true,
        ])->save();

        /* The pair's two rows must exist for the console to offer either direction. Both are
           already there from the centre-pairs migration; this only fills a missing one, unpriced
           and off sale, and never touches a row that already carries the tariff's number. */
        foreach ([[$kharga->id, $paris->id], [$paris->id, $kharga->id]] as [$from, $to]) {
            $route = IntercityRoute::firstOrNew(['from_station_id' => $from, 'to_station_id' => $to]);
            if ($route->exists) {
                continue;
            }
            $route->fill([
                'is_active' => false,
                'is_estimate' => false,
                'fare_source' => 'not_published',
                'fare_note' => 'التعريفة مش منشورة لسه',
            ])->save();
        }
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // The demo account stays: it is a fixture of the demo world, not schema.
    }
};
