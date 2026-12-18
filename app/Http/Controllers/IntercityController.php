<?php

namespace App\Http\Controllers;

use App\Exceptions\SeatBookingException;
use App\Models\IntercityRoute;
use App\Models\PlatformSetting;
use App\Models\PaymentTransaction;
use App\Models\SeatBooking;
use App\Models\StationTurn;
use App\Models\Station;
use App\Models\StationQueueEntry;
use App\Models\Trip;
use App\Services\EtaService;
use App\Services\RoutingService;
use App\Services\SeatBookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Rider side of the intercity microbus service: station board, seat map, booking,
 * tickets and the live ETA the rider watches while waiting on the road.
 */
class IntercityController extends Controller
{
    /** Wires the services the intercity pages use. */
    public function __construct(
        private SeatBookingService $bookings,
        private EtaService $eta,
    ) {
    }

    /**
     * One service per page. The centres board and the villages board are two separate
     * destinations with their own stations, their own lines and their own cars: a rider never
     * sees the other service's station, line or fare on the page they opened.
     */
    /** Centres or villages? One question, then the board. */
    public function choose(Request $request): View
    {
        $city = $this->boardCity($request);

        /* Paris and Farafra run a centres stand and no village service, so their riders are not
           offered a villages board that has nothing on it. */
        return view('intercity.choose', [
            'city' => $city,
            'villageStands' => Station::query()->villageBoards((string) $city)->count(),
        ]);
    }

    /** The intercity board: the stands and the cars leaving them. */
    public function index(Request $request): View|\Illuminate\Http\RedirectResponse
    {
        $service = $request->route('service') === 'villages' ? 'villages' : 'centres';

        /* A card says how many cars are waiting at that stand: one per captain with a board
           open now, not one per departure, so the number and the word agree. */
        $withCars = function ($stations) {
            return $stations->each(function (Station $station) {
                $station->setAttribute('cars_ready', $station->trips()->notDemo()->bookable()->distinct()->count('captain_id'));
            });
        };

        /* A board belongs to one town: the rider boards where he is, so the page shows his own
           city's stations only. The account city is the source; a rider without one falls back to
           the nearest station to his last known point. */
        $city = $this->boardCity($request);

        $centers = collect();
        $villageLines = collect();
        $villageCount = 0;
        if ($service === 'villages') {
            /* The village service is a stand, not a list of villages, and the stand is read from
               the lines rather than from a name: every active station in the town with an active
               line to one of the town's villages. In Kharga that is the new regional station,
               which runs the villages and the centres from one place, so the rider sees one
               stand; in Dakhla it is the two villages stands. A village with no line is not
               shown, because we have no evidence for it. */
            $stations = Station::query()
                ->villageBoards($city)
                ->orderBy('sort_order')
                ->get();

            $villageLines = IntercityRoute::with('toStation')
                ->whereIn('from_station_id', $stations->pluck('id'))
                ->where('is_active', true)
                ->whereHas('toStation', fn ($q) => $q->where('kind', 'village')->where('city', $city)
                    ->where('name_ar', 'not like', 'موقف%'))
                ->get()
                ->groupBy('from_station_id');
            $villageCount = (int) $villageLines->flatten(1)->count();
        } else {
            $centers = Station::active()->where('kind', 'center')
                ->where('city', $city)
                ->orderBy('sort_order')->get();
            $stations = collect();

            /* One centre stand in his town means there is nothing to choose: "between the centres" goes
               straight to the stand he boards from, instead of asking him to tap the only card. */
            if ($centers->count() === 1 && ! $request->boolean('all')) {
                return redirect()->route('intercity.station', ['station' => $centers->first()]);
            }
        }

        /* The cars leaving the stands this page lists, and no others: a rider in Kharga never
           sees a car that leaves from Mout or from Farafra. The line's own origin station is the
           stand the card names, so the section is read from the line. */
        $standIds = $service === 'villages' ? $stations->pluck('id') : $centers->pluck('id');
        $withCars($stations);
        $withCars($centers);
        $departures = Trip::with(['route.fromStation', 'route.toStation', 'station', 'captain'])
            ->notDemo()
            ->bookable()
            ->whereHas('route', fn ($q) => $q->whereIn('from_station_id', $standIds)->forService($service))
            ->orderBy('departs_at')
            ->limit(24)
            ->get();

        /* The running bookings are the ones on this service: a ticket for a village line is not
           a ticket for a centre line, and the rider is looking at one of the two pages. */
        $myBookings = SeatBooking::with(['trip.route.fromStation', 'trip.route.toStation'])
            ->where('user_id', $request->user()->id)
            ->live()
            ->whereHas('trip.route', fn ($q) => $q->forService($service))
            ->latest()
            ->limit(5)
            ->get();

        return view('intercity.index', [
            'service' => $service,
            'boardCity' => $city,
            'centers' => $centers,
            'villages' => $stations,
            'villageLines' => $villageLines,
            'villageCount' => $villageCount,
            'departures' => $departures,
            'myBookings' => $myBookings,
            'settings' => PlatformSetting::current(),
            /* A town with one stand for both services says so on the board it opens. A town with
               separate stands asks the rider first: centres or villages. */
            'oneStand' => $service === 'villages' ? null : Station::oneStandForBoth($city),
            'villageStands' => $service === 'villages' ? 0 : Station::query()->villageBoards($city)->count(),
        ]);
    }

