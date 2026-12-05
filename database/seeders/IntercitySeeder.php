<?php

namespace Database\Seeders;

use App\Models\IntercityRoute;
use App\Models\Station;
use Illuminate\Database\Seeder;

/**
 * Stations and priced lines for the intercity microbus service.
 *
 * Fares are the official governorate tariff published on 10 March 2026 (the latest
 * statement; Dakhla <-> Kharga = 114 EGP). Every row is updateOrCreate, so re-running
 * the seeder never duplicates a station and never overwrites an admin's price edit.
 *
 * Coordinates: the five markaz stands are placed on their published town positions.
 * Village stops carry an approximate coordinate (the published sources confirm the
 * villages have official lines, not their exact pins); the admin can correct each one
 * from the station screen.
 */
class IntercitySeeder extends Seeder
{
    public function run(): void
    {
        $stations = [
            ['slug' => 'kharga-station', 'name_ar' => 'موقف الخارجة (حي المروة)', 'name_en' => 'Kharga Station (Hay Al-Marwa)', 'city' => 'El Kharga', 'kind' => 'center', 'lat' => 25.4390, 'lng' => 30.5580, 'sort' => 1, 'notes' => 'الموقف الحالي (حي المروة). في أخبار من 2020 إن موقف سيارات القرى اتنقل للبساتين — غير مؤكد، عدّل الاسم من لوحة الإدارة لو اتأكد.'],
            ['slug' => 'mut-station', 'name_ar' => 'موقف موط (الداخلة)', 'name_en' => 'Mut Station (Dakhla)', 'city' => 'Dakhla', 'kind' => 'center', 'lat' => 25.4897, 'lng' => 28.9795, 'sort' => 2, 'notes' => 'بجوار المجمع الإسلامي / الجامع الكبير.'],
            // Balat is not a dispatching stand: cars do not start there and nobody buys a
            // ticket to it. It is a roadside pickup point on the Kharga-Dakhla line, so it is
            // seeded as a village kind (pickup only). Unconfirmed pending local research.
            ['slug' => 'balat-station', 'name_ar' => 'بلاط (نقطة التقاط)', 'name_en' => 'Balat (pickup point)', 'city' => 'Balat', 'kind' => 'village', 'lat' => 25.5600, 'lng' => 29.2600, 'sort' => 3, 'notes' => 'نقطة التقاط على طريق الخارجة–الداخلة، مش موقف تشغيل. التعريفة الرسمية محفوظة للمرجع فقط. غير مؤكد.'],
            ['slug' => 'paris-station', 'name_ar' => 'موقف باريس', 'name_en' => 'Paris Station', 'city' => 'Paris', 'kind' => 'center', 'lat' => 24.6700, 'lng' => 30.6000, 'sort' => 4, 'notes' => null],
            ['slug' => 'farafra-station', 'name_ar' => 'موقف الفرافرة', 'name_en' => 'Farafra Station', 'city' => 'Farafra', 'kind' => 'center', 'lat' => 27.0600, 'lng' => 27.9700, 'sort' => 5, 'notes' => null],

            ['slug' => 'sheikh-wali', 'name_ar' => 'الشيخ والي', 'name_en' => 'Sheikh Wali', 'city' => 'Dakhla', 'kind' => 'village', 'lat' => 25.5000, 'lng' => 29.0300, 'sort' => 20, 'notes' => 'إحداثيات تقريبية على خط موط - الخارجة.'],
            ['slug' => 'sheikh-muftah', 'name_ar' => 'الشيخ مفتاح', 'name_en' => 'Sheikh Muftah', 'city' => 'Dakhla', 'kind' => 'village', 'lat' => 25.5050, 'lng' => 29.0800, 'sort' => 21, 'notes' => 'إحداثيات تقريبية على خط موط - الخارجة.'],
            ['slug' => 'teneida', 'name_ar' => 'تنيدة', 'name_en' => 'Teneida', 'city' => 'Balat', 'kind' => 'village', 'lat' => 25.5200, 'lng' => 29.1300, 'sort' => 22, 'notes' => 'إحداثيات تقريبية.'],
            ['slug' => 'qasr', 'name_ar' => 'القصر', 'name_en' => 'Qasr', 'city' => 'Dakhla', 'kind' => 'village', 'lat' => 25.7000, 'lng' => 28.8700, 'sort' => 30, 'notes' => 'إحداثيات تقريبية.'],
            ['slug' => 'rashda', 'name_ar' => 'الراشدة', 'name_en' => 'Rashda', 'city' => 'Dakhla', 'kind' => 'village', 'lat' => 25.5500, 'lng' => 28.9000, 'sort' => 31, 'notes' => 'إحداثيات تقريبية.'],
            ['slug' => 'hindaw', 'name_ar' => 'الهنداو', 'name_en' => 'Hindaw', 'city' => 'Dakhla', 'kind' => 'village', 'lat' => 25.5200, 'lng' => 28.9200, 'sort' => 32, 'notes' => 'إحداثيات تقريبية.'],
            ['slug' => 'moshia', 'name_ar' => 'الموشية', 'name_en' => 'Moshia', 'city' => 'Dakhla', 'kind' => 'village', 'lat' => 25.5300, 'lng' => 28.9500, 'sort' => 33, 'notes' => 'إحداثيات تقريبية.'],
            ['slug' => 'qalamoun', 'name_ar' => 'القلمون', 'name_en' => 'Qalamoun', 'city' => 'Dakhla', 'kind' => 'village', 'lat' => 25.5100, 'lng' => 28.9300, 'sort' => 34, 'notes' => 'إحداثيات تقريبية.'],
            ['slug' => 'maasara', 'name_ar' => 'المعصرة / أسمنت', 'name_en' => 'Maasara / Asmant', 'city' => 'Dakhla', 'kind' => 'village', 'lat' => 25.4800, 'lng' => 28.9100, 'sort' => 35, 'notes' => 'إحداثيات تقريبية.'],
            ['slug' => 'owaina', 'name_ar' => 'العوينة', 'name_en' => 'Owaina', 'city' => 'Dakhla', 'kind' => 'village', 'lat' => 25.4500, 'lng' => 28.9000, 'sort' => 36, 'notes' => 'إحداثيات تقريبية.'],
            ['slug' => 'gedida', 'name_ar' => 'الجديدة', 'name_en' => 'Gedida', 'city' => 'Dakhla', 'kind' => 'village', 'lat' => 25.5000, 'lng' => 28.9600, 'sort' => 37, 'notes' => 'إحداثيات تقريبية.'],
        ];

        foreach ($stations as $row) {
            Station::updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'name_ar' => $row['name_ar'],
                    'name_en' => $row['name_en'],
                    'city' => $row['city'],
                    'kind' => $row['kind'],
                    'lat' => $row['lat'],
                    'lng' => $row['lng'],
                    'sort_order' => $row['sort'],
                    'notes' => $row['notes'],
                    'is_active' => true,
                ]
            );
        }

        $by = Station::pluck('id', 'slug');

        $line = [
            ['slug' => 'sheikh-wali', 'minutes' => 20],
            ['slug' => 'sheikh-muftah', 'minutes' => 35],
            ['slug' => 'teneida', 'minutes' => 50],
            ['slug' => 'balat-station', 'minutes' => 90],
        ];

        $waypoints = function (bool $reverse) use ($line) {
            $points = [];
            foreach ($line as $stop) {
                $station = Station::where('slug', $stop['slug'])->first();
                if (! $station) {
                    continue;
                }
                $points[] = [
                    'name' => $station->name_ar,
                    'lat' => (float) $station->lat,
                    'lng' => (float) $station->lng,
                    'minutes' => $stop['minutes'],
                    'station_slug' => $stop['slug'],
                ];
            }
            if ($reverse) {
                $points = array_map(fn ($p) => ['minutes' => 180 - $p['minutes']] + $p, array_reverse($points));
            }

            return $points;
        };

        $lines = [
            ['mut-station', 'kharga-station', 114, 185, 180, $waypoints(false)],
            ['kharga-station', 'mut-station', 114, 185, 180, $waypoints(true)],
            // Reference fares only (official tariff table): not sold, Balat has no departures.
            ['mut-station', 'balat-station', 23, 60, 75, null, false],
            ['balat-station', 'mut-station', 23, 60, 75, null, false],
            ['kharga-station', 'balat-station', 95, 165, 120, null, false],
            ['balat-station', 'kharga-station', 95, 165, 120, null, false],
            ['kharga-station', 'paris-station', 53, 90, 75, null],
            ['paris-station', 'kharga-station', 53, 90, 75, null],
            ['mut-station', 'farafra-station', 168, 250, 200, null],
            ['farafra-station', 'mut-station', 168, 250, 200, null],
            ['mut-station', 'qasr', 18, 25, 30, null],
            ['mut-station', 'rashda', 12, 12, 20, null],
            ['mut-station', 'hindaw', 8, 8, 15, null],
            ['mut-station', 'moshia', 16, 20, 25, null],
            ['mut-station', 'qalamoun', 12, 14, 20, null],
            ['mut-station', 'maasara', 12, 14, 20, null],
            ['mut-station', 'sheikh-muftah', 13, 18, 25, null],
            ['mut-station', 'sheikh-wali', 9, 12, 20, null],
            ['mut-station', 'owaina', 10, 10, 15, null],
            ['mut-station', 'gedida', 13, 16, 22, null],
            ['balat-station', 'teneida', 9, 12, 18, null, false],
            ['teneida', 'balat-station', 9, 12, 18, null, false],
        ];

        foreach ($lines as $line) {
            [$from, $to, $fare, $km, $minutes, $points] = $line;
            $sold = $line[6] ?? true;
            if (! isset($by[$from], $by[$to])) {
                continue;
            }

            $route = IntercityRoute::firstOrNew(['from_station_id' => $by[$from], 'to_station_id' => $by[$to]]);
            $route->fill([
                'official_fare_egp' => $fare,
                'distance_km' => $km,
                'duration_minutes' => $minutes,
                'waypoints' => $points,
                'is_active' => $sold,
            ]);
            if (! $route->exists || $route->seat_price_egp === null) {
                $route->seat_price_egp = $fare;
            }

            // Negotiation band: a rider may offer between 85% and the full seat price.
            // Only a sold line negotiates; a reference-only line keeps no band.
            if ($sold) {
                $route->min_fare_egp = round((float) $route->seat_price_egp * 0.85, 0);
                $route->max_fare_egp = round((float) $route->seat_price_egp, 0);
            }

            $route->save();
        }
    }
}
