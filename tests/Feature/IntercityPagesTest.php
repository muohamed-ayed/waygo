<?php

namespace Tests\Feature;

use App\Models\IntercityRoute;
use App\Models\PlatformSetting;
use App\Models\SeatBooking;
use App\Models\Station;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The rider, captain and admin screens render, and the booking form works end to end. */
class IntercityPagesTest extends TestCase
{
    use RefreshDatabase;

    private Station $mut;
    private Station $kharga;
    private IntercityRoute $route;
    private Trip $trip;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mut = Station::create(['slug' => 'mut', 'name_ar' => 'موقف موط', 'name_en' => 'Mut', 'city' => 'Dakhla', 'kind' => 'center', 'lat' => 25.4897, 'lng' => 28.9795, 'is_active' => true, 'sort_order' => 1]);
        $this->kharga = Station::create(['slug' => 'kharga', 'name_ar' => 'موقف الخارجة', 'name_en' => 'Kharga', 'city' => 'El Kharga', 'kind' => 'center', 'lat' => 25.4390, 'lng' => 30.5580, 'is_active' => true, 'sort_order' => 2]);

        $this->route = IntercityRoute::create([
            'from_station_id' => $this->mut->id, 'to_station_id' => $this->kharga->id,
            'official_fare_egp' => 114, 'seat_price_egp' => 114, 'duration_minutes' => 180, 'is_active' => true,
            'waypoints' => [['name' => 'بلاط', 'lat' => 25.56, 'lng' => 29.26, 'minutes' => 90]],
        ]);

        $this->trip = Trip::create([
            'route_id' => $this->route->id, 'station_id' => $this->mut->id, 'vehicle_type' => 'regular',
            'capacity' => 14, 'seats_taken' => 0, 'seat_price_egp' => 114, 'booking_fee_egp' => 15,
            'status' => 'boarding', 'departs_at' => now()->addHour(),
        ]);
    }

    private function user(string $role = 'passenger', array $extra = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role, 'email_verified_at' => now(), 'phone_verified_at' => now(), 'verification_status' => 'approved',
        ], $extra));
    }

    public function test_rider_pages_render(): void
    {
        $rider = $this->user();

        $this->actingAs($rider)->get(route('intercity.index'))->assertOk()->assertSee('موقف موط');
        $this->actingAs($rider)->get(route('intercity.station', $this->mut))->assertOk()->assertSee('موقف الخارجة');
        $this->actingAs($rider)->get(route('intercity.trip', $this->trip))->assertOk()
            ->assertSee('اختار مقعدك')->assertSee('114.00')->assertSee('64.50');
        $this->actingAs($rider)->get(route('intercity.bookings'))->assertOk();
        $this->actingAs($rider)->get(route('membership.show'))->assertOk();
    }

    public function test_captain_and_admin_pages_render(): void
    {
        $captain = $this->user('driver', ['captain_kind' => 'centers_station', 'vehicle_type' => 'microbus']);
        $admin = $this->user('admin', ['role' => 'admin']);

        $this->actingAs($captain)->get(route('captain.trips'))->assertOk()->assertSee('طابور المواقف');
        $this->actingAs($captain)->get(route('captain.vehicle'))->assertOk()->assertSee('صور المركبة');
        $this->actingAs($admin)->get(route('admin.intercity'))->assertOk()->assertSee('الإعدادات المالية');
    }

    public function test_booking_through_the_form_creates_one_seat_and_shows_the_code(): void
    {
        $rider = $this->user();

        $response = $this->actingAs($rider)->post(route('intercity.book', $this->trip), [
            'seat_no' => 3,
            'pickup_kind' => 'station',
            'idempotency_key' => 'form-1',
        ]);

        // After the deposit the rider goes on to choose where he boards.
        $response->assertRedirect();
        $booking = SeatBooking::where('trip_id', $this->trip->id)->first();
        $this->assertSame(3, $booking->seat_no);
        $this->assertSame('confirmed', $booking->status);

        $this->actingAs($rider)->get(route('intercity.bookings'))->assertOk()->assertSee($booking->boarding_code);
    }

    public function test_a_second_rider_sees_the_taken_seat_on_the_map(): void
    {
        $first = $this->user();
        $second = $this->user();

        $this->actingAs($first)->post(route('intercity.book', $this->trip), ['seat_no' => 1, 'pickup_kind' => 'station']);

        $html = $this->actingAs($second)->get(route('intercity.trip', $this->trip))->assertOk()->getContent();
        $this->assertStringContainsString('data-seat="1" data-state="taken"', $html);
        $this->assertStringContainsString('data-seat="2" data-state="free"', $html);
    }

    public function test_a_full_trip_says_so_instead_of_showing_a_form_that_cannot_work(): void
    {
        $rider = $this->user();
        $this->trip->update(['seats_taken' => $this->trip->capacity]);

        $html = $this->actingAs($rider)->get(route('intercity.trip', $this->trip))->assertOk()->getContent();

        $this->assertStringContainsString('العربية اتملت', $html);
        $this->assertStringNotContainsString('id="bookForm"', $html);
    }

    public function test_the_board_marks_a_full_trip_instead_of_offering_a_book_button(): void
    {
        $rider = $this->user();
        $this->trip->update(['seats_taken' => $this->trip->capacity]);

        $html = $this->actingAs($rider)->get(route('intercity.index'))->assertOk()->getContent();

        $this->assertStringContainsString('اكتملت', $html);
        $this->assertStringNotContainsString(route('intercity.trip', $this->trip), $html);
    }

    public function test_the_same_form_submitted_twice_books_one_seat(): void
    {
        $rider = $this->user();

        $this->actingAs($rider)->post(route('intercity.book', $this->trip), ['seat_no' => 4, 'pickup_kind' => 'station', 'idempotency_key' => 'dup']);
        $this->actingAs($rider)->post(route('intercity.book', $this->trip), ['seat_no' => 4, 'pickup_kind' => 'station', 'idempotency_key' => 'dup']);

        $this->assertSame(1, SeatBooking::where('trip_id', $this->trip->id)->count());
        $this->assertSame(1, $this->trip->fresh()->seats_taken);
    }

    public function test_a_rider_far_from_the_line_is_forced_to_board_at_the_station(): void
    {
        PlatformSetting::current()->update(['intercity_route_point_km' => 1.5]);
        $rider = $this->user();

        $this->actingAs($rider)->post(route('intercity.book', $this->trip), [
            'seat_no' => 2,
            'pickup_kind' => 'route_point',
            'pickup_label' => 'مكان بعيد',
            'pickup_lat' => 26.10,
            'pickup_lng' => 29.30,
            'rider_lat' => 26.10,
            'rider_lng' => 29.30,
        ]);

        $booking = SeatBooking::where('trip_id', $this->trip->id)->first();
        $this->assertSame('station', $booking->pickup_kind);
    }

    public function test_a_rider_on_the_line_keeps_the_route_point(): void
    {
        $rider = $this->user();

        $this->actingAs($rider)->post(route('intercity.book', $this->trip), [
            'seat_no' => 2,
            'pickup_kind' => 'route_point',
            'pickup_label' => 'بلاط',
            'pickup_lat' => 25.56,
            'pickup_lng' => 29.26,
            'pickup_sequence' => 1,
            'rider_lat' => 25.5605,
            'rider_lng' => 29.2605,
        ]);

        $booking = SeatBooking::where('trip_id', $this->trip->id)->first();
        $this->assertSame('route_point', $booking->pickup_kind);
        $this->assertSame('بلاط', $booking->pickup_label);
    }
}
