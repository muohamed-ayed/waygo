<?php

namespace App\Http\Controllers;

use App\Models\SafariBooking;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Safari and sightseeing bookings for the New Valley.
 * Passenger: books and sees only their own bookings (total price only).
 * Captain: sees only the bookings the admin assigned to them.
 * Admin: sees everything, confirms or declines, assigns a captain.
 */
class SafariController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $tours = config('safari.tours');
        $q = SafariBooking::with(['user:id,name,phone', 'driver:id,name'])->latest('trip_date');

        if ($user->role === 'admin') {
            $bookings = $q->limit(100)->get();
            $captains = User::where('role', 'driver')->where('verification_status', 'approved')->where('is_demo', false)->orderBy('name')->get(['id', 'name']);
        } elseif ($user->role === 'driver') {
            $bookings = $q->where('driver_id', $user->id)->get();
            $captains = collect();
        } else {
            $bookings = $q->where('user_id', $user->id)->get();
            $captains = collect();
        }

        return view('safari.index', compact('tours', 'bookings', 'captains', 'user'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'passenger', 403);

        $slugs = array_keys(config('safari.tours'));
        $request->merge(['phone' => \App\Support\Phone::normalize($request->input('phone'))]);
        $data = $request->validate([
            'tour_slug' => ['required', 'in:'.implode(',', $slugs)],
            'trip_date' => ['required', 'date', 'after_or_equal:tomorrow', 'before:+1 year'],
            'party_size' => ['required', 'integer', 'min:1', 'max:12'],
            'pickup' => ['required', 'string', 'max:160'],
            'phone' => ['required', 'string', 'regex:/^01[0125][0-9]{8}$/'],
            'notes' => ['nullable', 'string', 'max:400'],
        ], [
            'trip_date.after_or_equal' => 'اختار تاريخ من بكره وطالع.',
            'phone.regex' => 'رقم الموبايل لازم يكون 11 رقم ويبدأ بـ 010 أو 011 أو 012 أو 015.',
            'pickup.required' => 'اكتب مكان الاستلام.',
        ]);

        $tour = config('safari.tours.'.$data['tour_slug']);
        $vehicles = (int) ceil($data['party_size'] / $tour['max_party']);
        $data['estimate_egp'] = $vehicles * $tour['per_vehicle_egp'];
        $data['user_id'] = $user->id;
        $data['status'] = 'requested';
        SafariBooking::create($data);

        return redirect()->route('safari.index')->with('success', __('وصل طلب الرحلة. هنراجعه ونأكده معاك، والسعر تقديري لحد ما نأكد.'));
    }

    public function update(Request $request, SafariBooking $booking): RedirectResponse
    {
        $user = $request->user();

        if ($user->role === 'passenger') {
            abort_unless($booking->user_id === $user->id, 403);
            abort_unless(in_array($booking->status, ['requested', 'confirmed'], true), 422);
            $booking->update(['status' => 'cancelled']);

            return back()->with('success', 'تم إلغاء الحجز.');
        }

        abort_unless($user->role === 'admin', 403);
        $data = $request->validate([
            'status' => ['required', 'in:confirmed,declined,completed,cancelled'],
            'driver_id' => ['nullable', 'integer', 'exists:users,id'],
            'admin_note' => ['nullable', 'string', 'max:300'],
            'estimate_egp' => ['nullable', 'integer', 'min:0', 'max:200000'],
        ]);
        if (! empty($data['driver_id'])) {
            abort_unless(User::where('id', $data['driver_id'])->where('role', 'driver')->where('verification_status', 'approved')->exists(), 422);
        }
        $booking->update(array_filter($data, fn ($v) => $v !== null && $v !== ''));

        return back()->with('success', 'تم تحديث الحجز.');
    }
}
