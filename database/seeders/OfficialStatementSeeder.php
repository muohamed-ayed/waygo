<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * The 2026-12-10 Dakhla official statement, applied after the stations exist. On a fresh install the
 * migration of the same name runs before any station is seeded and changes nothing, so the seeder
 * repeats it. Safe to run twice: it only sets the statement's own fares.
 */
class OfficialStatementSeeder extends Seeder
{
    /** A price set by hand is never replaced, here or in the upgrade migration. */
    private const HAND_SET = ['manual', 'admin'];

    /** The row the statement writes: same price, same source label, in both install paths. */
    private static function statement(float $fare): array
    {
        return ['official_fare_egp' => $fare, 'seat_price_egp' => $fare,
            'fare_source' => 'published_2026', 'fare_date' => '2026-12-10',
            'fare_source_url' => 'https://www.facebook.com/Elwade092/posts/1644470901056424/',
            'updated_at' => now()];
    }

    /** Seeds the official Dakhla statement fares. */
    public function run(): void
    {
        $centre = DB::table('stations')->where('slug', 'mut-station')->value('id');
        $kharga = DB::table('stations')->where('slug', 'kharga-station')->value('id');
        $awinat = DB::table('stations')->where('name_ar', 'شرق العوينات')->value('id');
        $masara = DB::table('stations')->where('name_ar', 'المعصرة')->where('city', 'Dakhla')->value('id');
        $asment = DB::table('stations')->where('name_ar', 'أسمنت')->where('city', 'Dakhla')->value('id');
        $badkhalo = DB::table('stations')->where('name_ar', 'بدخلو')->value('id');

        // The bulletin's Maasara / Asmant lines: on a fresh install the bulletin migration ran before
        // the stations existed, so create them here, stopped like the migration leaves them.
        foreach ([$masara, $asment] as $village) {
            if (! $village || ! $centre) {
                continue;
            }
            foreach ([[$centre, $village], [$village, $centre]] as [$from, $to]) {
                if (! DB::table('intercity_routes')->where('from_station_id', $from)->where('to_station_id', $to)->exists()) {
                    DB::table('intercity_routes')->insert([
                        'from_station_id' => $from, 'to_station_id' => $to, 'official_fare_egp' => 13, 'seat_price_egp' => 13,
                        'is_active' => false, 'fare_source' => 'published_2026', 'fare_date' => '2026-12-10',
                        'fare_source_url' => 'https://www.facebook.com/Elwade092/posts/1644470901056424/',
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        }

        // 5) Mout / El Owainat = 248 (East El Owainat, which had no price)
        if ($awinat) {
            DB::table('intercity_routes')
                ->where(fn ($q) => $q->where('from_station_id', $awinat)->orWhere('to_station_id', $awinat))
                ->where(fn ($q) => $q->whereNull('fare_source')->orWhereNotIn('fare_source', self::HAND_SET))
                ->update(self::statement(248));
        }

        // 8) Dakhla / Kharga = 125
        if ($kharga && $centre) {
            DB::table('intercity_routes')
                ->where(fn ($q) => $q->where('from_station_id', $kharga)->orWhere('to_station_id', $kharga))
                ->where(fn ($q) => $q->where('from_station_id', $centre)->orWhere('to_station_id', $centre))
                ->where(fn ($q) => $q->whereNull('fare_source')->orWhereNotIn('fare_source', self::HAND_SET))
                /* The 125 is the published statement's number, so it carries the statement's source
                   and date even though the line stays stopped (is_active untouched). */
                ->update(self::statement(125));
        }

        // 16) Mout / El Masara / Asmant = 13
        foreach ([$masara, $asment] as $village) {
            if ($village) {
                DB::table('intercity_routes')
                    ->where(fn ($q) => $q->where('from_station_id', $village)->orWhere('to_station_id', $village))
                    ->where(fn ($q) => $q->whereNull('fare_source')->orWhereNotIn('fare_source', self::HAND_SET))
                    ->update(self::statement(13));
            }
        }

        // 21) Mout / Ezbet El Qasr - Badkhalou = 18
        if ($badkhalo) {
            DB::table('intercity_routes')
                ->where(fn ($q) => $q->where('from_station_id', $badkhalo)->orWhere('to_station_id', $badkhalo))
                ->where(fn ($q) => $q->whereNull('fare_source')->orWhereNotIn('fare_source', self::HAND_SET))
                ->update(self::statement(18));
        }
    }
}
