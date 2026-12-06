<?php

namespace App\Http\Controllers;

use App\Exceptions\SeatBookingException;
use App\Models\IntercityRoute;
use App\Models\SeatBooking;
use App\Models\Station;
use App\Models\StationQueueEntry;
use App\Models\Trip;
use App\Services\EtaService;
use App\Services\SeatBookingService;
use App\Services\TripService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Captain console for the station microbus: queue place, opening a trip, boarding
 * riders by code, departing, arriving and the adaptive location pings.
 */
class CaptainTripController extends Controller
{
    public function __construct(
        private TripService $trips,
        private SeatBookingService $bookings,
        private EtaService $eta,
    ) {
    }

    public function index(Request $request): View
    {
        $captain = $request->user();

        $stations = Station::active()->where('kind', 'center')->orderBy('sort_order')->get();

        // A station captain works one station: his own.
        if ($captain->isStationCaptain() && $captain->home_station_id) {
            $stations = Station::active()->whereKey($captain->home_station_id)->get();
        }

        $queue = StationQueueEntry::with('station')
            ->where('captain_id', $captain->id)
            ->whereIn('status', ['waiting', 'current'])
            ->get();

        /* Where he stands at each station: how many captains joined earlier and are still
           waiting, and who holds the turn right now. The page shows it, and the server
           refuses the claim either way. */
        foreach ($queue as $entry) {
            $entry->ahead = $entry->status === 'current' ? 0 : StationQueueEntry::where('station_id', $entry->station_id)
                ->where('status', 'waiting')
                ->where('joined_at', '<', $entry->joined_at)
                ->count();
            $entry->holder = StationQueueEntry::with('captain')
                ->where('station_id', $entry->station_id)
                ->where('status', 'current')
                ->first();
        }

        // How many captains are waiting at each station he can join.
        $stationQueueCounts = StationQueueEntry::whereIn('station_id', $stations->pluck('id'))
            ->where('status', 'waiting')
            ->selectRaw('station_id, count(*) as c')
            ->groupBy('station_id')
            ->pluck('c', 'station_id');

        $currentTrip = Trip::with(['route.toStation', 'station', 'bookings'])
            ->where('captain_id', $captain->id)
            ->whereIn('status', ['boarding', 'departed'])
            ->latest()
            ->first();

        // Newest by the trip's own clock, not by the row's: a morning run opened last night
        // still belongs to this morning in the list.
        $todayTrips = Trip::with(['route.toStation', 'station'])
            ->where('captain_id', $captain->id)
            ->whereDate('created_at', today())
            ->orderByRaw('coalesce(departed_at, departs_at) desc')
            ->limit(10)
            ->get();

        // Only the lines of his own service, from the stations he can work: a centres console
        // never offers a village line, and a villages console never offers a centres line.
        $routes = IntercityRoute::with(['fromStation', 'toStation'])
            ->where('is_active', true)
            ->whereIn('from_station_id', $stations->pluck('id'))
            ->forService($captain->stationService())
            ->get();

        $passengers = $currentTrip
            ? $currentTrip->bookings()
                ->with('user')
                ->whereIn('status', ['confirmed', 'boarded'])
                ->orderBy('seat_no')
                ->get()
                ->map(fn (SeatBooking $b) => [
                    'booking' => $b,
                    'eta' => $this->eta->forBooking($currentTrip, $b),
                ])
            : collect();

        return view('captain.trips', [
            'stations' => $stations,
            'queue' => $queue,
            'stationQueueCounts' => $stationQueueCounts,
            'currentTrip' => $currentTrip,
            'todayTrips' => $todayTrips,
            'routes' => $routes,
            'passengers' => $passengers,
            'etaToEnd' => $currentTrip ? $this->eta->toDestination($currentTrip) : null,
        ]);
    }

    public function joinQueue(Request $request, Station $station)
    {
        $this->abortUnlessHomeStation($request->user(), $station);
        $this->trips->joinQueue($station, $request->user());

        return back()->with('success', 'تم تسجيلك في طابور ' . $station->name_ar . '.');
    }

    /** A station captain may only queue and open trips at his own station. */
    private function abortUnlessHomeStation($captain, Station $station): void
    {
        if ($captain->isStationCaptain() && $captain->home_station_id) {
            abort_unless((int) $captain->home_station_id === (int) $station->id, 403, 'ده مش موقفك.');
        }
    }

    public function leaveQueue(Request $request, StationQueueEntry $entry)
    {
        abort_unless($entry->captain_id === $request->user()->id, 403);
        $this->trips->leaveQueue($entry);

        return back()->with('success', 'خرجت من الطابور.');
    }

