<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * The rider's intercity flow, after he walked it himself.
 *
 *  - The stands are confirmed ("we are working on it for sure now"), so the unconfirmed flag and
 *    the banner that read from it are gone.
 *  - Kharga to Farafra is a centre line he expects to see, and the published table of 10 December
 *    does not price it. His rule is that a line with no published fare stays at zero and he sets
 *    the number himself, so the line exists and carries no price: no sum of the two legs, no
 *    estimate, and the board says "not published" until he prices it.
 *  - His leftover test rows from 17 December (a ride marked as boarded and a booking marked as
 *    cancelled) leave the demo data: they were his own walk-through, not part of the world the
 *    app shows.
 *  - A rider may hold more than one seat on the same car (he books the second one for a friend),
 *    so the one-live-booking-per-rider index goes. The seat number stays unique per car, and the
 *    idempotency key still stops a double submit.
 *  - The demo station captains carry a plate and a photo, so the car card on the seat screen is
 *    never blank.
 */
return new class extends Migration
{
    /** The demo station captains, their plates and the photo shipped with the app. */
    private const DEMO_CAPTAINS = [
        'centers@waygo.test' => ['plate' => 'و د خ ٤٢٨٧', 'photo' => 'centers'],
        'centers-dakhla-farafra@waygo.test' => ['plate' => 'و د خ ٥١٣٢', 'photo' => 'centers-dakhla-farafra'],
        'centers-kharga-farafra@waygo.test' => ['plate' => 'و د ج ٩٦٤١', 'photo' => 'centers-kharga-farafra'],
        'villages@waygo.test' => ['plate' => 'و د ج ٣٧٥٨', 'photo' => 'villages'],
        'city@waygo.test' => ['plate' => 'و د ج ١٥٢٤', 'photo' => null],
        'economy@waygo.test' => ['plate' => 'و د ج ٢٧٣٩', 'photo' => null],
        'comfort@waygo.test' => ['plate' => 'و د ج ٤٨١٦', 'photo' => null],
        'xl@waygo.test' => ['plate' => 'و د ج ٦٠٣٥', 'photo' => null],
        'scooter@waygo.test' => ['plate' => 'و د ج ٧١٩٢', 'photo' => null],
    ];

    /** Applies the migration. */
    public function up(): void
    {
        $this->confirmTheStands();
        $this->dropTheOneSeatRule();
        $this->addTheKhargaFarafraLine();
        $this->clearHisDecemberSeventeenth();
        $this->fillTheDemoCaptains();
    }

    /** Every stand in the app is a stand we run from: the unconfirmed state has no meaning left. */
    private function confirmTheStands(): void
    {
        if (! Schema::hasColumn('stations', 'is_unconfirmed')) {
            return;
        }

        DB::table('stations')->update(['is_unconfirmed' => false]);

        Schema::table('stations', function (Blueprint $table) {
            $table->dropColumn('is_unconfirmed');
        });
    }

    /**
     * One rider, one seat per car was a rule against double booking by mistake. He books a second
     * seat for a friend, so the rule goes: the seat number is still unique per car, and the form's
     * idempotency key still refuses the same submit twice.
     */
    private function dropTheOneSeatRule(): void
    {
        try {
            Schema::table('seat_bookings', function (Blueprint $table) {
                $table->dropUnique(['trip_id', 'user_id', 'active_flag']);
            });
        } catch (\Throwable $e) {
            // An install that never had the index has nothing to drop.
        }
    }

    /**
     * The direct Kharga to Farafra pair, on the board and unpriced.
     *
     * The published table of 10 December prices Kharga-Dakhla and Dakhla-Farafra, not this pair, and
     * adding the two legs would be a fare he never set. A line with no published fare carries no
     * number here: it stays on the board, says "not published", and sells nothing until he prices it
     * himself.
     */
    private function addTheKhargaFarafraLine(): void
    {
        $kharga = DB::table('stations')->where('slug', 'kharga-regional-station')->first();
        $farafra = DB::table('stations')->where('slug', 'farafra-station')->first();

        if (! $kharga || ! $farafra) {
            return;
        }

        foreach ([[$kharga->id, $farafra->id], [$farafra->id, $kharga->id]] as [$from, $to]) {
            $exists = DB::table('intercity_routes')
                ->where('from_station_id', $from)->where('to_station_id', $to)->exists();

            if ($exists) {
                continue;
            }

            DB::table('intercity_routes')->insert([
                'from_station_id' => $from,
                'to_station_id' => $to,
                'official_fare_egp' => null,
                'seat_price_egp' => null,
                'fare_source' => 'not_published',
                'fare_note' => 'التعريفة مش منشورة لسه',
                'is_estimate' => false,
                'is_active' => true,
                'updated_at' => now(),
                'created_at' => now(),
            ]);
        }
    }

    /**
     * His own walk-through on 17 December: a ride marked as boarded and a booking marked as
     * cancelled, sitting in the demo world. Only demo rows are touched, so nothing a real rider holds
     * can disappear.
     */
    private function clearHisDecemberSeventeenth(): void
    {
        $from = '2026-12-17 00:00:00';
        $to = '2026-12-17 23:59:59';

        $demoUsers = DB::table('users')->where('is_demo', true)->pluck('id')->all();
        $demoTrips = DB::table('trips')->where('is_demo', true)->pluck('id')->all();

        DB::table('seat_bookings')
            ->whereIn('status', ['boarded', 'cancelled'])
            ->whereBetween('created_at', [$from, $to])
            ->where(function ($q) use ($demoUsers, $demoTrips) {
                $q->whereIn('trip_id', $demoTrips ?: [0]);
                if ($demoUsers) {
                    $q->orWhereIn('user_id', $demoUsers);
                }
            })
            ->delete();

        // The trips seeded that day are scenery for a day that is over: their seats went with the
        // bookings above, so the cars themselves leave too.
        $oldTrips = DB::table('trips')->where('is_demo', true)->whereBetween('created_at', [$from, $to])->pluck('id')->all();
        if ($oldTrips) {
            DB::table('seat_bookings')->whereIn('trip_id', $oldTrips)->delete();
            DB::table('trips')->whereIn('id', $oldTrips)->delete();
        }

        // One counter, recomputed from the rows that are actually left.
        DB::table('trips')->update(['seats_taken' => 0]);
        $counts = DB::table('seat_bookings')
            ->selectRaw('trip_id, count(*) as c')
            ->whereNotIn('status', ['cancelled', 'expired'])
            ->whereNotNull('active_flag')
            ->groupBy('trip_id')
            ->pluck('c', 'trip_id');
        foreach ($counts as $tripId => $count) {
            DB::table('trips')->where('id', $tripId)->update(['seats_taken' => (int) $count]);
        }
    }

    /** Plate and photo for every demo captain: the car card reads them, so neither may be blank. */
    private function fillTheDemoCaptains(): void
    {
        foreach (self::DEMO_CAPTAINS as $email => $data) {
            $user = DB::table('users')->where('email', $email)->first();
            if (! $user) {
                continue;
            }

            $update = ['vehicle_plate' => $data['plate'], 'updated_at' => now()];

            if ($data['photo']) {
                $path = 'avatars/demo-' . $data['photo'] . '.jpg';
                $source = public_path('images/captains/' . $data['photo'] . '.jpg');
                if (is_file($source) && ! Storage::disk('local')->exists($path)) {
                    Storage::disk('local')->put($path, file_get_contents($source));
                }
                if (Storage::disk('local')->exists($path)) {
                    $update['avatar_path'] = $path;
                }
            }

            DB::table('users')->where('id', $user->id)->update($update);
        }
    }

    /** Reverses the migration. */
    public function down(): void
    {
        if (! Schema::hasColumn('stations', 'is_unconfirmed')) {
            Schema::table('stations', function (Blueprint $table) {
                $table->boolean('is_unconfirmed')->default(false)->after('is_active');
            });
        }

        try {
            Schema::table('seat_bookings', function (Blueprint $table) {
                $table->unique(['trip_id', 'user_id', 'active_flag']);
            });
        } catch (\Throwable $e) {
            // An install whose rows now hold two seats for one rider cannot take the index back.
        }

        DB::table('users')->whereIn('email', array_keys(self::DEMO_CAPTAINS))->update(['vehicle_plate' => null]);
    }
};
