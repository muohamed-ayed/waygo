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
           - a centres captain works his pair, so the two ends of his line are his;
           - a villages captain loads from his own village stand only.
           A city captain never sees a station queue at all. */
        $service = $captain->stationService();

        $homeStation = $captain->home_station_id ? Station::find($captain->home_station_id) : null;
        $partnerStation = $captain->partner_station_id ? Station::find($captain->partner_station_id) : null;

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

        /* «مينفعش افتح رحلة وانا في رحلة»: while a car is open, he is standing where that car is.
           The console shows that one stand and nothing else, so it can never offer him a second
           trip from the other end of his line while the first one is still running. */
        $tripStand = $currentTrip?->station;

        if ($tripStand) {
            $standChoices = collect([$tripStand]);
        } elseif ($service === 'villages') {
            $standChoices = $homeStation && $homeStation->is_active
                ? collect([$homeStation])
                : Station::active()->inGovernorate()->where('kind', 'village')->orderBy('sort_order')->get();
        } elseif ($service === 'centres') {
            $standChoices = collect([$homeStation, $partnerStation])
                ->filter(fn ($stand) => $stand && $stand->is_active && $stand->kind === 'center')
                ->unique('id')
                ->values();

            /* No pair on the account yet: the first car he opens fixes the far end, so until then
               the centre stands of his governorate are the ones he may stand at. */
            if ($standChoices->isEmpty()) {
                $standChoices = Station::active()->inGovernorate()->where('kind', 'center')->orderBy('sort_order')->get();
            }
        } else {
            $standChoices = collect();
        }

        /* A captain whose account carries no service kind (an older demo row, or a station that
           was renamed under him) used to get an empty list and a page that told him to pick a
           stand without offering one. He gets every stand he could actually load from. */
        if ($standChoices->isEmpty()) {
            $standChoices = Station::active()->inGovernorate()->orderBy('sort_order')->get();
        }

        /* Which direction he loads follows where he is standing, not what the account happens to
           hold: at الخارجة he loads الخارجة → الداخلة, and at الداخلة the other way round. The page
           asks the browser for his location and comes back with ?stand=<id>; a location that is
           refused or unknown leaves him on his home stand rather than on every line he could run. */
        $wantedStand = (int) $request->query('stand');

        $currentStand = $tripStand
            ?: $standChoices->firstWhere('id', $wantedStand)
            ?: ($homeStation ? $standChoices->firstWhere('id', (int) $homeStation->id) : null)
            ?: $standChoices->first();

        /* The one stand this page loads from. The queue he is already in is listed separately, so
           nothing about an earlier turn is lost when he moves to the other end of his line. */
        $stations = $currentStand ? collect([$currentStand]) : collect();

        /* The far end of his line. A centres captain drives his pair, so the destinations offered
           at the stand he is standing in are the partner's; before the pair exists he may open
           any centre line from where he stands, and the first car he opens fixes it. */
        $partnerId = $partnerStation?->id;
        $homeStationId = $homeStation?->id;

        $queue = StationQueueEntry::with('station')
            ->where('captain_id', $captain->id)
            ->whereIn('status', ['waiting', 'current'])
            ->get();

        /* Where he stands at each station: how many captains joined earlier on the same line and
           are still waiting, and who holds the turn right now. The queue belongs to the line, so a
           captain loading for the other end does not push him down. The page shows it, and the
           server refuses the claim either way. */
        foreach ($queue as $entry) {
            $entry->ahead = $entry->status === 'current' ? 0 : max(0, $this->trips->placeInQueue($entry) - 1);
            $entry->holder = StationQueueEntry::with('captain')
                ->where('station_id', $entry->station_id)
                ->when($entry->route_id, fn ($q) => $q->where('route_id', $entry->route_id), fn ($q) => $q->whereNull('route_id'))
                ->where('status', 'current')
                ->first();
        }

        /* Registering in the queue is one step and opening a car is the next one. The console used
           to take the turn for him the moment he was first, so a captain who pressed «سجّل الدور»
           never saw his place in the queue: the page was already offering him a car. He keeps his
           place, and the turn is taken by his own press on «دوري». */

        // How many captains are waiting on each line he can join: the queue is per destination.
        $stationQueueCounts = StationQueueEntry::whereIn('station_id', $stations->pluck('id'))
            ->where('status', 'waiting')
            ->selectRaw('station_id, route_id, count(*) as c')
            ->groupBy('station_id', 'route_id')
            ->get()
            ->keyBy(fn ($row) => $row->station_id . ':' . $row->route_id);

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

        /* Only the lines of his own service, leaving the stand he is standing in: a centres console
           never offers a village line, and a villages console never offers a centres line. */
        $routes = $this->linesFrom($currentStand, $service, $partnerId, $homeStationId);

        /* The turn he is holding was taken for one line. Its own lines are read again for the form,
           so a turn he took at the far end still shows the line it was taken for. */
        $openRoutes = $queue->where('status', 'current')->isNotEmpty()
            ? $this->linesFrom($queue->where('status', 'current')->first()->station, $service, $partnerId, $homeStationId)
            : collect();

        /* The lowest seat nobody holds, so the walk-in form comes back ready for the next rider. */
        $nextFreeSeat = null;
        if ($currentTrip && $currentTrip->seatsLeft() > 0) {
            try {
                $nextFreeSeat = $this->bookings->firstFreeSeat($currentTrip);
            } catch (\Throwable $e) {
                $nextFreeSeat = null;
            }
        }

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
            'standChoices' => $standChoices,
            'currentStand' => $currentStand,
            'tripStand' => $tripStand,
            'queue' => $queue,
            'stationQueueCounts' => $stationQueueCounts,
            'currentTrip' => $currentTrip,
            'todayTrips' => $todayTrips,
            'routes' => $routes,
            'openRoutes' => $openRoutes,
            'nextFreeSeat' => $nextFreeSeat,
            'passengers' => $passengers,
            'etaToEnd' => $currentTrip ? $this->eta->toDestination($currentTrip) : null,
        ]);
    }

    /**
     * The lines that leave a stand for this captain's service, and only those.
     *
     * A centres captain's far end is his partner, so the console offers the direction he would
     * actually drive from where he stands. A villages captain's lines all leave his own stand, and
     * a captain with no partner yet sees the centre lines from that stand until his first car
     * fixes the pair.
     */
    private function linesFrom(?Station $stand, ?string $service, ?int $partnerId, ?int $homeStationId = null)
    {
        if (! $stand) {
            return collect();
        }

        return IntercityRoute::with(['fromStation', 'toStation'])
            ->where('is_active', true)
            ->inGovernorate()
            ->where('from_station_id', $stand->id)
            ->forService($service)
            /* A centres captain drives his pair both ways: from his home stand to his partner, and
               from the partner back home. Filtering on the partner alone hid the return direction,
               so a captain standing at the far end was told there was no line from his stand. */
            ->when($service === 'centres' && $partnerId, fn ($q) => $q->whereIn('to_station_id', [$partnerId, $homeStationId]))
            ->where('to_station_id', '!=', $stand->id)
            ->orderBy('to_station_id')
            ->get();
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

        $to = $entry->route?->toStation?->shortLabel();
        $line = $station->shortLabel() . ($to ? ' — إلى ' . $to : '');

        /* Registering is one thing and opening a car is another: the answer says where he landed
           in the queue, and the car waits for his turn. */
        if ($entry->status === 'current') {
<<<<<<< HEAD
            return back()->with('success', 'دخلت الدور على ' . $line . '. الدور بقى عليك — افتح العربية لما تكون جاهز.');
=======
            return back()->with('success', __('تم تسجيلك في طابور :line. الدور بقى عليك — افتح العربية لما تكون جاهز.', ['line' => $line]));
>>>>>>> 1b9727b (English mode: no Arabic left on the rider and captain screens)
        }

        $place = $this->trips->placeInQueue($entry);

        if ($place <= 1) {
<<<<<<< HEAD
            return back()->with('success', 'دخلت الدور على ' . $line . '. انت الأول في الدور — اضغط «دوري» لما تكون جاهز تفتح العربية.');
        }

        return back()->with('success', 'دخلت الدور على ' . $line . '. انت رقم '
            . \App\Support\Digits::ar((string) $place) . ' في الدور، وقبلك '
            . \App\Support\Digits::ar((string) ($place - 1)) . ' كابتن.');
=======
            return back()->with('success', __('تم تسجيلك في طابور :line. انت الأول في الطابور — اضغط «دوري» لما تكون جاهز تفتح العربية.', ['line' => $line]));
        }

        return back()->with('success', __('تم تسجيلك في طابور :line. انت رقم :place في الطابور، وقبلك :before كابتن.', [
            'line' => $line,
            'place' => \App\Support\Digits::ar((string) $place),
            'before' => \App\Support\Digits::ar((string) ($place - 1)),
        ]));