    public function claimTurn(Request $request, Station $station)
    {
        try {
            $this->trips->claimTurn($station, $request->user());
        } catch (SeatBookingException $e) {
            return back()->withErrors(['queue' => $e->getMessage()]);
        }

        return back()->with('success', 'الدور عليك الآن. افتح رحلة جديدة.');
    }

    public function openTrip(Request $request)
    {
        $data = $request->validate([
            'station_id' => ['required', 'integer', 'exists:stations,id'],
            'route_id' => ['required', 'integer', 'exists:intercity_routes,id'],
            'vehicle_type' => ['required', 'in:regular,turbo'],
            'capacity' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $station = Station::findOrFail($data['station_id']);
        $this->abortUnlessHomeStation($request->user(), $station);

        try {
            $trip = $this->trips->openTrip($request->user(), $station, $data);
        } catch (SeatBookingException $e) {
            return back()->withErrors(['trip' => $e->getMessage()]);
        }

        return redirect()->route('captain.trips')->with('success', 'الرحلة #' . $trip->id . ' مفتوحة للحجز.');
    }

    /** The captain sets how many seats his car has while he still holds the turn. */
    public function updateCapacity(Request $request, Trip $trip)
    {
        $this->authorizeTrip($request, $trip);

        $data = $request->validate(['capacity' => ['required', 'integer', 'min:1', 'max:20']]);

        try {
            $this->trips->updateCapacity($trip, (int) $data['capacity']);
        } catch (SeatBookingException $e) {
            return back()->withErrors(['capacity' => $e->getMessage()]);
        }

        return back()->with('success', 'عدد المقاعد بقى ' . $data['capacity'] . '.');
    }

    public function depart(Request $request, Trip $trip)
    {
        $this->authorizeTrip($request, $trip);

        try {
            $this->trips->depart($trip);
        } catch (SeatBookingException $e) {
            return back()->withErrors(['trip' => $e->getMessage()]);
        }

        return back()->with('success', 'تم تسجيل التحرك. أي راكب فاتح تذكرته هيتحدّث عنده الوقت المتوقع لوحده.');
    }

    public function arrive(Request $request, Trip $trip)
    {
        $this->authorizeTrip($request, $trip);

        try {
            $this->trips->arrive($trip);
        } catch (SeatBookingException $e) {
            return back()->withErrors(['trip' => $e->getMessage()]);
        }

        return back()->with('success', 'الرحلة وصلت. تم إغلاقها.');
    }

    public function cancel(Request $request, Trip $trip)
    {
        $this->authorizeTrip($request, $trip);

        try {
            $this->trips->cancelTrip($trip, 'captain_cancelled');
        } catch (SeatBookingException $e) {
            return back()->withErrors(['trip' => $e->getMessage()]);
        }

        return back()->with('success', 'تم إلغاء الرحلة ورد كل العربون للركاب.');
    }

    public function board(Request $request, SeatBooking $booking)
    {
        abort_unless($booking->trip?->captain_id === $request->user()->id, 403);

        $data = $request->validate(['code' => ['required', 'string', 'max:10']]);

        try {
            $this->bookings->board($booking, $data['code']);
        } catch (SeatBookingException $e) {
            return back()->withErrors(['code' => $e->getMessage()]);
        }

        return back()->with('success', 'تم تأكيد ركوب المقعد ' . $booking->seat_no . '.');
    }

    /** Adaptive ping: the server decides whether it is worth a write and when to ask again. */
    public function location(Request $request, Trip $trip): JsonResponse
    {
        $this->authorizeTrip($request, $trip);

        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'force' => ['nullable', 'boolean'],
        ]);

        $result = $this->trips->updateLocation($trip, (float) $data['lat'], (float) $data['lng'], (bool) ($data['force'] ?? false));

        return response()->json($result);
    }

    /** Live passenger list, polled by the console while boarding. */
    public function passengers(Request $request, Trip $trip): JsonResponse
    {
        $this->authorizeTrip($request, $trip);

        $rows = $trip->bookings()
            ->with('user')
            ->whereIn('status', ['confirmed', 'boarded'])
            ->orderBy('seat_no')
            ->get()
            ->map(fn (SeatBooking $b) => [
                'id' => $b->id,
                'seat' => $b->seat_no,
                'name' => $b->user?->name,
                'status' => $b->status,
                'pickup' => $b->pickup_label,
                'eta' => $this->eta->forBooking($trip, $b),
            ]);

        return response()->json([
            'trip' => ['status' => $trip->status, 'seats_taken' => $trip->seats_taken, 'capacity' => $trip->capacity],
            'passengers' => $rows,
            'eta_to_end' => $this->eta->toDestination($trip),
        ]);
    }

    private function authorizeTrip(Request $request, Trip $trip): void
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || (int) $trip->captain_id === (int) $user->id, 403);
    }
}
