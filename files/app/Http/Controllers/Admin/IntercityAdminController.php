<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IntercityRoute;
use App\Models\PlatformSetting;
use App\Models\SeatBooking;
use App\Models\Station;
use App\Models\Trip;
use App\Services\TripService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin control of the intercity service: the seat price, the booking fee, the deposit
 * percentage, capacity, stations and the live departures.
 */
class IntercityAdminController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.intercity', [
            'settings' => PlatformSetting::current(),
            'stations' => Station::orderBy('sort_order')->get(),
            'routes' => IntercityRoute::with(['fromStation', 'toStation'])->orderBy('from_station_id')->get(),
            'trips' => Trip::with(['route.toStation', 'station', 'captain'])->latest()->limit(30)->get(),
            'stats' => [
                'trips_today' => Trip::whereBetween('created_at', \App\Support\Dates::todayRange())->count(),
                'seats_today' => SeatBooking::whereBetween('created_at', \App\Support\Dates::todayRange())->whereIn('status', ['held', 'confirmed', 'boarded'])->count(),
                'bookings_today' => SeatBooking::whereBetween('created_at', \App\Support\Dates::todayRange())->count(),
                'revenue_today' => (float) SeatBooking::whereBetween('created_at', \App\Support\Dates::todayRange())->whereIn('status', ['confirmed', 'boarded'])->sum('paid_egp'),
            ],
        ]);
    }

    public function settings(Request $request)
    {
        $data = $request->validate([
            'intercity_seat_price_egp' => ['required', 'numeric', 'min:0', 'max:2000'],
            'intercity_booking_fee_egp' => ['required', 'numeric', 'min:0', 'max:200'],
            'intercity_deposit_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'intercity_capacity_default' => ['required', 'integer', 'min:1', 'max:60'],
            'intercity_hold_minutes' => ['required', 'integer', 'min:1', 'max:60'],
            'intercity_stop_minutes' => ['required', 'integer', 'min:0', 'max:30'],
            'intercity_route_point_km' => ['required', 'numeric', 'min:0.1', 'max:20'],
            'membership_price_egp' => ['required', 'numeric', 'min:0', 'max:5000'],
            'membership_discount_pct' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);


        PlatformSetting::current()->update($data);

        return back()->with('success', 'تم حفظ إعدادات المواصلات.');
    }

    public function updateRoute(Request $request, IntercityRoute $route)
    {
        $data = $request->validate([
            'seat_price_egp' => ['required', 'numeric', 'min:0', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $route->update([
            'seat_price_egp' => $data['seat_price_egp'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'تم تحديث سعر الخط.');
    }

    public function storeStation(Request $request)
    {
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:120'],
            'name_en' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:32'],
            'kind' => ['required', 'in:center,village'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $slug = \Illuminate\Support\Str::slug($data['name_en']) ?: 'station-' . now()->timestamp;

        Station::updateOrCreate(['slug' => $slug], $data + ['is_active' => true, 'sort_order' => 100]);

        return back()->with('success', 'تم حفظ الموقف.');
    }

    public function cancelTrip(Request $request, Trip $trip, TripService $trips)
    {
        try {
            $result = $trips->cancelTrip($trip, 'admin_cancelled');
        } catch (\App\Exceptions\SeatBookingException $e) {
            return back()->withErrors(['trip' => $e->getMessage()]);
        }

        if ($result['riders'] === 0) {
            return back()->with('success', 'تم إلغاء الرحلة. مفيش ركاب كانوا محجوزين عليها.');
        }

        $riders = (int) $result['riders'] === 1
            ? 'راكب واحد'
            : \App\Support\Arabic::count((int) $result['riders'], 'راكب', 'راكبين', 'ركاب', 'راكب');

        if ((float) $result['refunded'] <= 0.0) {
            return back()->with('success', 'تم إلغاء الرحلة. اتبلغ ' . $riders . '، ومفيش مبالغ مدفوعة تترد.');
        }

        return back()->with('success', 'تم إلغاء الرحلة. اتبلغ ' . $riders
            . ' واترد لهم ' . \App\Support\Digits::ar(number_format((float) $result['refunded'], 2)) . ' ج.م.');
    }

}
