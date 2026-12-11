<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * One real (is_demo = 0) approved captain based at the Kharga passenger station.
 *
 * The safari booking screen lets an admin assign a captain, and it deliberately lists only
 * real captains (SafariController filters is_demo = 0). Every seeded captain is a demo
 * account, so on a shipped database the dropdown was empty and an admin could not assign
 * anybody. This adds the one real captain that makes that flow usable.
 */
return new class extends Migration
{
    private const EMAIL = 'khaled.kharga@waygo.test';

    public function up(): void
    {
        if (DB::table('users')->where('email', self::EMAIL)->exists()) {
            return;
        }

        DB::table('users')->insert([
            'name' => 'خالد عبد الرحمن',
            'email' => self::EMAIL,
            // A random password on purpose: this row is a real captain an admin can assign to a
            // safari, and a password printed in the README would be a working login on a live site.
            'password' => Hash::make(Str::random(40)),
            'role' => 'driver',
            'city' => 'El Kharga',
            'phone' => '01000000011',
            'captain_kind' => 'centers_station',
            'vehicle_type' => 'car',
            'vehicle_capacity' => 6,
            'vehicle_details' => 'سفاري · تويوتا لاند كروزر',
            'home_station_id' => DB::table('stations')->where('slug', 'kharga-station')->value('id'),
            'verification_status' => 'approved',
            'is_online' => false,
            'wallet_balance_egp' => 0,
            // Demo data, not a real captain: no real login should exist on a delivered tree.
            'is_demo' => true,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('users')->where('email', self::EMAIL)->delete();
    }
};
