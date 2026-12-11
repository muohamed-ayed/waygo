<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * بيان تعريفة مركز الداخلة (نُشر 9 ديسمبر 2026).
 *
 * القاعدة المتفق عليها مع صاحب المشروع: لو قيمة في البيان الجديد تعارضت قيمة موجودة
 * عندنا، ناخد الأعلى. أغلب قيم البيان الجديد أقل من اللي عندنا، فباقية زي ما هي.
 * اللي بيتغيّر فعلاً هنا:
 *   - بدخلو: 3.25 ← 16 (البيان بيقول «عزب القصر / بدخلو = 16»، وعزب القصر عندنا 18 أصلاً)
 *   - الداخلة – الخارجة: 114 (كانت فاضية، البيان أول قيمة ليها)
 *   - المعصرة / أسمنت: خط جديد بـ 12 (المحطتين موجودتين، مفيش خط ليهم)
 * الخطوط اللي في البيان ومش عندنا أصلاً أو عندنا بزيادة: مسجلة في تقرير التسليم.
 */
return new class extends Migration
{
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

        // بدخلو: 3.25 ← 16 في الاتجاهين
        if ($badkhalo) {
            DB::table('intercity_routes')
                ->where(fn ($q) => $q->where('from_station_id', $badkhalo)->orWhere('to_station_id', $badkhalo))
                ->update(['official_fare_egp' => 16, 'seat_price_egp' => 16, 'updated_at' => now()]);
        }

        // الداخلة – الخارجة = 114 (كانت من غير سعر)
        if ($kharga) {
            DB::table('intercity_routes')
                ->where(fn ($q) => $q->where('from_station_id', $kharga)->orWhere('to_station_id', $kharga))
                ->where(fn ($q) => $q->where('from_station_id', $centre)->orWhere('to_station_id', $centre))
                ->whereNull('seat_price_egp')
                ->update(['official_fare_egp' => 114, 'seat_price_egp' => 114, 'updated_at' => now()]);
        }

        // المعصرة / أسمنت = 12: خط جديد في الاتجاهين لكل قرية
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

    public function down(): void
    {
        // لا رجوع: القيم القديمة مسجلة في تقرير التسليم.
    }
};
