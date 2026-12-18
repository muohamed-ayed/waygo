<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The full official statement for the Dakhla centre (the official image, which outranks the
 * Facebook post).
 *
 * It replaces the post's numbers where they disagreed, and leaves every line that matches as it
 * is. What changes here (and the value it replaces in the database):
 *   - Mout / East El Owainat: empty -> 248
 *   - Mout / Kharga: 114 -> 125
 *   - Mout / El Masara: 12 -> 13
 *   - Mout / Asmant: 12 -> 13
 *   - Mout / Badkhalou: 3.25 -> 18 (the statement: Ezbet El Qasr - Badkhalou = 18)
 * The rest (Farafra 185, Balat 25, Sohag 311, Alexandria 620, Gormashin 7 from the regional
 * terminal 44, and every village of Mout) already matches the statement.
 */
return new class extends Migration
{
    /** Writes the same fare onto every line between these stations. */
    private function setFare(array $stationIds, float $fare): int
    {
        return DB::table('intercity_routes')
            ->where(fn ($q) => $q->whereIn('from_station_id', $stationIds)->orWhereIn('to_station_id', $stationIds))
            ->where(fn ($q) => $q->whereIn('from_station_id', $stationIds)->orWhereIn('to_station_id', $stationIds))
            ->update(['official_fare_egp' => $fare, 'seat_price_egp' => $fare, 'updated_at' => now()]);
    }

    /** Applies the migration. */
    public function up(): void
    {
        $centre = DB::table('stations')->where('name_ar', 'like', '%المجمع الإسلامي%مدينة موط%')->value('id');
        $kharga = DB::table('stations')->where('name_ar', 'like', '%حي المروة%')->value('id');
        $awinat = DB::table('stations')->where('name_ar', 'شرق العوينات')->value('id');
        $masara = DB::table('stations')->where('name_ar', 'المعصرة')->where('city', 'Dakhla')->value('id');
        $asment = DB::table('stations')->where('name_ar', 'أسمنت')->where('city', 'Dakhla')->value('id');
        $badkhalo = DB::table('stations')->where('name_ar', 'بدخلو')->value('id');

        // 5) Mout / El Owainat = 248 (East El Owainat, which had no price)
        if ($awinat) {
            DB::table('intercity_routes')
                ->where(fn ($q) => $q->where('from_station_id', $awinat)->orWhere('to_station_id', $awinat))
                ->update(['official_fare_egp' => 248, 'seat_price_egp' => 248, 'updated_at' => now()]);
        }

        // 8) Dakhla / Kharga = 125
        if ($kharga && $centre) {
            DB::table('intercity_routes')
                ->where(fn ($q) => $q->where('from_station_id', $kharga)->orWhere('to_station_id', $kharga))
                ->where(fn ($q) => $q->where('from_station_id', $centre)->orWhere('to_station_id', $centre))
                ->update(['official_fare_egp' => 125, 'seat_price_egp' => 125, 'updated_at' => now()]);
        }

        // 16) Mout / El Masara / Asmant = 13
        foreach ([$masara, $asment] as $village) {
            if ($village) {
                DB::table('intercity_routes')
                    ->where(fn ($q) => $q->where('from_station_id', $village)->orWhere('to_station_id', $village))
                    ->update(['official_fare_egp' => 13, 'seat_price_egp' => 13, 'updated_at' => now()]);
            }
        }

        // 21) Mout / Ezbet El Qasr - Badkhalou = 18
        if ($badkhalo) {
            DB::table('intercity_routes')
                ->where(fn ($q) => $q->where('from_station_id', $badkhalo)->orWhere('to_station_id', $badkhalo))
                ->update(['official_fare_egp' => 18, 'seat_price_egp' => 18, 'updated_at' => now()]);
        }
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // The old values are recorded in the delivery report.
    }
};