    /**
     * The town whose stations the rider's board lists. His account city answers first; with no
     * city on the account, the station nearest his last known point answers; with neither, the
     * governorate's main town, which is where the seed data and the fares start.
     */
    private function boardCity(Request $request): string
    {
        $user = $request->user();
        $city = $user?->city;
        if ($city && array_key_exists($city, \App\Support\Cities::LABELS)) {
            return $city;
        }

        if ($user?->current_lat !== null && $user?->current_lng !== null) {
            $nearest = Station::whereNotNull('lat')->whereNotNull('lng')->get(['city', 'lat', 'lng'])
                ->sortBy(fn (Station $s) => RoutingService::haversineMeters(
                    (float) $user->current_lat,
                    (float) $user->current_lng,
                    (float) $s->lat,
                    (float) $s->lng
                ))
                ->first();

            if ($nearest?->city) {
                return $nearest->city;
            }
        }

        return 'El Kharga';
    }

    /**
     * He arrives and takes his turn for one departure. Joining twice keeps the same place.
     *
     * The turn is keyed on the trip, not on the destination: two riders waiting for two different
     * cars are not in one line, and each of them is first for the car he is waiting for.
     */
    public function joinTurn(Request $request, Station $station)
    {
        $data = $request->validate([
            'to_station_id' => ['required', 'integer', 'exists:stations,id'],
            'trip_id' => ['required', 'integer', 'exists:trips,id'],
        ]);

        $line = IntercityRoute::where('from_station_id', $station->id)
            ->where('to_station_id', $data['to_station_id'])
            ->where('is_active', true)
            ->first();
        abort_unless($line, 404, __('مفيش خط من الموقف ده للوجهة دي.'));

        $trip = Trip::where('id', $data['trip_id'])
            ->where('station_id', $station->id)
            ->where('route_id', $line->id)
            ->first();
        abort_unless($trip, 404, __('الرحلة دي مش من الموقف ده.'));

        $turn = StationTurn::firstOrCreate(
            [
                'trip_id' => $trip->id,
                'user_id' => $request->user()->id,
                'status' => 'waiting',
            ],
            [
                'station_id' => $station->id,
                'to_station_id' => $data['to_station_id'],
                'joined_at' => now(),
            ]
        );

        $place = $turn->position();

        return back()->with('success', $place['position'] === 1
            ? __('اتسجل دورك. انت أول واحد في الدور.')
            : __('اتسجل دورك. قدامك :n في الدور.', ['n' => \App\Support\Digits::ar((string) ($place['position'] - 1))]));
    }

    /** He changes his mind and leaves the queue. */
    public function leaveTurn(Request $request, StationTurn $turn)
    {
        abort_unless($turn->user_id === $request->user()->id, 403);
        $turn->forceFill(['status' => 'left'])->save();

        return back()->with('success', __('شيلنا دورك من الدور.'));
    }