>>>>>>> 1b9727b (English mode: no Arabic left on the rider and captain screens)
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

        /* Before his first car fixes the far end, a centres captain may stand at any centre: the
           console offers those stands, so the server must accept the one it offered. */
        if ($captain->stationService() === 'centres' && ! $captain->partner_station_id) {
            abort_unless($station->kind === 'center' && $station->is_active, 403, 'ده مش موقفك.');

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

<<<<<<< HEAD
        return back()->with('success', 'خرجت من الدور.');
=======
        return back()->with('success', __('خرجت من الطابور.'));
>>>>>>> 1b9727b (English mode: no Arabic left on the rider and captain screens)
    }

    public function claimTurn(Request $request, Station $station)
    {
        try {
            $this->trips->claimTurn($station, $request->user());
        } catch (SeatBookingException $e) {
            return back()->withErrors(['queue' => $e->getMessage()]);
        }

        return back()->with('success', __('الدور بقى عليك. افتح العربية من كارت «افتح رحلة».'));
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

        return redirect()->route('captain.trips')->with('success', __('الرحلة #:id مفتوحة للحجز.', ['id' => \App\Support\Digits::ar((string) $trip->id)]));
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
            return back()->withErrors(['trip' => __('العربية لسه فاضية — مفيش راكب واحد عليها. ضيف الركاب اللي ركبوا من الموقف الأول، وبعدها سجّل التحرك.')]);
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

        return back()->with('success', __('تم تسجيل التحرك. أي راكب فاتح تذكرته هيتحدّث عنده الوقت المتوقع لوحده.'));
    }

    /**
     * A rider the captain loaded at the stand, with no booking on the site.
     *
     * One passenger at a time: his seat number, his name, and a phone if the captain has one. The
     * seat is on the car at once, and the counter, the seat list and the «محجوز / إجمالي» figure all
     * move together. The fare is cash he collected, so nothing is charged online and nothing is
     * refunded.
     */
    public function addPassenger(Request $request, Trip $trip)
    {
        $this->authorizeTrip($request, $trip);

        /* The seat number is checked against the car itself, in Arabic and with the numbers: a
           captain who typed a seat the car does not have used to get a raw rule message about a
           field called «seats». */
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'seat' => ['nullable', 'integer', 'min:1'],
            'phone' => ['nullable', 'string', 'max:20'],
        ], [
            'name.required' => 'اكتب اسم الراكب الأول.',
            'name.max' => 'الاسم طويل أوي — ٦٠ حرف بالكتير.',
            'seat.integer' => 'رقم المقعد لازم يبقى رقم.',
            'seat.min' => 'أقل مقعد في العربية رقم 1.',
            'phone.max' => 'الموبايل طويل أوي.',
        ], [
            'name' => 'اسم الراكب',
            'seat' => 'رقم المقعد',
            'phone' => 'الموبايل',
        ]);

        try {
            $booking = $this->bookings->addWalkIn($trip, $request->user(), [
                'name' => $data['name'],
                'seat' => isset($data['seat']) ? (int) $data['seat'] : null,
                'phone' => $data['phone'] ?? null,
            ]);
        } catch (SeatBookingException $e) {
            return back()->withInput()->withErrors(['rider' => $e->getMessage()]);
        }

        /* Straight on to the next one: the form comes back with the next free seat filled in and
           the cursor in the name, so a captain loading a full car never re-holds the page. */
        return redirect()->route('captain.trips', ['stand' => $trip->station_id])
            ->withFragment('addRider')
            ->with('success', __('تم تسجيل :name على المقعد :seat. ضيف اللي بعده.', [
                'name' => trim((string) $data['name']),
                'seat' => \App\Support\Digits::ar((string) $booking->seat_no),
            ]));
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

        return back()->with('success', __('تم شيل المقعد من العربية.'));
    }

    public function arrive(Request $request, Trip $trip)
    {
        $this->authorizeTrip($request, $trip);

        try {
            $this->trips->arrive($trip);
        } catch (SeatBookingException $e) {
            return back()->withErrors(['trip' => $e->getMessage()]);
        }

        return back()->with('success', __('الرحلة وصلت. تم إغلاقها.'));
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
            return back()->with('success', __('تم إلغاء الرحلة. مفيش ركاب كانوا محجوزين عليها، فمفيش حاجة تترد.'));
        }

        $riders = \App\Support\Arabic::count((int) $result['riders'], 'راكب واحد', 'راكبين', 'ركاب', 'راكب', ['passenger', 'passengers']);

        // Nothing is charged online, so an unboarded trip has no money to hand back.
        if ((float) $result['refunded'] <= 0.0) {
            return back()->with('success', __('تم إلغاء الرحلة. اتبلغ :riders، ومفيش مبالغ مدفوعة تترد.', ['riders' => $riders]));
        }

        return back()->with('success', __('تم إلغاء الرحلة. اتبلغ :riders واترد لهم :amount ج.م.', [
            'riders' => $riders,
            'amount' => \App\Support\Digits::ar(number_format((float) $result['refunded'], 2)),
        ]));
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
            return back()->withErrors(['code' => __('الكود ده مش كود ركوب ويجو.')]);
        }

        [, $tokenTrip, $tokenBooking, $code] = $parts;

        if ((int) $tokenTrip !== (int) $trip->id) {
            return back()->withErrors(['code' => __('الكود ده لرحلة تانية، مش للعربية دي.')]);
        }

        $booking = $trip->bookings()->whereKey((int) $tokenBooking)->first();

        if (! $booking) {
            return back()->withErrors(['code' => __('الحجز ده مش على العربية دي.')]);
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
