<?php

namespace App\Services;

use App\Exceptions\SeatBookingException;
use App\Models\PlatformSetting;
use App\Models\SeatBooking;
use App\Models\Station;
use App\Models\StationQueueEntry;
use App\Models\Trip;
use App\Models\User;
use App\Notifications\RideEvent;
use App\Support\BookingFee;
use App\Support\Digits;
use Illuminate\Support\Facades\DB;

/**
 * Trip lifecycle and the station turn queue.
 *
 * State machine: scheduled -> boarding -> departed -> arrived, with cancelled reachable
 * from any state before arrival. Every transition is a conditional UPDATE on the current
 * status, so a stale page cannot push a trip backwards or skip a step.
 */
class TripService
{
    /** Wires the services the trip flows use. */
    public function __construct(
        private SeatBookingService $bookings,
        private EtaService $eta,
    ) {
    }

    /** Captain joins the queue at a station (idempotent: joining twice keeps one place). */
    /**
     * Join the turn queue for one line.
     *
     * The queue belongs to the destination, not to the stand: a captain loading for Port Said
     * and a captain loading for Palestine both hold their own turn at the same moment. Joining
     * again with another line moves him to that line's queue instead of creating a second entry.
     */
    public function joinQueue(Station $station, User $captain, ?int $routeId = null): StationQueueEntry
    {
        $existing = StationQueueEntry::where('station_id', $station->id)
            ->where('captain_id', $captain->id)
            ->whereIn('status', ['waiting', 'current'])
            ->first();

        if ($existing) {
            if ($routeId !== null && (int) $existing->route_id !== $routeId) {
                $existing->update(['route_id' => $routeId, 'joined_at' => now()]);
            }

            return $existing->fresh();
        }

        return StationQueueEntry::create([
            'station_id' => $station->id,
            'route_id' => $routeId,
            'captain_id' => $captain->id,
            'status' => 'waiting',
            'active_flag' => 1,
            'joined_at' => now(),
        ]);
    }

    /**
     * Where he stands in his line: 1 is the front of the queue.
     *
     * The queue is per destination, so only the captains loading for the same line are counted,
     * and a captain whose entry is already the current one is not waiting behind anybody.
     */
    public function placeInQueue(StationQueueEntry $entry): int
    {
        $ahead = StationQueueEntry::where('station_id', $entry->station_id)
            ->where('status', 'waiting')
            ->when($entry->route_id, fn ($q) => $q->where('route_id', $entry->route_id), fn ($q) => $q->whereNull('route_id'))
            ->where(function ($q) use ($entry) {
                $q->where('joined_at', '<', $entry->joined_at)
                    ->orWhere(fn ($same) => $same->where('joined_at', $entry->joined_at)->where('id', '<', $entry->id));
            })
            ->count();

        return $ahead + 1;
    }

    /** Leave the queue before being called. */
    public function leaveQueue(StationQueueEntry $entry): void
    {
        if ($entry->status === 'current') {
            return;
        }

        $entry->update(['status' => 'left', 'active_flag' => null, 'finished_at' => now()]);
    }

