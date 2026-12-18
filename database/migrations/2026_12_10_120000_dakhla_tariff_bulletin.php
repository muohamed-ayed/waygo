<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The Dakhla centre fare bulletin (published 9 December 2026).
 *
 * The rule agreed with the project owner: when a value in the new bulletin contradicts a value
 * we already hold, the higher one wins. Most values in the new bulletin are lower than ours, so
 * they stay as they are. What actually changes here:
 *   - Badkhalou: 3.25 -> 16 (the bulletin says "Ezbet El Qasr / Badkhalou = 16", and Ezbet El
 *     Qasr is already 18 here)
 *   - Dakhla - Kharga: 114 (it had no price, and the bulletin gives it its first value)
 *   - El Masara / Asmant: a new line at 12 (both stations exist, but there was no line for them)
 * Lines the bulletin carries that we do not have at all, or have at a higher price, are recorded
 * in the delivery report.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        $centre = DB::table('stations')->where('name_ar', 'like', '%المجمع الإسلامي%مدينة موط%')->value('id');
        $kharga = DB::table('stations')->where('name_ar', 'like', '%حي المروة%')->value('id');
        $badkhalo = DB::table('stations')->where('name_ar', 'بدخلو')->where('city', 'Dakhla')->value('id');
        $masara = DB::table('stations')->where('name_ar', 'المعصرة')->where('city', 'Dakhla')->value('id');
        $asment = DB::table('stations')->where('name_ar', 'أسمنت')->where('city', 'Dakhla')->value('id');

        if (! $centre) {
            return;
        }

        // Badkhalou: 3.25 -> 16 in both directions
        if ($badkhalo) {
            DB::table('intercity_routes')
                ->where(fn ($q) => $q->where('from_station_id', $badkhalo)->orWhere('to_station_id', $badkhalo))
                ->update(['official_fare_egp' => 16, 'seat_price_egp' => 16, 'updated_at' => now()]);
        }

        // Dakhla - Kharga = 114 (it had no price)
        if ($kharga) {
            DB::table('intercity_routes')
                ->where(fn ($q) => $q->where('from_station_id', $kharga)->orWhere('to_station_id', $kharga))
                ->where(fn ($q) => $q->where('from_station_id', $centre)->orWhere('to_station_id', $centre))
                ->whereNull('seat_price_egp')
                ->update(['official_fare_egp' => 114, 'seat_price_egp' => 114, 'updated_at' => now()]);
        }

        // El Masara / Asmant = 12: a new line in both directions for each village
        foreach ([$masara, $asment] as $village) {
            if (! $village) {
                continue;
            }
            foreach ([[$centre, $village], [$village, $centre]] as [$from, $to]) {
                $exists = DB::table('intercity_routes')
                    ->where('from_station_id', $from)->where('to_station_id', $to)->exists();
                if ($exists) {
                    DB::table('intercity_routes')
                        ->where('from_station_id', $from)->where('to_station_id', $to)
                        ->update(['official_fare_egp' => 12, 'seat_price_egp' => 12, 'updated_at' => now()]);
                    continue;
                }
                DB::table('intercity_routes')->insert([
                    'from_station_id' => $from,
                    'to_station_id' => $to,
                    'official_fare_egp' => 12,
                    'seat_price_egp' => 12,
                    'is_active' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // No rollback: the old values are recorded in the delivery report.
    }
};