    /** One station: departing cars, prices, seats left and the line it serves. */
    public function station(Request $request, Station $station): View
    {
        /* A station that has moved keeps its page: its trips and tickets are history. It is
           marked as moved and cannot be booked from, but it never 404s on a rider holding a ticket. */

        /* A centre station sells the centres service and a village station sells the villages
           service. A rider in one world never sees the other's line or fare, except at a station
           that runs both from one stand (the new Kharga terminal): there the page carries the
           centre destinations and the villages, because there is one stand, not two. */
        /* A GET must not write. The demo world used to advance here, so opening the board seeded
           riders and moved rides; it now advances only from the admin's explicit POST
           (admin.demo.tick), and the board reads whatever is in the table. */
        /* The card the rider tapped decides the board: a village line opens the villages list even
           when the stand that runs it also sells the centres (Kharga stand runs both). Without
           this, a village card landed on a centres page: not the page he asked for. */
        $service = match (true) {
            $request->query('service') === 'villages' => 'villages',
            $request->query('service') === 'centres' => 'centres',
            default => $station->kind === 'village' ? 'villages' : 'centres',
        };
        $servesBoth = $service === 'centres' && $station->servesVillages();

        /* Only cars a captain actually opened. The seeded demo cars are scenery for the admin
           dashboard; a rider who books one is sold a seat on a car nobody drives, and the board
           hid the real car he had just opened behind it. */
        $tripQuery = Trip::with(['route.toStation', 'captain', 'activeBookings'])
            ->where('station_id', $station->id)
            ->inGovernorate()
            ->notDemo()
            ->bookable();
        $routeQuery = IntercityRoute::with(['toStation', 'fromStation'])
            ->where('from_station_id', $station->id)
            ->where('is_active', true)
            ->inGovernorate()
            /* A centres board sells centres, and a villages board sells villages: the two lists
               used to be one list, so "between the centres" offered Ezbet Taleb and Baghdad. */
            ->when($service === 'centres', fn ($q) => $q
                ->whereHas('toStation', fn ($w) => $w->where('kind', 'center')->where('kind', '!=', 'external')))
            ->when($service === 'villages', fn ($q) => $q
                ->whereHas('toStation', fn ($w) => $w->where('kind', 'village')));
        if (! $servesBoth) {
            $tripQuery->whereHas('route', fn ($q) => $q->forService($service));
            $routeQuery->forService($service);
        }

        /* The rider picks the day from the strip at the top of the board: the board opens on the
           first day that actually has a car, so it never opens on an empty day. */
        $allTrips = (clone $tripQuery)->orderBy('departs_at')->get();
        /* Booking is for today: a rider boards a car that is loading now, so the strip is today
           only instead of a week of empty days he cannot use. */
        $days = collect([now()->startOfDay()]);
        $earliest = $allTrips->first()?->departs_at?->copy()->startOfDay();
        $day = $request->date('day')
            ?: ($earliest && $earliest->between($days->first(), $days->last()) ? $earliest : $days->first());
        $trips = $allTrips->filter(fn ($t) => $t->departs_at?->isSameDay($day))->values();
        $routes = $routeQuery->get()->sortBy(fn ($r) => $r->toStation?->sort_order ?? 99);

        /* The rider thinks in destinations, not in cars: "Kharga has a turn, Asyut has a turn".
           Each destination carries the car that is up next on it, so the board answers "where can
           I go from here, and is it leaving now" before it lists anything else. */
        $turn = StationQueueEntry::with('captain')->where('station_id', $station->id)->where('status', 'current')->first();
        $destinations = $routes->map(function (IntercityRoute $route) use ($trips, $turn) {
            $onLine = $trips->where('route_id', $route->id)->sortBy('departs_at')->values();
            $next = $onLine->firstWhere('status', 'boarding') ?: $onLine->first();

            return [
                'route' => $route,
                'to' => $route->toStation,
                'next' => $next,
                'cars' => $onLine->count(),
                'turn' => $next !== null && $turn !== null && (int) $next->captain_id === (int) $turn->captain_id,
            ];
        })->sortBy([
            fn ($a, $b) => ($b['next'] !== null) <=> ($a['next'] !== null),
            fn ($a, $b) => ($b['turn'] ? 1 : 0) <=> ($a['turn'] ? 1 : 0),
            fn ($a, $b) => ($a['next']?->departs_at?->timestamp ?? PHP_INT_MAX) <=> ($b['next']?->departs_at?->timestamp ?? PHP_INT_MAX),
        ])->values();

        $myBookings = SeatBooking::with(['trip.route.toStation'])
            ->where('user_id', $request->user()->id)
            ->whereHas('trip', fn ($q) => $q->where('station_id', $station->id))
            ->live()
            ->latest()
            ->get();

        /* His own turn per departure, with how many people are ahead of him. Arrival order only:
           joining puts him at the end, and the number drops as the people ahead are served. The
           turn is read from the database on every load, so a refresh never loses his place. */
        $myTurns = StationTurn::where('station_id', $station->id)
            ->where('user_id', $request->user()->id)
            ->where('status', 'waiting')
            ->whereNotNull('trip_id')
            ->get()
            ->keyBy('trip_id');
        $destinations = $destinations->map(function ($d) use ($station, $myTurns) {
            $mine = $d['next'] ? $myTurns->get($d['next']->id) : null;
            $d['myTurn'] = $mine;
            $d['myPlace'] = $mine ? $mine->position() : null;
            $d['queue'] = $d['next'] ? StationTurn::where('trip_id', $d['next']->id)
                ->where('status', 'waiting')
                ->count() : 0;

            return $d;
        });

        /* Every centre line that touches this stand, in both directions, including the ones with
           no published tariff yet. A rider at Kharga stand sees that Kharga-Dakhla and
           Kharga-Paris run, and that Kharga-Farafra is a line of this stand too, with the
           honest state of each instead of the line silently missing from the board. */
        $standLines = collect();
        if ($service === 'centres' && $station->kind === 'center') {
            $standLines = IntercityRoute::with(['toStation', 'fromStation'])
                ->where(function ($q) use ($station) {
                    $q->where('from_station_id', $station->id)->orWhere('to_station_id', $station->id);
                })
                ->where(function ($q) {
                    $q->whereHas('toStation', fn ($w) => $w->where('kind', 'center'))
                        ->whereHas('fromStation', fn ($w) => $w->where('kind', 'center'));
                })
                ->inGovernorate()
                ->get()
                ->map(function (IntercityRoute $route) use ($station, $trips, $allTrips) {
                    $out = (int) $route->from_station_id === (int) $station->id;
                    $partner = $out ? $route->toStation : $route->fromStation;
                    $live = $allTrips->where('route_id', $route->id)->count();
                    $price = $route->is_active && $route->seat_price_egp !== null ? (float) $route->seat_price_egp : null;

                    return [
                        'route' => $route,
                        'out' => $out,
                        'partner' => $partner,
                        'from' => $route->fromStation,
                        'to' => $route->toStation,
                        'price' => $price,
                        'cars' => $live,
                        'state' => $price === null ? 'unpriced' : ($live > 0 ? 'open' : 'no_car'),
                    ];
                })
                ->sortBy(fn ($l) => [($l['out'] ? 0 : 1), $l['partner']?->sort_order ?? 99])
                ->values();
        }

        return view('intercity.station', [
            'standLines' => $standLines,
            /* A retired stand keeps "moved": its trips and tickets are history, and a new
               booking starts from the stand that replaced it. */
            'moved' => ! $station->is_active,
            'station' => $station,
            'trips' => $trips,
            'allTrips' => $allTrips,
            'days' => $days,
            'day' => $day,
            'routes' => $routes,
            'destinations' => $destinations,
            'turnHolder' => $turn?->captain,
            'myBookings' => $myBookings,
            'settings' => PlatformSetting::current(),
        ]);
    }