    /**
     * "My turn": the head of the queue claims the station.
     *
     * The station row is locked, so two captains pressing at the same instant are
     * serialised; the loser gets a clear message instead of a silent double claim.
     */
    public function claimTurn(Station $station, User $captain): StationQueueEntry
    {
        return DB::transaction(function () use ($station, $captain) {
            Station::whereKey($station->id)->lockForUpdate()->first();

            $entry = StationQueueEntry::where('station_id', $station->id)
                ->where('captain_id', $captain->id)
                ->where('status', 'waiting')
                ->first();

            if (! $entry) {
                throw new SeatBookingException(SeatBookingException::TRIP_CLOSED, 'مش في الدور. ادخل الدور الأول.');
            }

            // Only the captains loading for the same destination are in front of him.
            $current = StationQueueEntry::where('station_id', $station->id)
                ->where('route_id', $entry->route_id)
                ->where('status', 'current')
                ->exists();
            if ($current) {
                throw new SeatBookingException(SeatBookingException::ALREADY_BOOKED, 'دور تاني شغّال دلوقتي على نفس الخط.');
            }

            $head = StationQueueEntry::where('station_id', $station->id)
                ->where('route_id', $entry->route_id)
                ->where('status', 'waiting')
                ->orderBy('joined_at')
                ->orderBy('id')
                ->first();

            if (! $head || $head->id !== $entry->id) {
                throw new SeatBookingException(SeatBookingException::NOT_CANCELLABLE, 'لسه مش دورك، في كباتن قبلك.');
            }

            $claimed = StationQueueEntry::whereKey($entry->id)
                ->where('status', 'waiting')
                ->update(['status' => 'current', 'called_at' => now()]);

            if ($claimed !== 1) {
                throw new SeatBookingException(SeatBookingException::ALREADY_BOOKED, 'حد سبقك بلحظة.');
            }

            return $entry->fresh();
        });
    }

    /** Open a trip for the captain who holds the station turn. */
    public function openTrip(User $captain, Station $station, array $data): Trip
    {
        $settings = PlatformSetting::current();

        return DB::transaction(function () use ($captain, $station, $data, $settings) {
            $entry = StationQueueEntry::where('station_id', $station->id)
                ->where('captain_id', $captain->id)
                ->where('status', 'current')
                ->first();

            if (! $entry) {
                throw new SeatBookingException(SeatBookingException::NOT_CANCELLABLE, 'لازم يكون الدور عليك الأول.');
            }

            $route = \App\Models\IntercityRoute::whereKey($data['route_id'])->where('is_active', true)
                ->inGovernorate()->with(['fromStation', 'toStation'])->first();
            if (! $route || (int) $route->from_station_id !== (int) $station->id) {
                throw new SeatBookingException(SeatBookingException::TRIP_CLOSED, 'الخط مش من الموقف ده.');
            }

            /* A centres captain drives his pair, both ways: from his home stand to his partner and
               from the partner back home. A line to a third centre would leave him at a stand his
               account does not carry, so the server refuses anything outside the pair. */
            if ($captain->stationService() === 'centres' && $captain->partner_station_id
                && ! in_array((int) $route->to_station_id, [(int) $captain->home_station_id, (int) $captain->partner_station_id], true)) {
                throw new SeatBookingException(SeatBookingException::TRIP_CLOSED, 'الخط ده مش على خطك. خطك بين موقفك والموقف التاني اللي على حسابك.');
            }

            // Centres and villages are two services. A centres captain never opens a village line,
            // and a villages captain never opens a centres line.
            $service = $captain->stationService();
            if ($service !== null && $route->service() !== $service) {
                throw new SeatBookingException(
                    SeatBookingException::TRIP_CLOSED,
                    $service === 'centres'
                        ? 'الخط ده خط قرى، وده موقف مراكز. الخطوط مفصولة عن بعض.'
                        : 'الخط ده خط مراكز، وده موقف قرى. الخطوط مفصولة عن بعض.'
                );
            }

            /* The seats are the car's, not the request's: turbo 15, regular 14, straight from the
               captain's account. */
            $vehicleType = $captain->vehicleClass();
            $capacity = $captain->vehicleSeats();

            $trip = Trip::create([
                'route_id' => $route->id,
                'station_id' => $station->id,
                'captain_id' => $captain->id,
                'vehicle_type' => $vehicleType,
                'capacity' => $capacity,
                'seats_taken' => 0,
                'seat_price_egp' => $route->seat_price_egp,
                'booking_fee_egp' => BookingFee::forRoute($route, (float) $settings->intercity_booking_fee_egp),
                'status' => 'boarding',
                // The car opens when he opens it: there is no expected departure time to pick.
                'departs_at' => now(),
            ]);

            /* A centres captain's line belongs to his account: the first car he opens fixes the far
               end, so both directions of that line are his from then on and he works them from
               whichever end he is standing at. Nothing else about his account or the queue moves. */
            if ($captain->stationService() === 'centres' && ! $captain->partner_station_id) {
                $far = (int) $route->from_station_id === (int) $station->id
                    ? (int) $route->to_station_id
                    : (int) $route->from_station_id;
                $captain->forceFill(['partner_station_id' => $far])->save();
            }

            $entry->update(['status' => 'done', 'active_flag' => null, 'finished_at' => now()]);

            return $trip;
        });
    }

