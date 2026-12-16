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

        /* Which stands this captain may load from:
           - a centres captain moves between the centres, so every centre stand is his;
           - a villages captain loads from his own village stand only.
           A city captain never sees a station queue at all. */
        $service = $captain->stationService();

        if ($service === 'villages') {
            $stations = $captain->home_station_id
                ? Station::active()->whereKey($captain->home_station_id)->get()
                : Station::active()->where('kind', 'village')->get();
        } elseif ($service === 'centres') {
            $stations = Station::active()->inGovernorate()->where('kind', 'center')->orderBy('sort_order')->get();
        } else {
            $stations = collect();
        }

        /* A captain whose account carries no service kind (an older demo row, or a station that
           was renamed under him) used to get an empty list and a page that told him to pick a
           stand without offering one. He gets every stand he could actually load from. */
        if ($stations->isEmpty()) {
            $stations = Station::active()->inGovernorate()->orderBy('sort_order')->get();
        }

        /* He runs HIS line, not every line: a centres captain who works الداخلة ↔ الخارجة takes a
           turn on those two lines only, from whichever end he is standing at. The stands he is
           offered are his own centre and the centres that line reaches. */
        $homeStation = $captain->home_station_id ? Station::find($captain->home_station_id) : null;
        $homeCentreId = $homeStation?->kind === 'center' ? $homeStation->id : null;

        /* His pair is on his account: two centres, and the console shows that line both ways.
           Nothing else in the governorate is offered to him. */
        if ($service === 'centres' && $homeCentreId && $captain->partner_station_id) {
            $stations = Station::active()->inGovernorate()
                ->whereIn('id', [$homeCentreId, (int) $captain->partner_station_id])
                ->orderBy('sort_order')->get();
        } elseif ($service === 'centres' && $homeCentreId) {
            /* His line, not the whole governorate: the centre he is working between is the far end
               of his last trip. Before he has run one, the line is open to the centres in his own
               governorate, and it narrows to his pair the moment he opens a car. */
            $lastRoute = Trip::where('captain_id', $captain->id)
                ->whereHas('route', fn ($q) => $q->inGovernorate())
                ->notDemo()
                ->latest('id')
                ->first()
                ?->route;

            /* The far end of the line he last ran. A model has no ->let(), so it is read here in
               plain PHP: the console used to crash for a centres captain with no partner yet. */
            $partnerId = $lastRoute
                ? ((int) $lastRoute->from_station_id === $homeCentreId ? $lastRoute->to_station_id : $lastRoute->from_station_id)
                : null;

            $reachable = collect([$homeCentreId]);

            if ($partnerId) {
                $reachable->push($partnerId);
            } else {
                $reachable = IntercityRoute::where('is_active', true)
                    ->inGovernorate()
                    ->where(fn ($q) => $q->where('from_station_id', $homeCentreId)->orWhere('to_station_id', $homeCentreId))
                    ->get()
                    ->flatMap(fn ($r) => [$r->from_station_id, $r->to_station_id])
                    ->push($homeCentreId)
                    ->unique()
                    ->values();
            }

            $stations = Station::active()->inGovernorate()->whereIn('id', $reachable->all())->orderBy('sort_order')->get();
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

        /* First in line means the turn is already his: nobody should have to press «دوري» to take
           a place the queue has already given him. */
        if ($queue->where('status', 'current')->isEmpty()) {
            $first = $queue->firstWhere('status', 'waiting');

            if ($first && (int) $first->ahead === 0) {
                try {
                    $this->trips->claimTurn($first->station, $captain);
                    $queue = StationQueueEntry::with('station')
                        ->where('captain_id', $captain->id)
                        ->whereIn('status', ['waiting', 'current'])
                        ->get();
                    foreach ($queue as $entry) {
                        $entry->ahead = $entry->status === 'current' ? 0 : StationQueueEntry::where('station_id', $entry->station_id)
                            ->where('status', 'waiting')
                            ->where('joined_at', '<', $entry->joined_at)
                            ->count();
                        $entry->holder = null;
                    }
                } catch (\Throwable $e) {
                    /* He stays waiting and the button is still there. */
                }
            }
        }

        // How many captains are waiting on each line he can join: the queue is per destination.
        $stationQueueCounts = StationQueueEntry::whereIn('station_id', $stations->pluck('id'))
            ->where('status', 'waiting')
            ->selectRaw('station_id, route_id, count(*) as c')
            ->groupBy('station_id', 'route_id')
            ->get()
            ->keyBy(fn ($row) => $row->station_id . ':' . $row->route_id);

        /* His own car on a line inside the governorate. A departure the demo data put on the board
           is not one he opened, so it is never shown to him as the trip he is driving. */
        $currentTrip = Trip::with(['route.toStation', 'station', 'bookings'])
            ->where('captain_id', $captain->id)
            ->whereIn('status', ['boarding', 'departed'])
            ->notDemo()
            ->inGovernorate()
            // A trip already on the road is the one he is driving. It stays in front of him until
            // he closes it, otherwise «وصلنا» disappears the moment he presses «تحرّكنا».
            ->orderByRaw("case when status = 'departed' then 0 else 1 end")
            ->latest()
            ->first();

        // Newest by the trip's own clock, not by the row's: a morning run opened last night
        // still belongs to this morning in the list.
        $todayTrips = Trip::with(['route.toStation', 'station'])
            ->where('captain_id', $captain->id)
            ->where('status', '!=', 'cancelled')
            ->notDemo()
            ->inGovernorate()
            ->whereBetween('created_at', \App\Support\Dates::todayRange())
            ->orderByRaw('coalesce(departed_at, departs_at) desc')
            ->limit(10)
            ->get();

        // Only the lines of his own service, from the stations he can work: a centres console
        // never offers a village line, and a villages console never offers a centres line.
        $routes = IntercityRoute::with(['fromStation', 'toStation'])
            ->where('is_active', true)
            ->inGovernorate()
            ->whereIn('from_station_id', $stations->pluck('id'))
            ->forService($captain->stationService())
            ->when($service === 'centres' && $homeCentreId, fn ($q) => $q
                ->whereIn('from_station_id', $stations->pluck('id'))
                ->whereIn('to_station_id', $stations->pluck('id')))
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

        // The turn is for a line, so the captain says which one he is loading for.
        $routeId = $request->integer('route_id') ?: null;
        if ($routeId !== null) {
            $route = IntercityRoute::whereKey($routeId)->where('is_active', true)->inGovernorate()->first();
            abort_if(! $route || (int) $route->from_station_id !== (int) $station->id, 422, 'الخط مش من الموقف ده.');
        }

        $entry = $this->trips->joinQueue($station, $request->user(), $routeId);

        $to = $entry->route?->toStation?->name_ar;

        return back()->with('success', 'تم تسجيلك في طابور ' . $station->name_ar . ($to ? ' — إلى ' . $to : '') . '.');
    }

    /** A station captain may only queue and open trips at his own station. */
    /**
     * He may only take a turn at a stand on his own line.
     *
     * A centres captain drives between two centres, so both ends of his pair are his — the stand he
     * calls home and the one he calls his partner. Any other stand is not his to queue at.
     */
    private function abortUnlessHomeStation($captain, Station $station): void
    {
        if (! $captain->isStationCaptain() || ! $captain->home_station_id) {
            return;
        }

        $allowed = [(int) $captain->home_station_id];

        if ($captain->partner_station_id) {
            $allowed[] = (int) $captain->partner_station_id;
        }

        abort_unless(in_array((int) $station->id, $allowed, true), 403, 'ده مش موقفك.');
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
        /* The car is his, registered on his account: تيربو with 15 seats, عادي with 14. The console
           never sends either, so a hand-made request cannot open a car with a different seat count. */
        $data = $request->validate([
            'station_id' => ['required', 'integer', 'exists:stations,id'],
            'route_id' => ['required', 'integer', 'exists:intercity_routes,id'],
        ]);

        $station = Station::findOrFail($data['station_id']);
        $this->abortUnlessHomeStation($request->user(), $station);

        try {
            $trip = $this->trips->openTrip($request->user(), $station, $data);
        } catch (SeatBookingException $e) {
            return back()->withErrors(['trip' => $e->getMessage()]);
        }

        return redirect()->route('captain.trips')->with('success', 'الرحلة #' . \App\Support\Digits::ar((string) $trip->id) . ' مفتوحة للحجز.');
    }

    public function depart(Request $request, Trip $trip)
    {
        $this->authorizeTrip($request, $trip);

        $trip = $trip->fresh();
        $taken = (int) $trip->seats_taken;
        $capacity = (int) $trip->capacity;

        /* An empty car is not a departure: it is the press he made by mistake, and it closed the
           trip on him. He fills the car first (from the site or with the riders he added himself). */
        if ($trip->status === 'boarding' && $taken < 1) {
            return back()->withErrors(['trip' => 'العربية لسه فاضية — مفيش راكب واحد عليها. ضيف الركاب اللي ركبوا من الموقف الأول، وبعدها سجّل التحرك.']);
        }

        /* A car that still has room asks before the clock starts, and the question carries the
           numbers so he sees exactly what he is leaving with. */
        if ($trip->status === 'boarding' && $taken < $capacity && ! $request->boolean('confirmed')) {
            return back()->with('depart_confirm', [
                'trip_id' => $trip->id,
                'taken' => $taken,
                'capacity' => $capacity,
                'left' => $capacity - $taken,
            ]);
        }

        try {
            $this->trips->depart($trip, $request->boolean('confirmed'));
        } catch (SeatBookingException $e) {
            return back()->withErrors(['trip' => $e->getMessage()]);
        }

        return back()->with('success', 'تم تسجيل التحرك. أي راكب فاتح تذكرته هيتحدّث عنده الوقت المتوقع لوحده.');
    }

    /**
     * A rider the captain loaded at the stand, with no booking on the site.
     *
     * He types the name (and a phone if he has one), says how many seats, and the seats are on the
     * car at once: the counter, the seat list and the «محجوز / إجمالي» figure all move together.
     * The fare is cash he collected, so nothing is charged online and nothing is refunded.
     */
    public function addPassenger(Request $request, Trip $trip)
    {
        $this->authorizeTrip($request, $trip);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'seats' => ['nullable', 'integer', 'min:1', 'max:20'],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        try {
            $rows = $this->bookings->addWalkIn($trip, $request->user(), [
                'name' => $data['name'],
                'seats' => (int) ($data['seats'] ?? 1),
                'phone' => $data['phone'] ?? null,
            ]);
        } catch (SeatBookingException $e) {
            return back()->withErrors(['rider' => $e->getMessage()]);
        }

        /* Arabic::count already carries the number with its noun: «3 مقاعد», «مقعدين». */
        $seats = \App\Support\Arabic::count(count($rows), 'مقعد', 'مقعدين', 'مقاعد', 'مقعدًا');

        return back()->with('success', 'تم تسجيل ' . trim((string) $data['name']) . ' على ' . $seats . '.');
    }

    /** He took the seat back: a wrong name, a wrong count, or a rider who got off before moving. */
    public function removePassenger(Request $request, SeatBooking $booking)
    {
        abort_unless((int) $booking->trip?->captain_id === (int) $request->user()->id, 403);

        try {
            $this->bookings->removeWalkIn($booking);
        } catch (SeatBookingException $e) {
            return back()->withErrors(['rider' => $e->getMessage()]);
        }

        return back()->with('success', 'تم شيل المقعد من العربية.');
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
            $result = $this->trips->cancelTrip($trip, 'captain_cancelled');
        } catch (SeatBookingException $e) {
            return back()->withErrors(['trip' => $e->getMessage()]);
        }

        if ($result['riders'] === 0) {
            return back()->with('success', 'تم إلغاء الرحلة. مفيش ركاب كانوا محجوزين عليها، فمفيش حاجة تترد.');
        }

        $riders = (int) $result['riders'] === 1
            ? 'راكب واحد'
            : \App\Support\Arabic::count((int) $result['riders'], 'راكب', 'راكبين', 'ركاب', 'راكب');

        // Nothing is charged online, so an unboarded trip has no money to hand back.
        if ((float) $result['refunded'] <= 0.0) {
            return back()->with('success', 'تم إلغاء الرحلة. اتبلغ ' . $riders . '، ومفيش مبالغ مدفوعة تترد.');
        }

        return back()->with('success', 'تم إلغاء الرحلة. اتبلغ ' . $riders
            . ' واترد لهم ' . \App\Support\Digits::ar(number_format((float) $result['refunded'], 2)) . ' ج.م.');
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

        return back()->with('success', 'تم تأكيد ركوب المقعد ' . \App\Support\Digits::ar((string) $booking->seat_no) . '.');
    }

    /**
     * The rider's own square, read by the captain's camera.
     *
     * The token carries the trip, the booking and the boarding code; the trip in the URL has to be
     * the one the token names, so a photograph of another car's rider cannot board here.
     */
    public function scan(Request $request, Trip $trip)
    {
        $this->authorizeTrip($request, $trip);

        $data = $request->validate(['token' => ['required', 'string', 'max:80']]);
        $parts = explode('|', trim($data['token']));

        if (count($parts) !== 4 || $parts[0] !== 'WAYGO') {
            return back()->withErrors(['code' => 'الكود ده مش كود ركوب ويجو.']);
        }

        [, $tokenTrip, $tokenBooking, $code] = $parts;

        if ((int) $tokenTrip !== (int) $trip->id) {
            return back()->withErrors(['code' => 'الكود ده لرحلة تانية، مش للعربية دي.']);
        }

        $booking = $trip->bookings()->whereKey((int) $tokenBooking)->first();

        if (! $booking) {
            return back()->withErrors(['code' => 'الحجز ده مش على العربية دي.']);
        }

        try {
            $this->bookings->board($booking, $code);
        } catch (SeatBookingException $e) {
            return back()->withErrors(['code' => $e->getMessage()]);
        }

        return back()->with('success', 'تم تأكيد ركوب المقعد ' . \App\Support\Digits::ar((string) $booking->seat_no) . '.');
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
                'name' => $b->riderName(),
                'phone' => $b->riderPhone(),
                'walk_in' => $b->isWalkIn(),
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