    /** Seat map and pickup choice for one departure. */
    public function trip(Request $request, Trip $trip): View
    {
        $trip->load(['route.fromStation', 'route.toStation', 'station', 'captain']);

        abort_if($trip->status === 'cancelled', 404);

        // A shared-hosting install may have no cron: release this trip's stale holds now.
        $this->bookings->expireHoldsForTrip($trip);

        $settings = PlatformSetting::current();
        /* The intercity seat has one price: the published fare. Negotiation belongs to the
           on-demand ride, not to a seat between two stands, so the page carries no offer box. */
        $seatPrice = (float) $trip->seat_price_egp;
        $payable = round($seatPrice + (float) $trip->booking_fee_egp, 2);

        /* A rider may hold more than one seat on the same car: he books the second one for a
           friend. «again» is the button on his own ticket, so the seat map opens under it. */
        $again = $request->boolean('again');
        $existing = SeatBooking::where('trip_id', $trip->id)
            ->where('user_id', $request->user()->id)
            ->live()
            ->first();

        /* A seeded car is not for sale: it has no captain behind it, and its seat counter was never
           a real load. A rider who already holds a ticket on one keeps his page. */
        abort_if($trip->is_demo && ! $existing, 404);

        $stops = $trip->route?->stops() ?: [];
        $pickupPoints = array_slice($stops, 1, max(0, count($stops) - 2));

        /* The line, drawn: the geometry the captain's own map uses, plus the two ends so the map
           can be framed even on a line that was never shaped. */
        $shape = null;
        if ($trip->route?->geometry) {
            $decoded = json_decode((string) $trip->route->geometry, true);
            if (is_array($decoded) && isset($decoded['coordinates'])) {
                $shape = $decoded;
            }
        }

        return view('intercity.trip', [
            'trip' => $trip,
            'shape' => $shape,
            /* A station with no published point has no point: casting a null to float gave (0,0),
               and one end at zero framed the whole of Africa instead of the road. */
            'fromPoint' => ($trip->station && $trip->station->lat !== null && $trip->station->lng !== null)
                ? [(float) $trip->station->lat, (float) $trip->station->lng] : null,
            'toPoint' => ($trip->route?->toStation && $trip->route->toStation->lat !== null && $trip->route->toStation->lng !== null)
                ? [(float) $trip->route->toStation->lat, (float) $trip->route->toStation->lng] : null,
            'seatMap' => $this->bookings->seatMap($trip),
            'stops' => $stops,
            'pickupPoints' => $pickupPoints,
            'existing' => $existing,
            'again' => $again,
            'payable' => $payable,
            'deposit' => round($payable * ((float) $settings->intercity_deposit_pct / 100), 2),
            'settings' => $settings,
            'seatPrice' => $seatPrice,
        ]);
    }

