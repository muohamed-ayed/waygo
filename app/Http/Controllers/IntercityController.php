<?php

namespace App\Http\Controllers;

use App\Exceptions\FareOfferException;
use App\Exceptions\SeatBookingException;
use App\Models\FareOffer;
use App\Models\IntercityRoute;
use App\Models\MembershipCard;
use App\Models\PlatformSetting;
use App\Models\SeatBooking;
use App\Models\Station;
use App\Models\Trip;
use App\Services\EtaService;
use App\Services\FareNegotiationService;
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
        private FareNegotiationService $fares,
    ) {
    }

    /** Station picker: the five markaz stands plus the villages that have a stop. */
    public function index(Request $request): View
    {
        // One extra query for the "cars ready to leave" counter on every station card,
        // instead of one count query per card while the page renders.
        $stations = Station::active()
            ->withCount(['trips as bookable_trips_count' => fn ($q) => $q->bookable()])
            ->orderBy('sort_order')
            ->get();
        $centers = $stations->where('kind', 'center');
        $villages = $stations->where('kind', 'village');

        $departures = Trip::with(['route.fromStation', 'route.toStation', 'station', 'captain'])
            ->bookable()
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
            'myBookings' => $myBookings,
            'settings' => PlatformSetting::current(),
        ]);
    }

    /** One station: departing cars, prices, seats left and the line it serves. */
    public function station(Request $request, Station $station): View
    {
        abort_unless($station->is_active, 404);

        $trips = Trip::with(['route.toStation', 'captain', 'activeBookings'])
            ->where('station_id', $station->id)
            ->bookable()
            ->orderBy('departs_at')
            ->get();

        $routes = IntercityRoute::with('toStation')
            ->where('from_station_id', $station->id)
            ->where('is_active', true)
            ->get()
            ->sortBy(fn ($r) => $r->toStation?->sort_order ?? 99);

        $myBookings = SeatBooking::with(['trip.route.toStation'])
            ->where('user_id', $request->user()->id)
            ->whereHas('trip', fn ($q) => $q->where('station_id', $station->id))
            ->live()
            ->latest()
            ->get();

        return view('intercity.station', [
            'station' => $station,
            'trips' => $trips,
            'routes' => $routes,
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
        // A negotiated price, once accepted, is the price this rider sees and pays.
        $seatPrice = $this->fares->agreedPrice($trip, $request->user()) ?? (float) $trip->seat_price_egp;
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
            'band' => $this->fares->band($trip),
            'offer' => $this->fares->current($trip, $request->user()),
            'negotiationOn' => $this->fares->enabled(),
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

        // An accepted offer is the price for this rider; the fixed price applies otherwise.
        $agreed = $this->fares->agreedPrice($trip, $user);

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
                'seat_price_egp' => $agreed,
            ]);
        } catch (SeatBookingException $e) {
            return back()->withInput()->withErrors(['booking' => $e->getMessage()]);
        }

        return redirect()
            ->route('intercity.bookings')
            ->with('success', 'تم حجز المقعد ' . $booking->seat_no . ' — كود الركوب ' . $booking->boarding_code);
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
    /** Rider offers a price inside the line band; one open offer per rider per trip. */
    public function offer(Request $request, Trip $trip): RedirectResponse
    {
        $data = $request->validate(['offered_egp' => ['required', 'numeric', 'min:1', 'max:10000']]);

        try {
            $offer = $this->fares->offer($trip, $request->user(), (float) $data['offered_egp']);
        } catch (FareOfferException $e) {
            return back()->withErrors(['offered_egp' => $e->getMessage()]);
        }

        $message = $offer->status === 'accepted'
            ? 'تم الاتفاق على ' . number_format((float) $offer->final_egp, 0) . ' ج.م للرحلة دي.'
            : 'وصل عرضك للكابتن. هيرد عليك مرة واحدة بس.';

        return back()->with('success', $message);
    }

    /** Rider accepts the counter (or their own auto-accepted offer). */
    public function acceptOffer(Request $request, FareOffer $offer): RedirectResponse
    {
        abort_unless($offer->user_id === $request->user()->id, 403);

        try {
            $this->fares->accept($offer);
        } catch (FareOfferException $e) {
            return back()->withErrors(['offered_egp' => $e->getMessage()]);
        }

        return back()->with('success', 'تم تثبيت السعر. السعر ده مش هيتغير بعد الحجز.');
    }

    public function declineOffer(Request $request, FareOffer $offer): RedirectResponse
    {
        abort_unless($offer->user_id === $request->user()->id, 403);

        try {
            $this->fares->decline($offer);
        } catch (FareOfferException $e) {
            return back()->withErrors(['offered_egp' => $e->getMessage()]);
        }

        return back()->with('success', 'رفضت العرض. تقدر تحجز بالسعر الرسمي.');
    }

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
