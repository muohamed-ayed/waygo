<?php

namespace Database\Seeders;

use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * One finished ride in the demo rider's wallet.
 *
 * A fresh seed leaves the wallet page empty for the demo rider: no balance, no ride log, no
 * receipt. This gives it one honest ride that was paid from the balance, so the page shows a
 * balance, a completed trip, its fare and a receipt that opens.
 */
class DemoWalletHistorySeeder extends Seeder
{
    /** Gives the demo rider a wallet history. */
    public function run(): void
    {
        $rider = User::where('email', 'rider@waygo.test')->first();
        $captain = User::where('email', 'city@waygo.test')->first();

        if (! $rider || ! $captain) {
            return;
        }

        if (DB::table('rides')->where('user_id', $rider->id)->where('status', 'completed')->exists()) {
            return;
        }

        /* The ride is paid from the balance, so the top-up behind it is the demo starting
           balance plus the fare: what is left after the ride is the number the demo starts at. */
        $fare = 65.0;
        $topUp = round(\App\Services\DemoWallet::balance() + $fare, 2);
        $rate = (float) PlatformSetting::current()->commission_rate;
        $fee = round($fare * $rate / 100, 2);
        $evening = today(\App\Support\Dates::TZ)->subDay()->setTime(18, 40);

        DB::table('rides')->insert([
            'user_id' => $rider->id,
            'driver_id' => $captain->id,
            'city' => 'الخارجة',
            'pickup_point' => 'مجمع التمور',
            'dropoff_point' => 'مستشفى الخارجة العام',
            'distance_km' => 4.2,
            'fare_egp' => $fare,
            'status' => 'completed',
            'payment_method' => 'wallet',
            'wallet_paid' => true,
            'ride_type' => 'economy',
            'commission_rate' => $rate,
            'platform_fee_egp' => $fee,
            'driver_earnings_egp' => round($fare - $fee, 2),
            'is_demo' => true,
            'accepted_at' => $evening->copy()->subMinutes(8)->utc(),
            'started_at' => $evening->copy()->subMinutes(4)->utc(),
            'completed_at' => $evening->copy()->utc(),
            'created_at' => $evening->copy()->subMinutes(10)->utc(),
            'updated_at' => $evening->copy()->utc(),
        ]);

        /* The balance is what is left of the top-up after the fare, not a number of its own. */
        $rider->forceFill(['wallet_balance_egp' => round($topUp - $fare, 2)])->save();
    }
}
