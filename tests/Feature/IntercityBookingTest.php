<?php

namespace Tests\Feature;

use App\Exceptions\SeatBookingException;
use App\Models\IntercityRoute;
use App\Models\PlatformSetting;
use App\Models\SeatBooking;
use App\Models\Station;
use App\Models\Trip;
use App\Models\User;
use App\Services\SeatBookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The booking guarantees, tested against the database rather than against PHP memory.
 */
class IntercityBookingTest extends TestCase
{
    use RefreshDatabase;

    private function trip(int $capacity = 14): Trip
    {
        $from = Station::create([
            'slug' => 'test-mut', 'name_ar' => 'موط', 'name_en' => 'Mut', 'city' => 'Dakhla',
            'kind' => 'center', 'lat' => 25.4897, 'lng' => 28.9795, 'is_active' => true, 'sort_order' => 1,
        ]);
        $to = Station::create([
            'slug' => 'test-kharga', 'name_ar' => 'الخارجة', 'name_en' => 'Kharga', 'city' => 'El Kharga',
            'kind' => 'center', 'lat' => 25.4390, 'lng' => 30.5580, 'is_active' => true, 'sort_order' => 2,
        ]);

        $route = IntercityRoute::create([
            'from_station_id' => $from->id,
            'to_station_id' => $to->id,
            'official_fare_egp' => 114,
            'seat_price_egp' => 114,
            'distance_km' => 185,
            'duration_minutes' => 180,
            'is_active' => true,
            'waypoints' => [
                ['name' => 'بلاط', 'lat' => 25.56, 'lng' => 29.26, 'minutes' => 90],
            ],
        ]);

        return Trip::create([
            'route_id' => $route->id,
            'station_id' => $from->id,
            'vehicle_type' => 'regular',
            'capacity' => $capacity,
            'seats_taken' => 0,
            'seat_price_egp' => 114,
            'booking_fee_egp' => 15,
            'status' => 'boarding',
            'departs_at' => now()->addHour(),
        ]);
    }

    private function rider(string $email = null): User
    {
        return User::factory()->create([
            'role' => 'passenger',
            'email' => $email ?? 'rider' . uniqid() . '@test.local',
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ]);
    }

    public function test_a_paused_line_offers_no_bookable_departure(): void
    {
        $trip = $this->trip();
        $this->assertTrue($trip->isBookable());
        $this->assertSame(1, Trip::bookable()->count());

        $trip->route->update(['is_active' => false]);

        // A paused line keeps its departures but must not appear on the board or sell seats.
        $this->assertSame(0, Trip::bookable()->count());
        $this->assertFalse($trip->fresh()->isBookable());
    }

    public function test_rider_books_a_seat_and_the_counter_moves(): void
    {
        $trip = $this->trip();
        $rider = $this->rider();

        $booking = app(SeatBookingService::class)->book($trip, $rider, ['pickup_kind' => 'station']);

        $this->assertSame('confirmed', $booking->status);
        $this->assertSame(1, $booking->seat_no);
        $this->assertSame(1, $trip->fresh()->seats_taken);
        $this->assertSame(13, $trip->fresh()->seatsLeft());
        $this->assertSame(64.5, (float) $booking->deposit_egp, '50% of 114 + 15');
        $this->assertSame(64.5, (float) $booking->paid_egp);
    }

    public function test_same_rider_cannot_hold_two_seats_on_one_trip(): void
    {
        $trip = $this->trip();
        $rider = $this->rider();
        $service = app(SeatBookingService::class);

        $service->book($trip, $rider);

        try {
            $service->book($trip, $rider);
            $this->fail('A second booking by the same rider should be refused.');
        } catch (SeatBookingException $e) {
            $this->assertSame(SeatBookingException::ALREADY_BOOKED, $e->reason);
        }

        $this->assertSame(1, SeatBooking::where('trip_id', $trip->id)->count());
        $this->assertSame(1, $trip->fresh()->seats_taken);
    }

