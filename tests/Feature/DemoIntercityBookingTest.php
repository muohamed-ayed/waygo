<?php

namespace Tests\Feature;

use App\Models\SeatBooking;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The intercity flow is the part of the demo that takes money-shaped steps, so it has to work on a
 * database that was only seeded. A paused line made the seeded trip a dead end on stage: the rider
 * reached the seat map and the deposit was refused. This test walks that step for real.
 */
class DemoIntercityBookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_rider_can_reach_the_deposit_step_on_a_freshly_seeded_database(): void
    {
        $this->seed();

        $rider = User::where('phone', '01000000002')->firstOrFail();
        $trip = Trip::where('status', 'boarding')
            ->whereHas('route', fn ($q) => $q->where('is_active', true))
            ->whereColumn('seats_taken', '<', 'capacity')
            ->whereDoesntHave('bookings', fn ($q) => $q->where('user_id', $rider->id))
            ->orderBy('id')
            ->firstOrFail();

        $response = $this->actingAs($rider)->post(route('intercity.book', $trip), [
            'seat_no' => 5,
            'pickup_kind' => 'station',
            'idempotency_key' => 'rehearsal-' . $trip->id,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $booking = SeatBooking::where('trip_id', $trip->id)->where('user_id', $rider->id)->latest('id')->first();
        $this->assertNotNull($booking, 'no booking was created: ' . session('error'));
        $this->assertGreaterThan(0, (float) $booking->deposit_egp, 'the deposit was not priced');
        $this->assertSame(5, (int) $booking->seat_no);
    }

    public function test_the_seeded_demo_trip_has_free_seats_and_a_near_departure(): void
    {
        $this->seed();

        $trip = Trip::whereHas('route', fn ($q) => $q->where('is_active', true))
            ->whereColumn('seats_taken', '<', 'capacity')
            ->first();

        $this->assertNotNull($trip, 'every seeded trip is full or on a paused line');
        $this->assertTrue($trip->departs_at->isFuture(), 'the seeded demo trip has already left');
        $this->assertLessThan(6 * 60, now()->diffInMinutes($trip->departs_at), 'the demo trip leaves too far out to show');
    }
}
