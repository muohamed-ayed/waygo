<?php

namespace App\Services;

use App\Support\Cities;
use Illuminate\Support\Facades\DB;

/**
 * The intercity numbers the owner looks at: what each city sold, how full its buses actually
 * ran, what came in, what went back, and which lines carry the demand.
 *
 * One query, one shape: the dashboard summary and the numbers page both read this, so a figure
 * can never disagree with itself in two places.
 */
class IntercityStats
{
    /** @return array{cities:array,lines:array,today_bookings:int,today_sold:int,today_paid:float,paid:float,refunded:float} */
    public function summary(int $lineLimit = 8): array
    {

        $rows = DB::table('seat_bookings as b')
            ->join('trips as t', 't.id', '=', 'b.trip_id')
            ->join('intercity_routes as r', 'r.id', '=', 't.route_id')
            ->join('stations as fs', 'fs.id', '=', 'r.from_station_id')
            ->leftJoin('stations as ts', 'ts.id', '=', 'r.to_station_id')
            ->where('t.departs_at', '>=', now()->subDays(30))
            ->selectRaw("fs.city as city, r.id as route_id, fs.name_ar as from_ar, ts.name_ar as to_ar, fs.city as from_city, ts.city as to_city,
                count(*) as bookings,
                sum(case when b.status in ('confirmed','boarded') then 1 else 0 end) as sold,
                sum(case when b.status in ('cancelled','expired') then 1 else 0 end) as dropped,
                sum(b.paid_egp) as paid, sum(b.refunded_egp) as refunded, sum(b.seat_price_egp) as seat_value")
            ->groupBy('fs.city', 'r.id', 'fs.name_ar', 'ts.name_ar', 'ts.city')
            ->get();

        /* Fill rate is measured on the trips that already left: a trip still on sale is not a
           seat nobody wanted. */
        $fill = DB::table('trips as t')
            ->join('intercity_routes as r', 'r.id', '=', 't.route_id')
            ->where('t.departs_at', '>=', now()->subDays(30))
            ->where('t.departs_at', '<=', now())
            ->where('t.capacity', '>', 0)
            ->selectRaw('r.id as route_id, avg(cast(t.seats_taken as float) / t.capacity) * 100 as fill')
            ->groupBy('r.id')
            ->pluck('fill', 'route_id');

        $cities = [];
        foreach ($rows as $row) {
            $city = $row->city ?: '—';
            $cities[$city] ??= ['city' => $city, 'bookings' => 0, 'sold' => 0, 'dropped' => 0, 'paid' => 0.0, 'refunded' => 0.0, 'value' => 0.0, 'fill' => []];
            $cities[$city]['bookings'] += (int) $row->bookings;
            $cities[$city]['sold'] += (int) $row->sold;
            $cities[$city]['dropped'] += (int) $row->dropped;
            $cities[$city]['paid'] += (float) $row->paid;
            $cities[$city]['refunded'] += (float) $row->refunded;
            $cities[$city]['value'] += (float) $row->seat_value;
            $cities[$city]['fill'][] = (float) ($fill[$row->route_id] ?? 0);
        }
        foreach ($cities as &$city) {
            $city['occupancy'] = $city['fill'] ? (int) round(array_sum($city['fill']) / count($city['fill'])) : 0;
            $city['cancel_rate'] = $city['bookings'] > 0 ? round($city['dropped'] / $city['bookings'] * 100) : 0;
        }
        unset($city);

        /* A board is called by its city, not by its full street name: «الخارجة ← الداخلة» reads,
           «موقف سيارات الأجرة بجوار المجمع الإسلامي بمدينة موط ← ...» does not. */
        $short = function ($name, $city) {
            if (preg_match('/^\s*(ال)?(موقف|محطة)/u', (string) $name)) {
                return \App\Support\Cities::label($city) ?: $name;
            }

            return $name;
        };

        $lines = $rows->map(fn ($row) => [
            'from_ar' => $short($row->from_ar, $row->from_city),
            'to_ar' => $short($row->to_ar, $row->to_city),
            'city' => $row->city,
            'sold' => (int) $row->sold,
            'bookings' => (int) $row->bookings,
            'paid' => (float) $row->paid,
            'occupancy' => (int) round((float) ($fill[$row->route_id] ?? 0)),
        ])->sortByDesc('sold')->take($lineLimit ?: 1000)->values()->all();

        $today = DB::table('seat_bookings')
            ->join('trips', 'trips.id', '=', 'seat_bookings.trip_id')
            ->where('seat_bookings.created_at', '>=', now(\App\Support\Dates::TZ)->startOfDay()->utc())
            ->selectRaw("count(*) as total,
                sum(case when seat_bookings.status in ('confirmed','boarded') then 1 else 0 end) as sold,
                sum(seat_bookings.paid_egp) as paid")
            ->first();

        return [
            'cities' => array_values($cities),
            'lines' => $lines,
            'today_bookings' => (int) ($today->total ?? 0),
            'today_sold' => (int) ($today->sold ?? 0),
            'today_paid' => (float) ($today->paid ?? 0),
            'paid' => array_sum(array_column($cities, 'paid')),
            'refunded' => array_sum(array_column($cities, 'refunded')),
        ];
    }
}