    /** Place the booking. The seat is claimed before the deposit is taken. */
    public function book(Request $request, Trip $trip)
    {
        $user = $request->user();

        $data = $request->validate([
            'seat_no' => ['nullable', 'integer', 'min:1', 'max:20'],
            'pickup_kind' => ['required', 'in:station,route_point'],
            'pickup_label' => ['nullable', 'string', 'max:160'],
            'pickup_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'pickup_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'pickup_sequence' => ['nullable', 'integer', 'min:0', 'max:50'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
            'again' => ['nullable', 'boolean'],
            'rider_lat' => ['nullable', 'numeric'],
            'rider_lng' => ['nullable', 'numeric'],
            'pay_mode' => ['nullable', 'in:deposit,full'],
        ]);

        // A rider far from the line is a station boarder: the app decides, not the rider.
        $pickupKind = $data['pickup_kind'];
        if (isset($data['rider_lat'], $data['rider_lng']) && $trip->route) {
            $stops = $trip->route->stops();
            $nearest = $this->nearestStop($stops, (float) $data['rider_lat'], (float) $data['rider_lng']);
            $thresholdKm = (float) (PlatformSetting::current()->intercity_route_point_km ?: 1.5);
            if ($nearest && $nearest['km'] > $thresholdKm) {
                $pickupKind = 'station';
            }
        }

        /* The price comes from the trip's own record, never from the form. */
        $agreed = (float) $trip->seat_price_egp;

        /* The deposit is real money out of the wallet, so a wallet that cannot cover it does not
           get a seat held for it: nothing is claimed and nothing says "booked". The figure
           checked here is the same one the service will charge. */
        $need = $this->bookings->depositFor($trip, $user, $agreed);
        $balance = round((float) $user->wallet_balance_egp, 2);
        if ($balance < $need) {
            return back()->withInput()->withErrors(['booking' =>
__('رصيد محفظتك :balance والعربون :deposit. اشحن محفظتك الأول، وبعدها احجز المقعد.', [
                    'balance' => \App\Support\Digits::money($balance, 2),
                    'deposit' => \App\Support\Digits::money($need, 2),
                ])]);
        }

        try {
            $booking = $this->bookings->book($trip, $user, [
                'seat_price_egp' => $agreed,
                'seat_no' => $data['seat_no'] ?? null,
                'pickup_kind' => $pickupKind,
                'pickup_label' => $pickupKind === 'station'
                    ? ($trip->station?->name_ar ?? 'الموقف')
                    : ($data['pickup_label'] ?? null),
                'pickup_lat' => $pickupKind === 'station' ? $trip->station?->lat : ($data['pickup_lat'] ?? null),
                'pickup_lng' => $pickupKind === 'station' ? $trip->station?->lng : ($data['pickup_lng'] ?? null),
                'pickup_sequence' => $data['pickup_sequence'] ?? 0,
                'idempotency_key' => $data['idempotency_key'] ?? null,
                /* "Book another seat": he already holds a seat on this car and is buying a second
                   one for someone travelling with him. */
                'allow_repeat' => (bool) ($data['again'] ?? false),
                'pay_in_full' => ($data['pay_mode'] ?? 'deposit') === 'full',
                /* The seat is held here and the deposit is charged on its own screen, so the
                   money leaves the wallet exactly once and the rider sees what he pays. */
                'pay' => false,
            ]);
        } catch (SeatBookingException $e) {
            return back()->withInput()->withErrors(['booking' => $e->getMessage()]);
        }

        /* A seat booked on this car is his turn served: he leaves the line for this departure. */
        if ($trip->route) {
            StationTurn::where('user_id', $user->id)
                ->where('trip_id', $trip->id)
                ->where('status', 'waiting')
                ->update(['status' => 'served', 'served_at' => now(), 'updated_at' => now()]);
        }

        // The deposit comes first; where he boards is chosen after it is paid.
        return redirect()
            ->route('intercity.deposit', $booking)
            ->with('success', __('المقعد :seat محجوز لك. ادفع العربون عشان يتأكد. كود الركوب بيظهر بعد الدفع.', [
                'seat' => \App\Support\Digits::ar($booking->seat_no),
            ]));
    }

    /**
     * The deposit screen: what he pays, what his wallet holds, and one button.
     * Nothing is charged until he presses it.
     */
    public function deposit(Request $request, SeatBooking $booking): View
    {
        $booking = $this->ownBooking($request, $booking);
        $trip = $booking->trip()->with(['route.fromStation', 'route.toStation', 'station'])->firstOrFail();

        return view('intercity.deposit', [
            'booking' => $booking,
            'trip' => $trip,
            'deposit' => round((float) $booking->deposit_egp, 2),
            'total' => round((float) $booking->seat_price_egp + (float) $booking->fee_egp - (float) $booking->discount_egp, 2),
            'balance' => round((float) $request->user()->wallet_balance_egp, 2),
            'paid' => in_array($booking->status, ['confirmed', 'boarded'], true),
            /* The receipt is the payment row itself: the reference on it is what he shows if
               anything is ever questioned, and the same row is what the wallet moved. */
            'receipt' => $this->receiptFor($booking),
        ]);
    }

    /** Take the deposit once. A second press on a paid booking changes nothing. */
    public function payDeposit(Request $request, SeatBooking $booking)
    {
        $booking = $this->ownBooking($request, $booking);

        if (in_array($booking->status, ['confirmed', 'boarded'], true)) {
            return $request->wantsJson()
                ? response()->json(['ok' => true, 'receipt' => $this->receiptFor($booking)])
                : redirect()->route('intercity.deposit', $booking);
        }

        try {
            $this->bookings->confirm($booking);
        } catch (SeatBookingException $e) {
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['deposit' => $e->getMessage()]);
        }

        /* The page answers in JSON to its own script, so the tick, the tone and the receipt land
           in the same tap that paid: a redirect would be a fresh document, and a browser will not
           let a fresh document make a sound until the visitor touches it. */
        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'receipt' => $this->receiptFor($booking->fresh())]);
        }

        return redirect()->route('intercity.deposit', $booking);
    }

    /** What the receipt shows: the payment row, the seat and what is still owed to the captain. */
    private function receiptFor(SeatBooking $booking): array
    {
        $trip = $booking->trip()->with(['route.fromStation', 'route.toStation', 'station', 'captain'])->first();
        $paid = (float) $booking->paid_egp;
        $total = round((float) $booking->seat_price_egp + (float) $booking->fee_egp - (float) $booking->discount_egp, 2);

        $reference = PaymentTransaction::where('seat_booking_id', $booking->id)
            ->whereIn('status', ['paid'])
            ->latest('id')
            ->value('reference');

        return [
            'paid' => $paid > 0,
            'reference' => $reference ?: ('WG-' . str_pad((string) $booking->id, 6, '0', STR_PAD_LEFT)),
            'amount' => \App\Support\Digits::money($paid, 2),
            'total' => \App\Support\Digits::money($total, 2),
            'rest' => \App\Support\Digits::money(max(0, round($total - $paid, 2)), 2),
            'seat' => \App\Support\Digits::ar((string) $booking->seat_no),
            'code' => $booking->boarding_code,
            'when' => \App\Support\Dates::dateTime($booking->confirmed_at ?? $booking->created_at),
            'from' => $trip?->station?->shortLabel() ?? '—',
            'to' => $trip?->route?->toStation?->shortLabel() ?? '—',
            'captain' => $trip?->captain?->name ?? '—',
        ];
    }

    /**
     * After the deposit: board at the station, or at a point on the line.
     * The line's known stops are the reference the rider picks against.
     */
    public function pickup(Request $request, SeatBooking $booking): View
    {
        $booking = $this->ownBooking($request, $booking);
        $trip = $booking->trip()->with(['route.fromStation', 'route.toStation', 'station'])->firstOrFail();

        return view('intercity.pickup', [
            'booking' => $booking,
            'trip' => $trip,
            'stops' => $trip->route?->stops() ?: [],
            // The researched road the car actually drives. Null means nobody has shaped this
            // line yet, and then the map draws no path at all instead of a straight segment.
            'shape' => $trip->route?->geometry ? json_decode($trip->route->geometry, true) : null,
            'canChange' => $this->pickupOpen($booking, $trip),
        ]);
    }

    /** Save where he will stand. Allowed until the car leaves. */
    public function savePickup(Request $request, SeatBooking $booking)
    {
        $booking = $this->ownBooking($request, $booking);
        $trip = $booking->trip()->with(['route.fromStation', 'route.toStation', 'station'])->firstOrFail();
        abort_unless($this->pickupOpen($booking, $trip), 409, 'العربية اتحركت، مينفعش تغيّر مكان الركوب.');

        $data = $request->validate([
            'pickup_kind' => ['required', 'in:station,route_point'],
            'pickup_label' => ['nullable', 'string', 'max:160'],
            'pickup_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'pickup_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'pickup_sequence' => ['nullable', 'integer', 'min:0', 'max:50'],
        ]);

        if ($data['pickup_kind'] === 'station') {
            $booking->forceFill([
                'pickup_kind' => 'station',
                'pickup_label' => $trip->station?->name_ar ?? 'الموقف',
                'pickup_lat' => $trip->station?->lat,
                'pickup_lng' => $trip->station?->lng,
                'pickup_sequence' => 0,
            ])->save();

            return redirect()->route('intercity.bookings')->with('success', __('هتركب من الموقف. كود الركوب :code.', ['code' => $booking->boarding_code]));
        }

        if ($data['pickup_lat'] === null || $data['pickup_lng'] === null) {
            return back()->withErrors(['pickup' => __('اختار النقطة اللي هتقف فيها على الخريطة.')]);
        }

        // The car only stops on its own road, so the point is held to the line the same way the
        // map holds it: projected onto the nearest segment, and refused outright when it is too
        // far off the road to be a stop at all.
        $geometry = $trip->route?->geometry ? json_decode($trip->route->geometry, true) : null;
        $snap = \App\Support\RouteShape::project($geometry, (float) $data['pickup_lat'], (float) $data['pickup_lng']);

        if ($snap !== null) {
            if ($snap['meters'] > \App\Support\RouteShape::MAX_OFF_ROAD_METERS) {
                return back()->withErrors(['pickup' => __('النقطة دي بعيدة عن خط سير العربية. اختار نقطة على الطريق نفسه.')]);
            }

            $data['pickup_lat'] = $snap['lat'];
            $data['pickup_lng'] = $snap['lng'];
        }

        $booking->forceFill([
            'pickup_kind' => 'route_point',
            'pickup_label' => $data['pickup_label'] ?: 'نقطة على الطريق',
            'pickup_lat' => $data['pickup_lat'],
            'pickup_lng' => $data['pickup_lng'],
            'pickup_sequence' => $data['pickup_sequence'] ?? 0,
        ])->save();

        return redirect()->route('intercity.bookings')->with('success', __('اتسجل مكان وقوفك على الطريق. الكابتن هيشوفه على الخريطة.'));
    }

    /** Refuses a booking that is not this rider's. */
    private function ownBooking(Request $request, SeatBooking $booking): SeatBooking
    {
        abort_unless((int) $booking->user_id === (int) $request->user()->id, 403);

        return $booking;
    }

    /** A rider may set or change the boarding point while the car is still at the station. */
    private function pickupOpen(SeatBooking $booking, Trip $trip): bool
    {
        return in_array($booking->status, ['confirmed', 'boarded'], true)
            && in_array($trip->status, ['scheduled', 'boarding'], true);
    }

    /** The rider's tickets, with the boarding code and the live ETA. */
    public function bookings(Request $request): View
    {
        $bookings = SeatBooking::with(['trip.route.fromStation', 'trip.route.toStation', 'trip.station', 'trip.captain'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->limit(50)
            ->get();

        return view('intercity.bookings', [
            'bookings' => $bookings,
            'settings' => PlatformSetting::current(),
        ]);
    }

    /** Cancels the rider's booking and releases the seat. */
    public function cancel(Request $request, SeatBooking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id, 403);

        $paid = (float) $booking->paid_egp;

        try {
            $this->bookings->cancel($booking, 'rider_cancelled', false);
        } catch (SeatBookingException $e) {
            // Two tabs, one booking: the second cancel is not an error the rider caused by mistake.
            $message = $booking->fresh()?->status === 'cancelled'
                ? 'الحجز ده ملغي بالفعل، والمقعد اتحرر.'
                : $e->getMessage();

            return back()->withErrors(['booking' => $message]);
        }

        // Cash only changes hands at boarding, so before that there is nothing to keep or refund.
        // Saying the deposit is not refunded told a rider he had lost money he never paid.
        return back()->with('success', $paid > 0
            ? 'تم إلغاء الحجز وتحرير المقعد. المبلغ اللي اتدفع مش بيرجع حسب قواعد الإلغاء.'
            : 'تم إلغاء الحجز وتحرير المقعد. مفيش مبلغ مدفوع، فمفيش استرداد.');
    }

    /** Polled by the ticket page: status, ETA and the alert the rider should see. */
    public function eta(Request $request, SeatBooking $booking): JsonResponse
    {
        abort_unless($booking->user_id === $request->user()->id, 403);

        $trip = $booking->trip;
        $minutes = $this->eta->forBooking($trip, $booking);
        $arrived = $this->eta->isAtPoint($trip, $booking);

        $message = match (true) {
            $booking->status === 'cancelled' => 'الحجز ملغي.',
            $booking->status === 'boarded' => 'تم الركوب، رحلة سعيدة.',
            $trip->status === 'cancelled' => (float) $booking->refunded_egp > 0
                ? 'الرحلة اتلغت، واتسجل استرداد ' . \App\Support\Digits::ar(number_format((float) $booking->refunded_egp, 2)) . ' ج.م.'
                : 'الرحلة اتلغت، ومفيش مبلغ مدفوع.',
            $trip->status === 'arrived' => 'الرحلة وصلت.',
            $trip->status === 'departed' && $arrived => 'الكابتن وصل نقطتك، اركب الآن.',
            $trip->status === 'departed' => 'الكابتن في الطريق، باقي ' . $minutes . ' دقيقة تقريبًا.',
            $trip->seatsLeft() <= 1 => 'العربية على وشك التحرك، فاضل ' . \App\Support\Digits::ar($trip->seatsLeft()) . ' مقعد.',
            $trip->seatsLeft() <= 2 => 'فاضل ' . \App\Support\Digits::ar($trip->seatsLeft()) . ' مقعد، العربية هتتحرك قريب.',
            default => 'الحجز مؤكد، العربية لسه في الموقف.',
        };

        return response()->json([
            'booking' => ['id' => $booking->id, 'seat' => $booking->seat_no, 'status' => $booking->status],
            'trip' => [
                'id' => $trip->id,
                'status' => $trip->status,
                'seats_left' => $trip->seatsLeft(),
                /* Where the car is right now, so the rider's map moves with it instead of
                   reloading the page to find out. */
                'lat' => $trip->current_lat !== null ? (float) $trip->current_lat : null,
                'lng' => $trip->current_lng !== null ? (float) $trip->current_lng : null,
                'moved_at' => $trip->location_updated_at?->toIso8601String(),
            ],
            'eta_minutes' => $minutes,
            'arrived' => $arrived,
            'message' => $message,
        ]);
    }

    /** Distance from a rider to the closest point on the line. */
    private function nearestStop(array $stops, float $lat, float $lng): ?array
    {
        $best = null;
        foreach ($stops as $index => $stop) {
            $km = RoutingService::haversineMeters($lat, $lng, (float) $stop['lat'], (float) $stop['lng']) / 1000;
            if ($best === null || $km < $best['km']) {
                $best = ['km' => $km, 'index' => $index, 'stop' => $stop];
            }
        }

        return $best;
    }
}
