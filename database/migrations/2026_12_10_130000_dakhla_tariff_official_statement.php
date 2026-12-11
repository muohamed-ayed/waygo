<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * البيان الرسمي الكامل لمركز الداخلة (الصورة الرسمية، أعلى من بوست الفيسبوك).
 *
 * بيحل محل أرقام البوست في الحالات اللي اختلفت، وبيسيب كل خط مطابق زي ما هو.
 * اللي بيتغيّر هنا (والقيمة اللي قبله في الداتابيز):
 *   - موط / شرق العوينات: فاضي ← 248
 *   - موط / الخارجة: 114 ← 125
 *   - موط / المعصرة: 12 ← 13
 *   - موط / أسمنت: 12 ← 13
 *   - موط / بدخلو: 3.25 ← 18 (البيان: عزب القصر - بدخلو = 18)
 * الباقي (الفرافرة 185، بلاط 25، سوهاج 311، الإسكندرية 620، جورمشين 7 من الموقف
 * الإقليمي 44، وكل قرى موط) مطابق للبيان أصلًا.
 */
return new class extends Migration
{
    private function setFare(array $stationIds, float $fare): int
    {
        return DB::table('intercity_routes')
            ->where(fn ($q) => $q->whereIn('from_station_id', $stationIds)->orWhereIn('to_station_id', $stationIds))
            ->where(fn ($q) => $q->whereIn('from_station_id', $stationIds)->orWhereIn('to_station_id', $stationIds))
            ->update(['official_fare_egp' => $fare, 'seat_price_egp' => $fare, 'updated_at' => now()]);
    }

    public function up(): void
    {
        $centre = DB::table('stations')->where('name_ar', 'like', '%المجمع الإسلامي%مدينة موط%')->value('id');
        $kharga = DB::table('stations')->where('name_ar', 'like', '%حي المروة%')->value('id');
        $awinat = DB::table('stations')->where('name_ar', 'شرق العوينات')->value('id');
        $masara = DB::table('stations')->where('name_ar', 'المعصرة')->where('city', 'Dakhla')->value('id');
        $asment = DB::table('stations')->where('name_ar', 'أسمنت')->where('city', 'Dakhla')->value('id');
        $badkhalo = DB::table('stations')->where('name_ar', 'بدخلو')->value('id');

        // 5) موط / العوينات = 248 (شرق العوينات، كان من غير سعر)
        if ($awinat) {
            DB::table('intercity_routes')
                ->where(fn ($q) => $q->where('from_station_id', $awinat)->orWhere('to_station_id', $awinat))
                ->update(['official_fare_egp' => 248, 'seat_price_egp' => 248, 'updated_at' => now()]);
        }

        // 8) الداخلة / الخارجة = 125
        if ($kharga && $centre) {
            DB::table('intercity_routes')
                ->where(fn ($q) => $q->where('from_station_id', $kharga)->orWhere('to_station_id', $kharga))
                ->where(fn ($q) => $q->where('from_station_id', $centre)->orWhere('to_station_id', $centre))
                ->update(['official_fare_egp' => 125, 'seat_price_egp' => 125, 'updated_at' => now()]);
        }

        // 16) موط / المعصرة / اسمنت = 13
        foreach ([$masara, $asment] as $village) {
            if ($village) {
                DB::table('intercity_routes')
                    ->where(fn ($q) => $q->where('from_station_id', $village)->orWhere('to_station_id', $village))
                    ->update(['official_fare_egp' => 13, 'seat_price_egp' => 13, 'updated_at' => now()]);
            }
        }

        // 21) موط / عزب القصر - بدخلو = 18
        if ($badkhalo) {
            DB::table('intercity_routes')
                ->where(fn ($q) => $q->where('from_station_id', $badkhalo)->orWhere('to_station_id', $badkhalo))
                ->update(['official_fare_egp' => 18, 'seat_price_egp' => 18, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // القيم القديمة مسجلة في تقرير التسليم.
    }
};
