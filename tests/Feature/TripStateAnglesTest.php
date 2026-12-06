<?php

namespace Tests\Feature;

use App\Models\IntercityRoute;
use App\Models\SeatBooking;
use App\Models\Station;
use App\Models\Trip;
use App\Models\User;
use App\Services\AssistantService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Three states a rider can hit without doing anything wrong: the captain has pulled out,
 * the same booking is cancelled from a second tab, and the rider asks the assistant about
 * a trip that is full, gone or cancelled.
 */
class TripStateAnglesTest extends TestCase
{
    use RefreshDatabase;

    private Station $from;
    private Station $to;
    private Trip $trip;

    protected function setUp(): void
    {
        parent::setUp();

        $this->from = Station::create(['slug' => 'mut', 'name_ar' => 'موقف موط', 'name_en' => 'Mut', 'city' => 'Dakhla', 'kind' => 'center', 'lat' => 25.4897, 'lng' => 28.9795, 'is_active' => true, 'sort_order' => 1]);
        $this->to = Station::create(['slug' => 'kharga', 'name_ar' => 'موقف الخارجة', 'name_en' => 'Kharga', 'city' => 'El Kharga', 'kind' => 'center', 'lat' => 25.4390, 'lng' => 30.5580, 'is_active' => true, 'sort_order' => 2]);

        $route = IntercityRoute::create([
            'from_station_id' => $this->from->id, 'to_station_id' => $this->to->id,
            'official_fare_egp' => 114, 'seat_price_egp' => 114, 'duration_minutes' => 180, 'is_active' => true,
        ]);

        $this->trip = Trip::create([
            'route_id' => $route->id, 'station_id' => $this->from->id, 'vehicle_type' => 'regular',
            'capacity' => 14, 'seats_taken' => 0, 'seat_price_egp' => 114, 'booking_fee_egp' => 15,
            'status' => 'boarding', 'departs_at' => now()->addHour(),
        ]);
    }

    private function rider(): User
    {
        return User::factory()->create(['role' => 'passenger', 'city' => 'El Kharga']);
    }

    private function book(User $rider, int $seat = 4): SeatBooking
    {
        $this->actingAs($rider)->post(route('intercity.book', $this->trip), [
            'seat_no' => $seat, 'pickup_kind' => 'station', 'idempotency_key' => 'k-'.$seat,
        ])->assertRedirect(); // the flow continues to the boarding step now that the deposit is paid

        return SeatBooking::where('user_id', $rider->id)->firstOrFail();
    }

    public function test_a_departed_trip_does_not_offer_the_booking_form(): void
    {
        $rider = $this->rider();
        $this->trip->update(['status' => 'departed', 'departed_at' => now(), 'departs_at' => now()]);

        $this->actingAs($rider)->get(route('intercity.trip', $this->trip))
            ->assertOk()
            ->assertSee('الرحلة اتحركت')
            ->assertDontSee('اختار مقعدك');
    }

    public function test_a_seat_cannot_be_booked_after_the_captain_leaves(): void
    {
        $rider = $this->rider();
        $this->trip->update(['status' => 'departed', 'departed_at' => now()]);

        $this->actingAs($rider)->post(route('intercity.book', $this->trip), [
            'seat_no' => 5, 'pickup_kind' => 'station', 'idempotency_key' => 'late',
        ])->assertSessionHasErrors();

        $this->assertSame(0, SeatBooking::where('trip_id', $this->trip->id)->count());
    }

    public function test_cancelling_the_same_booking_from_a_second_tab_releases_one_seat_only(): void
    {
        $rider = $this->rider();
        $booking = $this->book($rider);
        $this->assertSame(1, $this->trip->fresh()->seats_taken);

        $this->actingAs($rider)->post(route('intercity.cancel', $booking))->assertSessionHas('success');
        $this->assertSame(0, $this->trip->fresh()->seats_taken);

        $second = $this->actingAs($rider)->post(route('intercity.cancel', $booking));
        $second->assertSessionHasErrors('booking');
        $this->assertStringContainsString('ملغي بالفعل', session('errors')->first('booking'));
        $this->assertSame(0, $this->trip->fresh()->seats_taken, 'a second cancel must not free another seat');
    }

    public function test_the_assistant_answers_about_the_riders_own_trip(): void
    {
        config(['waygo.assistant.gemini_key' => '', 'services.gemini.key' => '']);
        $rider = $this->rider();
        $this->book($rider, 6);

        $reply = app(AssistantService::class)->answer($rider, 'العربية كاملة؟')['reply'];
        $this->assertStringContainsString('6', $reply, 'the answer names the rider seat');
        $this->assertStringContainsString('موقف', $reply, 'the answer names the line');
        $this->assertStringNotContainsString('المساعد الذكي يرجع', $reply, 'never the canned fallback');

        $this->trip->update(['status' => 'departed', 'departed_at' => now(), 'departs_at' => now()]);
        $moved = app(AssistantService::class)->answer($rider->fresh(), 'رحلتي اتحركت؟')['reply'];
        $this->assertStringContainsString('اتحركت', $moved);
    }

    public function test_the_assistant_tells_a_rider_with_no_booking_that_there_is_none(): void
    {
        config(['waygo.assistant.gemini_key' => '', 'services.gemini.key' => '']);
        $rider = $this->rider();

        $reply = app(AssistantService::class)->answer($rider, 'حجزي فين؟')['reply'];
        $this->assertStringContainsString('مالكش حجز', $reply);
    }
}
