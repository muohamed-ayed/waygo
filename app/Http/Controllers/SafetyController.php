<?php

namespace App\Http\Controllers;

use App\Models\Ride;
use App\Models\User;
use App\Notifications\RideEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Passenger safety: live location sharing, public trip-share link,
 * plus the printable receipt and the demo wallet top-up.
 */
class SafetyController extends Controller
{
    /** Passenger shares their live GPS position (used by the admin map during a trip). */
    public function passengerLocation(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'passenger', 403);

        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $user->update([
            'current_lat' => $data['lat'],
            'current_lng' => $data['lng'],
            'location_updated_at' => now(),
        ]);

        return response()->json(['ok' => true]);
    }



    /** Link a passenger can hand to family: shows the trip live without logging in. */
    public function shareView(string $token): View
    {
        $ride = Ride::where('share_token', $token)->firstOrFail();

        return view('pages.share', ['token' => $ride->share_token]);
    }

    public function shareData(string $token): JsonResponse
    {
        $ride = Ride::with('driver')->where('share_token', $token)->firstOrFail();
        $driver = $ride->driver;
        $active = in_array($ride->status, ['pending', 'accepted'], true);

        return response()->json([
            'status' => $ride->status,
            'stage' => $ride->stage,
            'stage_label' => $ride->stage_label,
            'pickup' => $ride->pickup_lat !== null ? ['lat' => (float) $ride->pickup_lat, 'lng' => (float) $ride->pickup_lng, 'name' => $ride->pickup_point] : null,
            'dropoff' => $ride->dropoff_lat !== null ? ['lat' => (float) $ride->dropoff_lat, 'lng' => (float) $ride->dropoff_lng, 'name' => $ride->dropoff_point] : null,
            'driver' => $driver && $active ? [
                'name' => $driver->name,
                'vehicle' => $driver->vehicle_details,
                'lat' => $driver->current_lat !== null ? (float) $driver->current_lat : null,
                'lng' => $driver->current_lng !== null ? (float) $driver->current_lng : null,
                'heading' => $driver->heading,
            ] : null,
        ]);
    }

    /** Printable receipt for a finished or cancelled ride (participants and admin only). */
    public function receipt(Request $request, Ride $ride): View
    {
        $user = $request->user();
        abort_unless($user->role === 'admin' || $ride->user_id === $user->id || $ride->driver_id === $user->id, 403);
        abort_unless(in_array($ride->status, ['completed', 'cancelled'], true), 404);

        return view('pages.receipt', ['ride' => $ride->load(['user', 'driver']), 'viewer' => $user]);
    }

    /** Demo wallet top-up: no payment gateway is connected, so this only adds test credit. */
    public function topUp(Request $request)
    {
        $user = $request->user();
        abort_unless($user->role === 'passenger', 403);
        $data = $request->validate(['amount' => ['required', 'in:' . implode(',', config('waygo.wallet_topups'))]]);

        $user->forceFill(['wallet_balance_egp' => round((float) $user->wallet_balance_egp + (float) $data['amount'], 2)])->save();

        return back()->with('success', 'تم شحن المحفظة بمبلغ ' . \App\Support\Digits::ar(number_format((float) $data['amount'], 2)) . ' ج.م (رصيد تجريبي).');
    }
}
