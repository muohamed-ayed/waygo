<?php

namespace Tests\Feature;

use App\Models\IntercityRoute;
use App\Models\SeatBooking;
use App\Models\Station;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The rider pays first and decides where he boards afterwards: at the station, or on a point
 * of the line. The point is what the captain sees, so it has to survive the round trip.
 */
class IntercityBoardingChoiceTest extends TestCase
{
    use RefreshDatabase;

    private Trip $trip;
    private User $rider;

    protected function setUp(): void
    {
        parent::setUp();

        $from = Station::create(['slug' => 'mut', 'name_ar' => 'موقف موط', 'name_en' => 'Mut', 'city' => 'Dakhla', 'kind' => 'center', 'lat' => 25.4897, 'lng' => 28.9795, 'is_active' => true, 'sort_order' => 1]);
        $to = Station::create(['slug' => 'kharga', 'name_ar' => 'موقف الخارجة', 'name_en' => 'Kharga', 'city' => 'El Kharga', 'kind' => 'center', 'lat' => 25.4390, 'lng' => 30.5580, 'is_active' => true, 'sort_order' => 2]);

        $route = IntercityRoute::create([
            'from_station_id' => $from->id, 'to_station_id' => $to->id,
            'official_fare_egp' => 100, 'seat_price_egp' => 100, 'duration_minutes' => 180, 'is_active' => true,
            'waypoints' => [['name' => 'بلاط', 'lat' => 25.56, 'lng' => 29.26, 'minutes' => 90]],
        ]);

        $this->trip = Trip::create([
            'route_id' => $route->id, 'station_id' => $from->id, 'vehicle_type' => 'regular',
            'capacity' => 14, 'seats_taken' => 0, 'seat_price_egp' => 100, 'booking_fee_egp' => 15,
            'status' => 'boarding', 'departs_at' => now()->addHour(),
        ]);

        $this->rider = User::factory()->create(['role' => 'passenger', 'city' => 'Dakhla', 'phone' => '01000000031']);
    }

    private function book(string $payMode = 'deposit'): SeatBooking
    {
        $this->actingAs($this->rider)->post(route('intercity.book', $this->trip), [
            'seat_no' => 4, 'pickup_kind' => 'station', 'pay_mode' => $payMode, 'idempotency_key' => 'k-' . $payMode,
        ])->assertRedirect();

        return SeatBooking::where('user_id', $this->rider->id)->firstOrFail();
    }

    public function test_the_deposit_is_half_the_seat(): void
    {
        $deposit = $this->book('deposit');
        $this->assertSame('confirmed', $deposit->status);
        $this->assertEquals(57.5, (float) $deposit->paid_egp, 'the deposit is half of 115');
    }

    public function test_pay_in_full_settles_the_whole_seat(): void
    {
        $other = User::factory()->create(['role' => 'passenger', 'city' => 'Dakhla', 'phone' => '01000000034']);

        $this->actingAs($other)->post(route('intercity.book', $this->trip), [
            'seat_no' => 5, 'pickup_kind' => 'station', 'pay_mode' => 'full', 'idempotency_key' => 'k-full',
        ])->assertRedirect();

        $full = SeatBooking::where('user_id', $other->id)->firstOrFail();
        $this->assertEquals(115.0, (float) $full->paid_egp, 'paying in full settles the seat and the fee');
    }

    public function test_the_boarding_step_opens_after_the_deposit_and_saves_a_route_point(): void
    {
        $booking = $this->book();

        $this->actingAs($this->rider)->get(route('intercity.pickup', $booking))
            ->assertOk()->assertSee('هتركب منين');

        $this->actingAs($this->rider)->post(route('intercity.pickup.save', $booking), [
            'pickup_kind' => 'route_point',
            'pickup_lat' => 25.56, 'pickup_lng' => 29.26,
            'pickup_sequence' => 1, 'pickup_label' => 'على الطريق قريب من بلاط',
        ])->assertRedirect(route('intercity.bookings'));

        $fresh = $booking->fresh();
        $this->assertSame('route_point', $fresh->pickup_kind);
        $this->assertSame('على الطريق قريب من بلاط', $fresh->pickup_label);
        $this->assertEquals(25.56, (float) $fresh->pickup_lat);
    }

    public function test_the_station_choice_puts_the_pickup_back_on_the_station(): void
    {
        $booking = $this->book();

        $this->actingAs($this->rider)->post(route('intercity.pickup.save', $booking), ['pickup_kind' => 'station'])
            ->assertRedirect(route('intercity.bookings'));

        $fresh = $booking->fresh();
        $this->assertSame('station', $fresh->pickup_kind);
        $this->assertSame('موقف موط', $fresh->pickup_label);
        $this->assertEquals(25.4897, (float) $fresh->pickup_lat);
    }

    public function test_another_rider_cannot_change_someone_elses_boarding_point(): void
    {
        $booking = $this->book();
        $other = User::factory()->create(['role' => 'passenger', 'city' => 'Dakhla', 'phone' => '01000000033']);

        $this->actingAs($other)->get(route('intercity.pickup', $booking))->assertForbidden();
        $this->actingAs($other)->post(route('intercity.pickup.save', $booking), ['pickup_kind' => 'station'])->assertForbidden();
    }
}
