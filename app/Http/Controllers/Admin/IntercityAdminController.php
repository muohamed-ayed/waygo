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
            'offers' => \App\Models\FareOffer::with(['user', 'trip.route.fromStation', 'trip.route.toStation'])
                ->whereIn('status', ['pending', 'countered'])->latest()->limit(30)->get(),
            'stats' => [
                'trips_today' => Trip::whereDate('created_at', today())->count(),
                'seats_today' => (int) Trip::whereDate('created_at', today())->sum('seats_taken'),
                'bookings_today' => SeatBooking::whereDate('created_at', today())->count(),
                'revenue_today' => (float) SeatBooking::whereDate('created_at', today())->whereIn('status', ['confirmed', 'boarded'])->sum('paid_egp'),
            ],
        ]);
    }

    public function settings(Request $request)
    {
        $data = $request->validate([
            'intercity_seat_price_egp' => ['required', 'numeric', 'min:0', 'max:2000'],
            'intercity_booking_fee_egp' => ['required', 'numeric', 'min:0', 'max:200'],
            'intercity_deposit_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'intercity_capacity_default' => ['required', 'integer', 'min:1', 'max:20'],
            'intercity_hold_minutes' => ['required', 'integer', 'min:1', 'max:60'],
            'intercity_stop_minutes' => ['required', 'integer', 'min:0', 'max:30'],
            'intercity_route_point_km' => ['required', 'numeric', 'min:0.1', 'max:20'],
            'membership_price_egp' => ['required', 'numeric', 'min:0', 'max:5000'],
            'membership_discount_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'negotiation_enabled' => ['nullable', 'boolean'],
            'negotiation_auto_accept' => ['nullable', 'boolean'],
        ]);

        $data['negotiation_enabled'] = $request->boolean('negotiation_enabled');
        $data['negotiation_auto_accept'] = $request->boolean('negotiation_auto_accept');

        PlatformSetting::current()->update($data);

        return back()->with('success', 'تم حفظ إعدادات الخطوط.');
    }

    public function updateRoute(Request $request, IntercityRoute $route)
    {
        $data = $request->validate([
            'seat_price_egp' => ['required', 'numeric', 'min:0', 'max:2000'],
            'min_fare_egp' => ['nullable', 'numeric', 'min:0', 'max:2000'],
            'max_fare_egp' => ['nullable', 'numeric', 'min:0', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        // A band needs both ends, and the floor can never sit above the ceiling.
        if ($request->filled('min_fare_egp') && $request->filled('max_fare_egp')
            && (float) $data['max_fare_egp'] < (float) $data['min_fare_egp']) {
            return back()->withErrors(['max_fare_egp' => 'أقصى سعر لازم يكون أكبر من أو يساوي أدنى سعر.']);
        }

        $route->update([
            'seat_price_egp' => $data['seat_price_egp'],
            'min_fare_egp' => $request->filled('min_fare_egp') ? $data['min_fare_egp'] : null,
            'max_fare_egp' => $request->filled('max_fare_egp') ? $data['max_fare_egp'] : null,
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
            $trips->cancelTrip($trip, 'admin_cancelled');
        } catch (\App\Exceptions\SeatBookingException $e) {
            return back()->withErrors(['trip' => $e->getMessage()]);
        }

        return back()->with('success', 'تم إلغاء الرحلة ورد العربون.');
    }

    /** Admin answers a rider offer: accept it, counter once, or decline it. */
    public function respondOffer(Request $request, \App\Models\FareOffer $offer, \App\Services\FareNegotiationService $fares)
    {
        $data = $request->validate([
            'action' => ['required', 'in:accept,counter,decline'],
            'counter_egp' => ['nullable', 'numeric', 'min:1', 'max:2000'],
        ]);

        try {
            match ($data['action']) {
                'accept' => $fares->accept($offer),
                'counter' => $fares->counter($offer, (float) $data['counter_egp']),
                'decline' => $fares->decline($offer, 'مرفوض من الإدارة'),
            };
        } catch (\App\Exceptions\FareOfferException $e) {
            return back()->withErrors(['offer' => $e->getMessage()]);
        }

        return back()->with('success', 'تم تحديث عرض السعر.');
    }
}