    /** Boarding -> departed. Only the assigned captain (or an admin) may do it. */
    /**
     * The car leaves the stand.
     *
     * "We moved" used to be one press with nothing behind it: an empty car was marked departed, the
     * console swapped to "we arrived", and the captain could not fill it any more. So an empty car is
     * refused outright, and a car that still has room asks first: the captain confirms with the
     * numbers in front of him ($confirmed), and only then does the clock start.
     */
    public function depart(Trip $trip, bool $confirmed = false): Trip
    {
        $fresh = Trip::whereKey($trip->id)->first();

        if (! $fresh || $fresh->status !== 'boarding') {
            throw new SeatBookingException(SeatBookingException::TRIP_CLOSED, 'الرحلة مش في حالة انتظار.');
        }

        if ((int) $fresh->seats_taken < 1) {
            throw new SeatBookingException(
                SeatBookingException::TRIP_CLOSED,
                'العربية لسه فاضية — مفيش راكب واحد عليها. ضيف الركاب اللي ركبوا من الموقف الأول، وبعدها سجّل التحرك.'
            );
        }

        if ((int) $fresh->seats_taken < (int) $fresh->capacity && ! $confirmed) {
            throw new SeatBookingException(
                SeatBookingException::TRIP_CLOSED,
                'العربية فيها ' . \App\Support\Digits::ar((string) $fresh->seats_taken) . ' من '
                . \App\Support\Digits::ar((string) $fresh->capacity) . ' مقعد. متأكد إنك عايز تتحرك دلوقتي؟'
            );
        }

        $updated = Trip::whereKey($trip->id)
            ->where('status', 'boarding')
            ->update(['status' => 'departed', 'departed_at' => now(), 'departs_at' => now()]);

        if ($updated !== 1) {
            throw new SeatBookingException(SeatBookingException::TRIP_CLOSED, 'الرحلة مش في حالة انتظار.');
        }

        return $trip->fresh();
    }

    /** Departed -> arrived. Closes the trip and stamps every boarded rider's card. */
    public function arrive(Trip $trip): Trip
    {
        $updated = Trip::whereKey($trip->id)
            ->where('status', 'departed')
            ->update(['status' => 'arrived', 'arrived_at' => now()]);

        if ($updated !== 1) {
            throw new SeatBookingException(SeatBookingException::TRIP_CLOSED, 'الرحلة لسه ما تحركتش.');
        }

        return $trip->fresh();
    }

    /**
     * Cancel a trip and refund every deposit (captain or platform cancellation).
     *
     * Returns the cancelled trip with how many riders were told and how much money went back,
     * so the person who cancelled sees the consequence instead of a bare "cancelled".
     *
     * @return array{trip:Trip,riders:int,refunded:float}
     */
    public function cancelTrip(Trip $trip, string $reason = 'captain_cancelled'): array
    {
        return DB::transaction(function () use ($trip, $reason) {
            $fresh = Trip::whereKey($trip->id)->lockForUpdate()->first();
            if (! $fresh || in_array($fresh->status, ['arrived', 'cancelled'], true)) {
                throw new SeatBookingException(SeatBookingException::NOT_CANCELLABLE, 'الرحلة دي مقفولة.');
            }

            $riders = 0;
            $refunded = 0.0;
            foreach ($fresh->bookings()->live()->with('user')->get() as $booking) {
                $this->bookings->cancel($booking, $reason, true);
                $after = $booking->fresh();
                $refunded += (float) $after->refunded_egp;
                $this->tellRider($after, $reason);
                $riders++;
            }

            $fresh->update(['status' => 'cancelled', 'cancelled_at' => now()]);

            return ['trip' => $fresh, 'riders' => $riders, 'refunded' => round($refunded, 2)];
        });
    }

