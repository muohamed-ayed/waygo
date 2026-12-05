<?php

namespace Tests\Feature;

use App\Models\FareOffer;
use App\Models\Ride;
use App\Models\SeatBooking;
use App\Models\Station;
use App\Models\IntercityRoute;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Security pass: role escalation, IDOR on tickets and offers, CSRF, validation and
 * stored text. Each test tries the attack, not the happy path.
 */
class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'passenger'): User
    {
        return User::factory()->create(['role' => $role, 'city' => 'El Kharga']);
    }

    private function tripWithBooking(User $rider): array
    {
        $from = Station::create(['name_ar' => 'الخارجة', 'name_en' => 'Kharga', 'slug' => 'k-sec-' . uniqid(), 'kind' => 'station', 'city' => 'El Kharga', 'lat' => 25.45, 'lng' => 30.55, 'is_active' => true]);
        $to = Station::create(['name_ar' => 'الداخلة', 'name_en' => 'Dakhla', 'slug' => 'd-sec-' . uniqid(), 'kind' => 'station', 'city' => 'Dakhla', 'lat' => 25.5, 'lng' => 28.98, 'is_active' => true]);
        $route = IntercityRoute::create([
            'from_station_id' => $from->id, 'to_station_id' => $to->id, 'official_fare_egp' => 114,
            'seat_price_egp' => 114, 'distance_km' => 190, 'duration_minutes' => 180, 'is_active' => true,
            'min_fare_egp' => 97, 'max_fare_egp' => 114,
        ]);
        $captain = $this->user('driver');
        $trip = Trip::create([
            'route_id' => $route->id, 'station_id' => $from->id, 'captain_id' => $captain->id,
            'vehicle_type' => 'microbus', 'capacity' => 14, 'seats_taken' => 1,
            'seat_price_egp' => 114, 'booking_fee_egp' => 15, 'status' => 'scheduled',
            'departs_at' => now()->addHours(2),
        ]);
        $booking = SeatBooking::create([
            'trip_id' => $trip->id, 'user_id' => $rider->id, 'seat_no' => 1, 'status' => 'confirmed',
            'active_flag' => 1, 'pickup_kind' => 'station', 'seat_price_egp' => 114, 'fee_egp' => 15,
            'deposit_egp' => 64.5, 'paid_egp' => 64.5, 'boarding_code' => 'TESTCODE',
        ]);

        return [$trip, $booking];
    }

    public function test_registration_cannot_ask_for_the_admin_role(): void
    {
        $this->post('/register', [
            'name' => 'مستخدم', 'email' => 'escalate@example.test',
            'password' => 'Password!2345', 'password_confirmation' => 'Password!2345',
            'role' => 'admin', 'phone' => '01000000999', 'city' => 'El Kharga',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'escalate@example.test']);
    }

    public function test_a_rider_cannot_cancel_someone_elses_booking(): void
    {
        $owner = $this->user();
        $attacker = $this->user();
        [, $booking] = $this->tripWithBooking($owner);

        $this->actingAs($attacker)->post(route('intercity.cancel', $booking))->assertForbidden();

        $this->assertSame('confirmed', $booking->fresh()->status);
    }

    public function test_a_rider_cannot_read_someone_elses_ticket_eta(): void
    {
        $owner = $this->user();
        $attacker = $this->user();
        [, $booking] = $this->tripWithBooking($owner);

        $this->actingAs($attacker)->getJson(route('intercity.eta', $booking))->assertForbidden();
    }

    public function test_a_rider_cannot_accept_someone_elses_price_offer(): void
    {
        $owner = $this->user();
        $attacker = $this->user();
        [$trip] = $this->tripWithBooking($owner);
        $offer = FareOffer::create([
            'trip_id' => $trip->id, 'user_id' => $owner->id, 'route_id' => $trip->route_id,
            'offered_egp' => 100, 'status' => 'countered', 'counter_egp' => 105, 'counter_used' => true,
        ]);

        $this->actingAs($attacker)->post(route('intercity.offer.accept', $offer))->assertForbidden();
        $this->assertSame('countered', $offer->fresh()->status);
    }

    public function test_a_rider_cannot_open_the_captain_console(): void
    {
        $this->actingAs($this->user())->get(route('captain.trips'))->assertForbidden();
    }

    public function test_a_captain_cannot_open_the_admin_area(): void
    {
        $this->actingAs($this->user('driver'))->get(route('admin.intercity'))->assertForbidden();
    }

    /**
     * The test runner bypasses CSRF by default, so the bypass is switched off here
     * and the real middleware runs against a request that carries no token.
     */
    private function csrfMiddleware(): object
    {
        return new class($this->app, $this->app['encrypter']) extends \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken {
            protected function runningUnitTests()
            {
                return false;
            }
        };
    }

    public function test_a_forged_post_without_a_csrf_token_is_rejected(): void
    {
        $request = \Illuminate\Http\Request::create('/intercity/book', 'POST', ['seat' => 1]);
        $request->setLaravelSession($this->app['session.store']);

        $this->expectException(\Illuminate\Session\TokenMismatchException::class);
        $this->csrfMiddleware()->handle($request, fn () => response('reached the controller'));
    }

    public function test_a_forged_post_with_a_wrong_csrf_token_is_rejected(): void
    {
        $request = \Illuminate\Http\Request::create('/intercity/book', 'POST', ['_token' => 'forged-token']);
        $request->setLaravelSession($this->app['session.store']);

        $this->expectException(\Illuminate\Session\TokenMismatchException::class);
        $this->csrfMiddleware()->handle($request, fn () => response('reached the controller'));
    }

    public function test_a_post_with_the_session_csrf_token_is_allowed_through(): void
    {
        $session = $this->app['session.store'];
        $session->start();

        $request = \Illuminate\Http\Request::create('/intercity/book', 'POST', ['_token' => $session->token()]);
        $request->setLaravelSession($session);

        $response = $this->csrfMiddleware()->handle($request, fn () => response('reached the controller'));
        $this->assertSame('reached the controller', $response->getContent());
    }

    public function test_the_csrf_middleware_is_in_the_web_group_for_a_booking_post(): void
    {
        $middleware = $this->app['router']->getRoutes()->getByName('intercity.book')->gatherMiddleware();
        $this->assertStringContainsString('web', implode(',', $middleware));
    }

    public function test_a_stored_arabic_name_with_markup_is_escaped_when_it_is_shown(): void
    {
        $rider = $this->user();
        $rider->forceFill(['name' => '<script>alert("xss")</script> محمد'])->save();

        $this->actingAs($rider)->get('/profile')
            ->assertOk()
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    public function test_a_profile_update_cannot_change_the_role(): void
    {
        $rider = $this->user();

        $this->actingAs($rider)->patch('/profile', [
            'name' => 'اسم جديد', 'email' => $rider->email, 'role' => 'admin',
        ]);

        $this->assertSame('passenger', $rider->fresh()->role);
    }
}
