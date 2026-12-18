<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * The four live stands carry the names riders say. The two closed stands (Al-Marwa and the new
 * Dakhla one) stay in the table for history but are switched off, so no board or list shows them.
 * Found by slug, so it is safe to run on a fresh install and again on an upgrade.
 */
class StationNamesSeeder extends Seeder
{
    public const NAMES = [
        'kharga-regional-station' => ['موقف الخارجة', 'Kharga terminal'],
        'mut-station' => ['موقف الداخلة', 'Dakhla terminal'],
        'farafra-station' => ['موقف الفرافرة', 'Farafra terminal'],
        'paris-station' => ['موقف باريس', 'Baris terminal'],
    ];

    /** Seeds the station names in both languages. */
    public function run(): void
    {
        foreach (self::NAMES as $slug => [$ar, $en]) {
            DB::table('stations')->where('slug', $slug)->update(['name_ar' => $ar, 'name_en' => $en, 'updated_at' => now()]);
        }
        $closed = DB::table('stations')->whereIn('slug', ['kharga-station', 'dakhla-new-station'])->pluck('id');
        if ($closed->isNotEmpty()) {
            DB::table('stations')->whereIn('id', $closed)->update(['is_active' => false, 'updated_at' => now()]);
            DB::table('intercity_routes')->where(fn ($q) => $q->whereIn('from_station_id', $closed)->orWhereIn('to_station_id', $closed))->update(['is_active' => false]);
        }
    }
}
