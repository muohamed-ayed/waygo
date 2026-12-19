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
    /** Wires the services the console uses. */
    public function __construct(
        private TripService $trips,
        private SeatBookingService $bookings,
        private EtaService $eta,
    ) {
    }

    /** The captain's console: the queue, the open car and its seats. */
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

        /* The pair is the whole console for a centres captain: the two stands his account carries,
           and nothing else. A Kharga↔Dakhla captain is never offered the Kharga↔Farafra or
           Kharga↔Paris cars that load from the same stand — those belong to the captains whose
           account says so. Until both ends are on the account he has no pair, and the screen asks
           him to pick the far end once instead of listing every destination from his stand. */
        $hasPair = $service === 'centres' && $homeStation && $partnerStation
            && (int) $homeStation->id !== (int) $partnerStation->id;

        /* His own car on a line inside the governorate. A departure the demo data put on the board
           is not one he opened, so it is never shown to him as the trip he is driving. */
        $currentTrip = Trip::with(['route.toStation', 'station', 'bookings'])
            ->where('captain_id', $captain->id)
            ->whereIn('status', ['boarding', 'departed'])
            ->notDemo()
            ->inGovernorate()
            // A trip already on the road is the one he is driving. It stays in front of him until
            // he closes it, otherwise "we arrived" disappears the moment he presses "we moved".
            ->orderByRaw("case when status = 'departed' then 0 else 1 end")
            ->latest()
            ->first();

        /* "I cannot open a trip while I am on one": while a car is open, he is standing where that
           car is. The console shows that one stand and nothing else, so it can never offer him a second
           trip from the other end of his line while the first one is still running. */
        $tripStand = $currentTrip?->station;

        if ($tripStand) {
            $standChoices = collect([$tripStand]);
        } elseif ($service === 'villages') {
            $standChoices = $homeStation && $homeStation->is_active
                ? collect([$homeStation])
                : Station::active()->inGovernorate()->where('kind', 'village')->orderBy('sort_order')->get();
        } elseif ($service === 'centres') {
            /* His pair and nothing else: the two ends of his line. Before the pair is fixed he
               stands at his own stand, which is the one the pair card below starts from. */
            $standChoices = collect([$homeStation, $partnerStation])
                ->filter(fn ($stand) => $stand && $stand->is_active && $stand->kind === 'center')
                ->unique('id')
                ->values();

            if ($standChoices->isEmpty() && $homeStation && $homeStation->is_active) {
                $standChoices = collect([$homeStation]);
            }
        } else {
            $standChoices = collect();
        }

        /* A captain whose account carries no service kind (an older demo row, or a station that
           was renamed under him) used to get an empty list and a page that told him to pick a
           stand without offering one. He gets every stand he could actually load from. A centres
           captain never lands here: his stands are his pair, not the whole governorate. */
        if ($standChoices->isEmpty() && $service === null) {
            $standChoices = Station::active()->inGovernorate()->orderBy('sort_order')->get();
        }

        /* Which direction he loads follows where he is standing, not what the account happens to
           hold: at Kharga he loads Kharga to Dakhla, and at Dakhla the other way round. The page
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

        /* The far end of his line. A centres captain drives his pair, so the only destination the
           console offers from where he stands is the other end of that pair. */
        $partnerId = $hasPair ? $partnerStation?->id : null;
        $homeStationId = $homeStation?->id;

        /* The far end he may pick, once: a centre stand with an open centres line from his own
           stand. Nothing else is offered, so the pair he fixes is a line that actually runs. */
        $pairChoices = collect();
        if ($service === 'centres' && ! $hasPair && $homeStation) {
            $pairIds = IntercityRoute::where('is_active', true)
                ->inGovernorate()
                ->forService('centres')
                ->where(fn ($q) => $q
                    ->where('from_station_id', $homeStation->id)
                    ->orWhere('to_station_id', $homeStation->id))
                ->get(['from_station_id', 'to_station_id'])
                ->flatMap(fn ($route) => [(int) $route->from_station_id, (int) $route->to_station_id])
                ->reject(fn ($id) => $id === (int) $homeStation->id)
                ->unique()
                ->values();

            $pairChoices = Station::active()->inGovernorate()->where('kind', 'center')
                ->whereIn('id', $pairIds)->orderBy('sort_order')->get();
        }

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
           to take the turn for him the moment he was first, so a captain who pressed "join the queue"
           never saw his place in the queue: the page was already offering him a car. He keeps his
           place, and the turn is taken by his own press on "my turn". */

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
            'service' => $service,
            'homeStation' => $homeStation,
            'partnerStation' => $partnerStation,
            'hasPair' => $hasPair,
            'pairChoices' => $pairChoices,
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
     * A centres captain drives his pair: the two ends of his line, both directions, and nothing
     * else. No pair on the account means no line — the console asks him to fix the far end first
     * rather than showing him every destination that happens to load from his stand. A villages
     * captain's lines all leave his own stand.
     */
    private function linesFrom(?Station $stand, ?string $service, ?int $partnerId, ?int $homeStationId = null)
    {
        if (! $stand) {
            return collect();
        }

        if ($service === 'centres') {
            $pair = [(int) $homeStationId, (int) $partnerId];

            /* A stand that is not one of the two ends is not his to load from, and a half pair is
               not a line: both cases end here, so no third centre can appear on his console. */
            if (! $homeStationId || ! $partnerId || ! in_array((int) $stand->id, $pair, true)) {
                return collect();
            }
        }

        return IntercityRoute::with(['fromStation', 'toStation'])
            ->where('is_active', true)
            ->inGovernorate()
            ->where('from_station_id', $stand->id)
            ->forService($service)
            /* A centres captain drives his pair both ways: from his home stand to his partner, and
               from the partner back home. Filtering on the partner alone hid the return direction,
               so a captain standing at the far end was told there was no line from his stand. */
            ->when($service === 'centres', fn ($q) => $q->whereIn('to_station_id', [(int) $partnerId, (int) $homeStationId]))
            ->where('to_station_id', '!=', $stand->id)
            ->orderBy('to_station_id')
            ->get();
    }

    /** Puts the captain in the queue of his home stand. */
    public function joinQueue(Request $request, Station $station)
    {
        $captain = $request->user();
        $this->abortUnlessHomeStation($captain, $station);

        // The turn is for a line, so the captain says which one he is loading for.
        $routeId = $request->integer('route_id') ?: null;

        /* A centres captain queues on his line, so the destination is part of the turn. */
        if ($captain->stationService() === 'centres' && $routeId === null) {
            abort(422, __('اختار الوجهة الأول — الدور على خط، مش على الموقف.'));
        }

        if ($routeId !== null) {
            $route = IntercityRoute::whereKey($routeId)->where('is_active', true)->inGovernorate()->first();
            abort_if(! $route || (int) $route->from_station_id !== (int) $station->id, 422, __('الخط مش من الموقف ده.'));

            /* The console only offers his pair, so the server accepts only his pair: a hand-made
               request cannot put him in the queue for a line he does not drive. */
            if ($captain->stationService() === 'centres') {
                $pair = [(int) $captain->home_station_id, (int) $captain->partner_station_id];

                abort_unless(
                    $captain->partner_station_id && in_array((int) $route->to_station_id, $pair, true),
                    422,
                    __('الخط ده مش على خطك. حدد خطك الأول من الشاشة.')
                );
            }
        }

        $entry = $this->trips->joinQueue($station, $request->user(), $routeId);

        $to = $entry->route?->toStation?->shortLabel();
        $line = $station->shortLabel() . ($to ? ' — إلى ' . $to : '');

        /* Registering is one thing and opening a car is another: the answer says where he landed
           in the queue, and the car waits for his turn. */
        if ($entry->status === 'current') {
            return back()->with('success', __('دخلت الدور على :line. الدور بقى عليك — افتح العربية لما تكون جاهز.', ['line' => $line]));
        }

        $place = $this->trips->placeInQueue($entry);

        if ($place <= 1) {
            return back()->with('success', __('دخلت الدور على :line. انت الأول في الدور — اضغط «دوري» لما تكون جاهز تفتح العربية.', ['line' => $line]));
        }

        return back()->with('success', __('دخلت الدور على :line. انت رقم :place في الدور، وقبلك :before كابتن.', [
            'line' => $line,
            'place' => \App\Support\Digits::ar((string) $place),
            'before' => \App\Support\Digits::ar((string) ($place - 1)),
        ]));
    }

    /**
     * He may only take a turn at a stand on his own line.
     *
     * A centres captain drives between two centres, so both ends of his pair are his — the stand he
     * calls home and the one he calls his partner. Any other stand is not his to queue at, and
     * before the pair is fixed his own stand is the only one the console offers him.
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

        abort_unless(in_array((int) $station->id, $allowed, true), 403, __('ده مش موقفك.'));
    }

    /**
     * The far end of a centres captain's line, picked once.
     *
     * The pair is the whole console: a centres captain sees his two stands and the line between
     * them, never the other destinations that load from the same stand. Until it is fixed the
     * screen offers him no line, so he picks the other end here and it stays on his account.
     */
    public function setPair(Request $request)
    {
        $captain = $request->user();

        abort_unless(
            $captain->isStationCaptain() && $captain->stationService() === 'centres' && $captain->home_station_id,
            403
        );

        /* Fixed once: changing a line later is the admin's call, not something the console can be
           talked into mid-shift. */
        abort_if($captain->partner_station_id, 422, __('خطك متحدد خلاص. كلّم الإدارة لو محتاج تغييره.'));

        $data = $request->validate([
            'partner_station_id' => ['required', 'integer', 'exists:stations,id'],
        ], [
            'partner_station_id.required' => __('اختار الموقف التاني اللي بتشتغل عليه.'),
            'partner_station_id.exists' => __('الموقف ده مش موجود.'),
        ]);

        $home = Station::find($captain->home_station_id);
        $partner = Station::findOrFail($data['partner_station_id']);

        abort_if(! $home || (int) $partner->id === (int) $home->id, 422, __('اختار موقف تاني غير موقفك.'));
        abort_unless($partner->kind === 'center' && $partner->is_active, 422, __('الموقف ده مش موقف مراكز شغال.'));

        /* The pair has to be a line that runs: no line between the two stands, no pair. */
        $line = IntercityRoute::where('is_active', true)
            ->inGovernorate()
            ->forService('centres')
            ->where(fn ($q) => $q
                ->where(fn ($one) => $one->where('from_station_id', $home->id)->where('to_station_id', $partner->id))
                ->orWhere(fn ($other) => $other->where('from_station_id', $partner->id)->where('to_station_id', $home->id)))
            ->exists();

        abort_unless($line, 422, __('مفيش خط مراكز بين الموقفين دول.'));

        $captain->forceFill(['partner_station_id' => $partner->id])->save();

        return back()->with('success', __('خطك بقى من :a إلى :b — ومش هتشوف غيره على الشاشة.', [
            'a' => $home->shortLabel(),
            'b' => $partner->shortLabel(),
        ]));
    }

    /** Takes the captain out of the queue. */
    public function leaveQueue(Request $request, StationQueueEntry $entry)
    {
        abort_unless($entry->captain_id === $request->user()->id, 403);
        $this->trips->leaveQueue($entry);

        return back()->with('success', __('خرجت من الدور.'));
    }

    /** Takes his turn and opens the car. */
    public function claimTurn(Request $request, Station $station)
    {
        try {
            $this->trips->claimTurn($station, $request->user());
        } catch (SeatBookingException $e) {
            return back()->withErrors(['queue' => $e->getMessage()]);
        }

        return back()->with('success', __('الدور بقى عليك. افتح العربية من كارت «افتح رحلة».'));
    }

    /** Opens a car for the captain's line. */
    public function openTrip(Request $request)
    {
        /* The car is his, registered on his account: turbo with 15 seats, regular with 14. The console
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

    /** Marks the car as departed. */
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
     * seat is on the car at once, and the counter, the seat list and the "booked / total" figure all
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
            'name.required' => __('اكتب اسم الراكب الأول.'),
            'name.max' => __('الاسم طويل أوي — ٦٠ حرف بالكتير.'),
            'seat.integer' => __('رقم المقعد لازم يبقى رقم.'),
            'seat.min' => __('أقل مقعد في العربية رقم 1.'),
            'phone.max' => __('الموبايل طويل أوي.'),
        ], [
            'name' => __('اسم الراكب'),
            'seat' => __('رقم المقعد'),
            'phone' => __('الموبايل'),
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

    /** Marks the car as arrived and closes the trip. */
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

    /** Cancels the trip and refunds its riders. */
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

    /** Marks one rider as boarded. */
    public function board(Request $request, SeatBooking $booking)
    {
        abort_unless($booking->trip?->captain_id === $request->user()->id, 403);

        $data = $request->validate(['code' => ['required', 'string', 'max:10']]);

        try {
            $this->bookings->board($booking, $data['code']);
        } catch (SeatBookingException $e) {
            return back()->withErrors(['code' => $e->getMessage()]);
        }

        return back()->with('success', __('تم تأكيد ركوب المقعد :seat.', ['seat' => \App\Support\Digits::ar((string) $booking->seat_no)]));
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

        return back()->with('success', __('تم تأكيد ركوب المقعد :seat.', ['seat' => \App\Support\Digits::ar((string) $booking->seat_no)]));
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

    /** Refuses a trip that is not this captain's. */
    private function authorizeTrip(Request $request, Trip $trip): void
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || (int) $trip->captain_id === (int) $user->id, 403);
    }
}
