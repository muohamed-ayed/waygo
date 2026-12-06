<?php

namespace App\Http\Controllers;

use App\Exceptions\SeatBookingException;
use App\Models\IntercityRoute;
use App\Models\MembershipCard;
use App\Models\PlatformSetting;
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
    public function __construct(
        private SeatBookingService $bookings,
        private EtaService $eta,
    ) {
    }

    /** Station picker: the five markaz stands plus the villages that have a stop. */
    public function index(Request $request): View
    {
        // One extra query for the "cars ready to leave" counter on every station card,
        // instead of one count query per card while the page renders.
        $count = ['trips as bookable_trips_count' => fn ($q) => $q->bookable()];

        $centers = Station::active()->where('kind', 'center')->withCount($count)->orderBy('sort_order')->get();

        /* Every village in the governorate, not only the ones with a car: 119 names, 26 of them
           with a published point. The list is the point of the page; a village with no point
           says so instead of disappearing. */
        // باريس and الفرافرة have a centres station only: no village station, no village line,
        // and they never appear in a villages board or count.
        $villages = Station::where('kind', 'village')->whereNotIn('city', ['Paris', 'Farafra'])->withCount($count)->orderBy('name_ar')->get();

        /* Each service lists its own cars: a village line never appears in the centres list. */
        $departures = Trip::with(['route.fromStation', 'route.toStation', 'station', 'captain'])
            ->bookable()
            ->whereHas('station', fn ($q) => $q->where('kind', '!=', 'village'))
            ->whereHas('route', fn ($q) => $q->forService('centres'))
            ->orderBy('departs_at')
            ->limit(24)
            ->get();

        $villageDepartures = Trip::with(['route.fromStation', 'route.toStation', 'station', 'captain'])
            ->bookable()
            ->whereHas('station', fn ($q) => $q->where('kind', 'village'))
            ->whereHas('route', fn ($q) => $q->forService('villages'))
            ->orderBy('departs_at')
            ->limit(24)
            ->get();

        $myBookings = SeatBooking::with(['trip.route.fromStation', 'trip.route.toStation'])
            ->where('user_id', $request->user()->id)
            ->live()
            ->latest()
            ->limit(5)
            ->get();

        return view('intercity.index', [
            'centers' => $centers,
            'villages' => $villages,
            'departures' => $departures,
            'villageDepartures' => $villageDepartures,
            'myBookings' => $myBookings,
            'settings' => PlatformSetting::current(),
        ]);
    }

    /** He arrives and takes his turn for one destination. Joining twice keeps the same place. */
    public function joinTurn(Request $request, Station $station)
    {
        $data = $request->validate(['to_station_id' => ['required', 'integer', 'exists:stations,id']]);

        $line = IntercityRoute::where('from_station_id', $station->id)
            ->where('to_station_id', $data['to_station_id'])
            ->where('is_active', true)
            ->first();
        abort_unless($line, 404, __('مفيش خط من الموقف ده للوجهة دي.'));

        $turn = StationTurn::firstOrCreate(
            [
                'station_id' => $station->id,
                'to_station_id' => $data['to_station_id'],
                'user_id' => $request->user()->id,
                'status' => 'waiting',
            ],
            ['joined_at' => now()]
        );

        $place = $turn->position();

        return back()->with('success', $place['position'] === 1
            ? __('اتسجل دورك. انت أول واحد في الدور.')
            : __('اتسجل دورك. قدامك :n في الدور.', ['n' => $place['position'] - 1]));
    }

    /** He changes his mind and leaves the queue. */
    public function leaveTurn(Request $request, StationTurn $turn)
    {
        abort_unless($turn->user_id === $request->user()->id, 403);
        $turn->forceFill(['status' => 'left'])->save();

        return back()->with('success', __('شيلنا دورك من الطابور.'));
    }

    /** One station: departing cars, prices, seats left and the line it serves. */
    public function station(Request $request, Station $station): View
    {
        /* A station that has moved keeps its page: its trips and tickets are history. It is
           marked as moved and cannot be booked from, but it never 404s on a rider holding a ticket. */

        /* A centre station sells the centres service and a village station sells the villages
           service. A rider in one world never sees the other's line or fare. */
        $service = $station->kind === 'village' ? 'villages' : 'centres';

        $trips = Trip::with(['route.toStation', 'captain', 'activeBookings'])
            ->where('station_id', $station->id)
            ->bookable()
            ->whereHas('route', fn ($q) => $q->forService($service))
            ->orderBy('departs_at')
            ->get();

        $routes = IntercityRoute::with('toStation')
            ->where('from_station_id', $station->id)
            ->where('is_active', true)
            ->forService($service)
            ->get()
            ->sortBy(fn ($r) => $r->toStation?->sort_order ?? 99);

        /* The rider thinks in destinations, not in cars: "الخارجة has a turn, أسيوط has a turn".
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

        /* His own turn per destination, with how many people are ahead of him. Arrival order
           only: joining puts him at the end, and the number drops as people ahead are served. */
        $myTurns = StationTurn::where('station_id', $station->id)
            ->where('user_id', $request->user()->id)
            ->where('status', 'waiting')
            ->get()
            ->keyBy('to_station_id');
        $destinations = $destinations->map(function ($d) use ($station, $myTurns) {
            $mine = $d['to'] ? $myTurns->get($d['to']->id) : null;
            $d['myTurn'] = $mine;
            $d['myPlace'] = $mine ? $mine->position() : null;
            $d['queue'] = $d['to'] ? StationTurn::where('station_id', $station->id)
                ->where('to_station_id', $d['to']->id)
                ->where('status', 'waiting')
                ->count() : 0;

            return $d;
        });

        return view('intercity.station', [
            'moved' => ! $station->is_active,
            'station' => $station,
            'trips' => $trips,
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
        $card = MembershipCard::where('user_id', $request->user()->id)->first();
        $member = $card && $card->isActive() ? $card : null;
        $discount = $member ? round((float) $trip->booking_fee_egp * ((float) $member->discount_pct / 100), 2) : 0.0;
        // Between centers and villages the fare is fixed: no bargaining, the seat price is the seat price.
        $seatPrice = (float) $trip->seat_price_egp;
        $payable = round($seatPrice + (float) $trip->booking_fee_egp - $discount, 2);

        $existing = SeatBooking::where('trip_id', $trip->id)
            ->where('user_id', $request->user()->id)
            ->live()
            ->first();

        $stops = $trip->route?->stops() ?: [];
        $pickupPoints = array_slice($stops, 1, max(0, count($stops) - 2));

        return view('intercity.trip', [
            'trip' => $trip,
            'seatMap' => $this->bookings->seatMap($trip),
            'stops' => $stops,
            'pickupPoints' => $pickupPoints,
            'existing' => $existing,
            'member' => $member,
            'discount' => $discount,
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

        try {
            $booking = $this->bookings->book($trip, $user, [
                'seat_no' => $data['seat_no'] ?? null,
                'pickup_kind' => $pickupKind,
                'pickup_label' => $pickupKind === 'station'
                    ? ($trip->station?->name_ar ?? 'الموقف')
                    : ($data['pickup_label'] ?? null),
                'pickup_lat' => $pickupKind === 'station' ? $trip->station?->lat : ($data['pickup_lat'] ?? null),
                'pickup_lng' => $pickupKind === 'station' ? $trip->station?->lng : ($data['pickup_lng'] ?? null),
                'pickup_sequence' => $data['pickup_sequence'] ?? 0,
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'pay_in_full' => ($data['pay_mode'] ?? 'deposit') === 'full',
            ]);
        } catch (SeatBookingException $e) {
            return back()->withInput()->withErrors(['booking' => $e->getMessage()]);
        }

        /* A seat booked on this line is his turn served: he leaves the queue for that destination. */
        if ($trip->route) {
            StationTurn::where('user_id', $user->id)
                ->where('station_id', $trip->route->from_station_id)
                ->where('to_station_id', $trip->route->to_station_id)
                ->where('status', 'waiting')
                ->update(['status' => 'served', 'served_at' => now(), 'updated_at' => now()]);
        }

        // The deposit comes first; where he boards is chosen after it is paid.
        return redirect()
            ->route('intercity.pickup', $booking)
            ->with('success', 'تم حجز المقعد ' . $booking->seat_no . ' — كود الركوب ' . $booking->boarding_code);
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

            return redirect()->route('intercity.bookings')->with('success', 'هتركب من الموقف. كود الركوب ' . $booking->boarding_code . '.');
        }

        if ($data['pickup_lat'] === null || $data['pickup_lng'] === null) {
            return back()->withErrors(['pickup' => 'اختار النقطة اللي هتقف فيها على الخريطة.']);
        }

        $booking->forceFill([
            'pickup_kind' => 'route_point',
            'pickup_label' => $data['pickup_label'] ?: 'نقطة على الطريق',
            'pickup_lat' => $data['pickup_lat'],
            'pickup_lng' => $data['pickup_lng'],
            'pickup_sequence' => $data['pickup_sequence'] ?? 0,
        ])->save();

        return redirect()->route('intercity.bookings')->with('success', 'اتسجل مكان وقوفك على الطريق. الكابتن هيشوفه على الخريطة.');
    }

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

    public function cancel(Request $request, SeatBooking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id, 403);

        try {
            $this->bookings->cancel($booking, 'rider_cancelled', false);
        } catch (SeatBookingException $e) {
            // Two tabs, one booking: the second cancel is not an error the rider caused by mistake.
            $message = $booking->fresh()?->status === 'cancelled'
                ? 'الحجز ده ملغي بالفعل، والمقعد اتحرر.'
                : $e->getMessage();

            return back()->withErrors(['booking' => $message]);
        }

        return back()->with('success', 'تم إلغاء الحجز وتحرير المقعد. العربون غير مسترد حسب قواعد الإلغاء.');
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
            $trip->status === 'cancelled' => 'الرحلة اتلغت، العربون اترد.',
            $trip->status === 'arrived' => 'الرحلة وصلت.',
            $trip->status === 'departed' && $arrived => 'الكابتن وصل نقطتك، اركب الآن.',
            $trip->status === 'departed' => 'الكابتن في الطريق، باقي ' . $minutes . ' دقيقة تقريبًا.',
            $trip->seatsLeft() <= 1 => 'العربية على وشك التحرك، فاضل ' . $trip->seatsLeft() . ' مقعد.',
            $trip->seatsLeft() <= 2 => 'فاضل ' . $trip->seatsLeft() . ' مقعد، العربية هتتحرك قريب.',
            default => 'الحجز مؤكد، العربية لسه في الموقف.',
        };

        return response()->json([
            'booking' => ['id' => $booking->id, 'seat' => $booking->seat_no, 'status' => $booking->status],
            'trip' => ['id' => $trip->id, 'status' => $trip->status, 'seats_left' => $trip->seatsLeft()],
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