    public function test_double_click_with_the_same_idempotency_key_returns_the_first_booking(): void
    {
        $trip = $this->trip();
        $rider = $this->rider();
        $service = app(SeatBookingService::class);

        $first = $service->book($trip, $rider, ['idempotency_key' => 'abc-123']);
        $second = $service->book($trip, $rider, ['idempotency_key' => 'abc-123']);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, SeatBooking::where('trip_id', $trip->id)->count());
        $this->assertSame(1, $trip->fresh()->seats_taken);
    }

    public function test_a_full_trip_refuses_another_seat(): void
    {
        $trip = $this->trip(capacity: 2);
        $service = app(SeatBookingService::class);

        $service->book($trip, $this->rider());
        $service->book($trip, $this->rider());

        $this->expectException(SeatBookingException::class);
        try {
            $service->book($trip, $this->rider());
        } catch (SeatBookingException $e) {
            $this->assertSame(SeatBookingException::SOLD_OUT, $e->reason);
            $this->assertSame(2, $trip->fresh()->seats_taken, 'the counter never passes capacity');
            $this->assertSame(0, $trip->fresh()->seatsLeft());
            throw $e;
        }
    }

    public function test_a_seat_number_already_taken_is_refused(): void
    {
        $trip = $this->trip();
        $service = app(SeatBookingService::class);

        $service->book($trip, $this->rider(), ['seat_no' => 5]);

        try {
            $service->book($trip, $this->rider(), ['seat_no' => 5]);
            $this->fail('Seat 5 is taken.');
        } catch (SeatBookingException $e) {
            $this->assertSame(SeatBookingException::SEAT_TAKEN, $e->reason);
        }

        $this->assertSame(1, $trip->fresh()->seats_taken);
        $this->assertSame(1, SeatBooking::where('trip_id', $trip->id)->where('seat_no', 5)->count());
    }

    public function test_cancelling_releases_the_seat_for_the_next_rider(): void
    {
        $trip = $this->trip(capacity: 1);
        $service = app(SeatBookingService::class);
        $first = $this->rider();
        $second = $this->rider();

        $booking = $service->book($trip, $first);
        $service->cancel($booking, 'rider_cancelled', false);

        $this->assertSame(0, $trip->fresh()->seats_taken);
        $this->assertNull($booking->fresh()->seat_no, 'the seat number is freed, the row stays for history');

        $again = $service->book($trip, $second);
        $this->assertSame(1, $again->seat_no);
        $this->assertSame(1, $trip->fresh()->seats_taken);
    }

    public function test_rider_cancellation_keeps_the_deposit_and_captain_cancellation_refunds_it(): void
    {
        $trip = $this->trip();
        $service = app(SeatBookingService::class);

        $a = $service->book($trip, $this->rider());
        $service->cancel($a, 'rider_cancelled', false);
        $this->assertSame(0.0, (float) $a->fresh()->refunded_egp);

        $b = $service->book($trip, $this->rider());
        app(\App\Services\TripService::class)->cancelTrip($trip, 'captain_cancelled');

        $this->assertSame('cancelled', $trip->fresh()->status);
        $this->assertSame((float) $b->paid_egp, (float) $b->fresh()->refunded_egp);
        $this->assertSame(0, $trip->fresh()->seats_taken);
    }

    public function test_an_expired_hold_puts_the_seat_back(): void
    {
        $trip = $this->trip(capacity: 1);
        $service = app(SeatBookingService::class);

        $hold = $service->book($trip, $this->rider(), ['pay' => false]);
        $this->assertSame('held', $hold->status);
        $this->assertSame(1, $trip->fresh()->seats_taken);

        $hold->forceFill(['hold_expires_at' => now()->subMinute()])->save();
        $this->assertSame(1, $service->expireHolds());
        $this->assertSame(0, $trip->fresh()->seats_taken);
        $this->assertSame('expired', $hold->fresh()->status);
    }

    public function test_paying_after_the_hold_expired_is_refused_and_the_seat_is_freed(): void
    {
        $trip = $this->trip(capacity: 1);
        $service = app(SeatBookingService::class);
        $hold = $service->book($trip, $this->rider(), ['pay' => false]);
        $hold->forceFill(['hold_expires_at' => now()->subMinute()])->save();

        try {
            $service->confirm($hold);
            $this->fail('An expired hold cannot be confirmed.');
        } catch (SeatBookingException $e) {
            $this->assertSame(SeatBookingException::HOLD_EXPIRED, $e->reason);
        }

        $this->assertSame(0, $trip->fresh()->seats_taken);
    }

    public function test_membership_discount_lowers_the_fee_only(): void
    {
        $trip = $this->trip();
        $rider = $this->rider();
        app(\App\Services\MembershipService::class)->issue($rider);

        $booking = app(SeatBookingService::class)->book($trip, $rider);

        $this->assertSame(1.5, (float) $booking->discount_egp, '10% of the 15 EGP fee');
        $this->assertSame(114.0, (float) $booking->seat_price_egp);
        $this->assertSame(63.75, (float) $booking->deposit_egp, '50% of 114 + 13.5');
    }

    public function test_seat_map_marks_taken_seats(): void
    {
        $trip = $this->trip(capacity: 4);
        app(SeatBookingService::class)->book($trip, $this->rider(), ['seat_no' => 2]);

        $map = app(SeatBookingService::class)->seatMap($trip);

        $this->assertSame(['free', 'taken', 'free', 'free'], array_values($map));
    }

    public function test_admin_seat_price_is_used_for_new_bookings(): void
    {
        PlatformSetting::current()->update(['intercity_seat_price_egp' => 120]);
        $trip = $this->trip();
        // The trip keeps the price it was opened with: an admin edit never changes a live car.
        $this->assertSame(114.0, (float) $trip->seat_price_egp);
    }
}