    /**
     * Tell a rider their seat is gone because the trip itself was cancelled, and whether money
     * is coming back. The ticket alone is not enough: a rider who does not open the app before
     * the departure time has to hear it from the notification.
     */
    private function tellRider(SeatBooking $booking, string $reason): void
    {
        $user = $booking->user;
        if (! $user) {
            return;
        }

        $route = $booking->trip?->route;
        $from = $route?->fromStation?->name_ar ?? 'الموقف';
        $to = $route?->toStation?->name_ar ?? 'الوجهة';
        $refund = (float) $booking->refunded_egp;
        $byAdmin = $reason === 'admin_cancelled';

        $title = $byAdmin ? 'الرحلة اتلغت' : 'الكابتن لغى الرحلة';
        $body = $refund > 0
            ? 'رحلة ' . $from . ' ← ' . $to . ' اتلغت، واترد لك ' . Digits::ar(number_format($refund, 2)) . ' ج.م على نفس طريقة الدفع.'
            : 'رحلة ' . $from . ' ← ' . $to . ' اتلغت. مفيش مبلغ مدفوع عليك، فمفيش حاجة هتترد.';

        $titleEn = $byAdmin ? 'Trip cancelled' : 'Captain cancelled the trip';
        $bodyEn = $refund > 0
            ? 'The ' . $from . ' to ' . $to . ' trip was cancelled and ' . number_format($refund, 2) . ' EGP is being refunded.'
            : 'The ' . $from . ' to ' . $to . ' trip was cancelled. Nothing was paid, so nothing is owed.';

        $user->notify(new RideEvent('trip_cancelled', $title, $body, null, $titleEn, $bodyEn));
    }

    /**
     * Adaptive captain location write.
     *
     * A ping is stored only when it carries new information: a real move, a meaningful
     * heading change, or a forced refresh. The returned interval tells the browser how
     * long to wait before the next ping, so a phone on a parked bus stops hammering.
     *
     * @return array{saved:bool,interval:int,eta:?int}
     */
    public function updateLocation(Trip $trip, float $lat, float $lng, bool $force = false): array
    {
        $fresh = Trip::whereKey($trip->id)->first();
        if (! $fresh || ! in_array($fresh->status, ['boarding', 'departed'], true)) {
            // Trip is over: tell the client to stop sending pings altogether.
            return ['saved' => false, 'interval' => 0, 'eta' => null];
        }

        $moved = $fresh->current_lat === null ? PHP_FLOAT_MAX : RoutingService::haversineMeters(
            (float) $fresh->current_lat,
            (float) $fresh->current_lng,
            $lat,
            $lng
        );

        $age = $fresh->location_updated_at ? (int) abs(now()->diffInSeconds($fresh->location_updated_at)) : PHP_INT_MAX;
        $minSeconds = $fresh->status === 'departed' ? 15 : 30;
        $minMeters = $fresh->status === 'departed' ? 60 : 120;

        $shouldSave = $force || $fresh->current_lat === null || ($moved >= $minMeters && $age >= $minSeconds);

        if ($shouldSave) {
            Trip::whereKey($fresh->id)->update([
                'current_lat' => $lat,
                'current_lng' => $lng,
                'location_updated_at' => now(),
                'location_sequence' => DB::raw('location_sequence + 1'),
            ]);
            $fresh = $fresh->fresh();
        }

        $eta = $this->eta->toDestination($fresh);

        return [
            'saved' => $shouldSave,
            'interval' => $fresh->status === 'departed' ? 20 : 45,
            'eta' => $eta,
        ];
    }
}
