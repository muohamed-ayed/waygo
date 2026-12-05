<?php

namespace Tests\Feature;

use App\Models\IntercityRoute;
use App\Models\Station;
use App\Models\Trip;
use App\Models\User;
use App\Models\VehiclePhoto;
use App\Services\SeatBookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Server-side authorisation: hiding a button is never the protection.
 * Every case here is a request a curious user could send by hand.
 */
class RoleIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Station $mut;
    private Station $kharga;
    private IntercityRoute $route;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mut = Station::create(['slug' => 'mut', 'name_ar' => 'موط', 'name_en' => 'Mut', 'city' => 'Dakhla', 'kind' => 'center', 'lat' => 25.4897, 'lng' => 28.9795, 'is_active' => true, 'sort_order' => 1]);
        $this->kharga = Station::create(['slug' => 'kharga', 'name_ar' => 'الخارجة', 'name_en' => 'Kharga', 'city' => 'El Kharga', 'kind' => 'center', 'lat' => 25.4390, 'lng' => 30.5580, 'is_active' => true, 'sort_order' => 2]);
        $this->route = IntercityRoute::create([
            'from_station_id' => $this->mut->id, 'to_station_id' => $this->kharga->id,
            'official_fare_egp' => 114, 'seat_price_egp' => 114, 'duration_minutes' => 180, 'is_active' => true,
        ]);
    }

    private function user(string $role, array $extra = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'verification_status' => 'approved',
        ], $extra));
    }

    private function trip(?User $captain = null, int $capacity = 4): Trip
    {
        return Trip::create([
            'route_id' => $this->route->id,
            'station_id' => $this->mut->id,
            'captain_id' => $captain?->id,
            'vehicle_type' => 'regular',
            'capacity' => $capacity,
            'seats_taken' => 0,
            'seat_price_egp' => 114,
            'booking_fee_egp' => 15,
            'status' => 'boarding',
            'departs_at' => now()->addHour(),
        ]);
    }

    public function test_rider_cannot_open_the_captain_console_or_the_admin_lines_page(): void
    {
        $rider = $this->user('passenger');

        $this->actingAs($rider)->get(route('captain.trips'))->assertForbidden();
        $this->actingAs($rider)->get(route('admin.intercity'))->assertForbidden();
        $this->actingAs($rider)->post(route('captain.trips.open'))->assertForbidden();
    }

    public function test_captain_cannot_open_admin_pages_or_change_prices(): void
    {
        $captain = $this->user('driver', ['captain_kind' => 'centers_station']);

        $this->actingAs($captain)->get(route('admin.intercity'))->assertForbidden();
        $this->actingAs($captain)->post(route('admin.intercity.settings'), [])->assertForbidden();
        $this->actingAs($captain)->post(route('admin.intercity.route', $this->route), ['seat_price_egp' => 1])->assertForbidden();
        $this->assertSame(114.0, (float) $this->route->fresh()->seat_price_egp);
    }

    public function test_rider_cannot_read_or_cancel_another_riders_ticket(): void
    {
        $trip = $this->trip();
        $owner = $this->user('passenger');
        $other = $this->user('passenger');

        $booking = app(SeatBookingService::class)->book($trip, $owner);

        $this->actingAs($other)->get(route('intercity.eta', $booking))->assertForbidden();
        $this->actingAs($other)->post(route('intercity.cancel', $booking))->assertForbidden();
        $this->assertSame('confirmed', $booking->fresh()->status);
        $this->actingAs($owner)->get(route('intercity.eta', $booking))->assertOk();
    }

    public function test_a_captain_cannot_board_a_rider_on_another_captains_trip(): void
    {
        $captain = $this->user('driver', ['captain_kind' => 'centers_station']);
        $otherCaptain = $this->user('driver', ['captain_kind' => 'centers_station']);
        $trip = $this->trip($otherCaptain);
        $booking = app(SeatBookingService::class)->book($trip, $this->user('passenger'));

        $this->actingAs($captain)->post(route('captain.board', $booking), ['code' => $booking->boarding_code])->assertForbidden();
        $this->assertSame('confirmed', $booking->fresh()->status);

        $this->actingAs($otherCaptain)->post(route('captain.board', $booking), ['code' => $booking->boarding_code])->assertRedirect();
        $this->assertSame('boarded', $booking->fresh()->status);
    }

    public function test_a_wrong_boarding_code_is_rejected(): void
    {
        $captain = $this->user('driver', ['captain_kind' => 'centers_station']);
        $trip = $this->trip($captain);
        $booking = app(SeatBookingService::class)->book($trip, $this->user('passenger'));

        $this->actingAs($captain)->post(route('captain.board', $booking), ['code' => 'WRONG'])->assertSessionHasErrors('code');
        $this->assertSame('confirmed', $booking->fresh()->status);
    }

    public function test_captain_location_can_only_be_pushed_by_the_assigned_captain(): void
    {
        $captain = $this->user('driver', ['captain_kind' => 'centers_station']);
        $other = $this->user('driver', ['captain_kind' => 'centers_station']);
        $trip = $this->trip($captain);

        $this->actingAs($other)->postJson(route('captain.trips.location', $trip), ['lat' => 25.5, 'lng' => 29.0])->assertForbidden();
        $this->actingAs($captain)->postJson(route('captain.trips.location', $trip), ['lat' => 25.5, 'lng' => 29.0])->assertOk();
    }

    public function test_vehicle_photo_is_private_to_its_owner_and_the_admin(): void
    {
        Storage::fake('local');
        $owner = $this->user('driver', ['captain_kind' => 'centers_station']);
        $stranger = $this->user('driver', ['captain_kind' => 'centers_station']);
        $admin = $this->user('admin', ['role' => 'admin']);

        Storage::disk('local')->put('vehicle-photos/x/front.jpg', 'binary');
        $photo = VehiclePhoto::create([
            'user_id' => $owner->id, 'side' => 'front', 'path' => 'vehicle-photos/x/front.jpg',
            'mime_type' => 'image/jpeg', 'byte_size' => 6, 'width' => 10, 'height' => 10,
        ]);

        $this->actingAs($stranger)->get(route('vehicle.photo', $photo))->assertForbidden();
        $this->actingAs($owner)->get(route('vehicle.photo', $photo))->assertOk();
        $this->actingAs($admin)->get(route('vehicle.photo', $photo))->assertOk();
    }

    public function test_a_guest_cannot_open_a_vehicle_photo(): void
    {
        Storage::fake('local');
        $owner = $this->user('driver', ['captain_kind' => 'centers_station']);
        Storage::disk('local')->put('vehicle-photos/y/front.jpg', 'binary');
        $photo = VehiclePhoto::create([
            'user_id' => $owner->id, 'side' => 'front', 'path' => 'vehicle-photos/y/front.jpg',
            'mime_type' => 'image/jpeg', 'byte_size' => 6, 'width' => 10, 'height' => 10,
        ]);

        $this->get(route('vehicle.photo', $photo))->assertRedirect(route('login'));
    }

    public function test_a_captain_can_only_open_a_trip_when_the_turn_is_theirs(): void
    {
        $first = $this->user('driver', ['captain_kind' => 'centers_station']);
        $second = $this->user('driver', ['captain_kind' => 'centers_station']);

        $this->actingAs($first)->post(route('captain.queue.join', $this->mut))->assertRedirect();
        $this->actingAs($second)->post(route('captain.queue.join', $this->mut))->assertRedirect();

        $this->actingAs($second)->post(route('captain.queue.claim', $this->mut))->assertSessionHasErrors('queue');

        $this->actingAs($first)->post(route('captain.queue.claim', $this->mut))->assertSessionHasNoErrors();
        $this->actingAs($first)->post(route('captain.trips.open'), [
            'station_id' => $this->mut->id,
            'route_id' => $this->route->id,
            'vehicle_type' => 'regular',
            'capacity' => 14,
        ])->assertRedirect();

        $this->assertSame(1, Trip::where('captain_id', $first->id)->count());
        $this->assertSame(0, Trip::where('captain_id', $second->id)->count());
    }

    public function test_admin_pages_are_reachable_for_an_admin(): void
    {
        $admin = $this->user('admin', ['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.intercity'))->assertOk();
        $this->actingAs($admin)->get(route('intercity.index'))->assertOk();
    }

    public function test_guest_is_sent_to_login_for_intercity_pages(): void
    {
        $this->get(route('intercity.index'))->assertRedirect(route('login'));
        $this->get(route('intercity.bookings'))->assertRedirect(route('login'));
    }
}
