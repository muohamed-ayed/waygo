<?php

namespace Tests\Feature;

use App\Models\IntercityRoute;
use App\Models\PlatformSetting;
use App\Models\Station;
use App\Models\StationTurn;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The station turn: a rider registers for one destination and sees how many people are ahead
 * of him. Arrival order only - no tiers, no scoring, no fairness algorithm.
 */
class StationTurnsTest extends TestCase
{
    use RefreshDatabase;

    private Station $from;

    private Station $to;

    private IntercityRoute $route;

    private Trip $trip;

    protected function setUp(): void
    {
        parent::setUp();
        PlatformSetting::create([
            'intercity_booking_fee_egp' => 15,
            'intercity_deposit_percent' => 50,
            'intercity_route_point_km' => 1.5,
        ]);

        $this->from = Station::create([
            'slug' => 'test-kharga', 'name_ar' => 'الخارجة', 'name_en' => 'Kharga', 'city' => 'El Kharga',
            'kind' => 'center', 'lat' => 25.4390, 'lng' => 30.5580, 'is_active' => true, 'sort_order' => 1,
        ]);
        $this->to = Station::create([
            'slug' => 'test-mut', 'name_ar' => 'موط', 'name_en' => 'Mut', 'city' => 'Dakhla',
            'kind' => 'center', 'lat' => 25.4897, 'lng' => 28.9795, 'is_active' => true, 'sort_order' => 2,
        ]);
        $this->route = IntercityRoute::create([
            'from_station_id' => $this->from->id,
            'to_station_id' => $this->to->id,
            'official_fare_egp' => 114,
            'seat_price_egp' => 114,
            'distance_km' => 185,
            'duration_minutes' => 180,
            'is_active' => true,
        ]);

        /* A turn belongs to one departure, not to the station: the board keys it by the trip
           the rider is waiting for, so the tests need a real trip to queue against. */
        $this->trip = Trip::create([
            'route_id' => $this->route->id, 'station_id' => $this->from->id, 'vehicle_type' => 'regular',
            'capacity' => 14, 'seats_taken' => 0, 'seat_price_egp' => 114, 'booking_fee_egp' => 15,
            'status' => 'boarding', 'departs_at' => now()->addHour(),
        ]);
    }

    private function rider(string $phone): User
    {
        return User::factory()->create([
            'role' => 'passenger', 'city' => 'El Kharga', 'phone' => $phone, 'phone_verified_at' => now(),
        ]);
    }

    private function join(User $rider): StationTurn
    {
        $this->actingAs($rider)
            ->post(route('intercity.turn.join', $this->from), ['to_station_id' => $this->to->id, 'trip_id' => $this->trip->id])
            ->assertRedirect();

        return StationTurn::where('user_id', $rider->id)->where('status', 'waiting')->latest('id')->firstOrFail();
    }

    public function test_the_first_rider_takes_the_first_turn(): void
    {
        $turn = $this->join($this->rider('01000000011'));

        $this->assertSame(['position' => 1, 'total' => 1], $turn->position());
    }

    public function test_each_new_rider_lands_behind_the_one_before(): void
    {
        $first = $this->join($this->rider('01000000012'));
        $second = $this->join($this->rider('01000000013'));
        $third = $this->join($this->rider('01000000014'));

        $this->assertSame(1, $first->position()['position']);
        $this->assertSame(2, $second->position()['position']);
        $this->assertSame(3, $third->position()['position']);
        $this->assertSame(3, $third->position()['total']);
    }

    public function test_registering_twice_keeps_the_same_turn(): void
    {
        $rider = $this->rider('01000000015');
        $first = $this->join($rider);
        $again = $this->join($rider);

        $this->assertSame($first->id, $again->id);
        $this->assertSame(1, StationTurn::where('user_id', $rider->id)->count());
    }

    public function test_he_can_leave_the_queue_and_the_one_behind_moves_up(): void
    {
        $ahead = $this->rider('01000000016');
        $behind = $this->rider('01000000017');
        $this->join($ahead);
        $turnBehind = $this->join($behind);
        $this->assertSame(2, $turnBehind->position()['position']);

        $turnAhead = StationTurn::where('user_id', $ahead->id)->firstOrFail();
        $this->actingAs($ahead)->post(route('intercity.turn.leave', $turnAhead))->assertRedirect();

        $this->assertSame('left', $turnAhead->fresh()->status);
        $this->assertSame(1, $turnBehind->fresh()->position()['position']);
    }

    public function test_another_rider_cannot_drop_someone_elses_turn(): void
    {
        $turn = $this->join($this->rider('01000000018'));

        $this->actingAs($this->rider('01000000019'))
            ->post(route('intercity.turn.leave', $turn))
            ->assertForbidden();

        $this->assertSame('waiting', $turn->fresh()->status);
    }

    public function test_a_booked_seat_serves_the_turn_and_the_queue_shortens(): void
    {
        $first = $this->rider('01000000020');
        $second = $this->rider('01000000021');
        $this->join($first);
        $secondTurn = $this->join($second);

        $trip = $this->trip;

        $this->actingAs($first)->post(route('intercity.book', $trip), [
            'pickup_kind' => 'station',
            'pay_mode' => 'deposit',
        ])->assertRedirect();

        $this->assertSame('served', StationTurn::where('user_id', $first->id)->firstOrFail()->status);
        $this->assertSame(1, $secondTurn->fresh()->position()['position']);
    }

    public function test_a_destination_with_no_line_from_here_is_refused(): void
    {
        $elsewhere = Station::create([
            'slug' => 'test-farafra', 'name_ar' => 'الفرافرة', 'name_en' => 'Farafra', 'city' => 'Farafra',
            'kind' => 'center', 'is_active' => true, 'sort_order' => 3,
        ]);

        $this->actingAs($this->rider('01000000022'))
            ->post(route('intercity.turn.join', $this->from), ['to_station_id' => $elsewhere->id, 'trip_id' => $this->trip->id])
            ->assertNotFound();

        $this->assertSame(0, StationTurn::count());
    }

    public function test_the_board_shows_his_place_to_him_only(): void
    {
        $mine = $this->rider('01000000023');
        $other = $this->rider('01000000024');
        $this->join($other);
        $this->join($mine);

        $this->actingAs($mine)->get(route('intercity.station', $this->from))
            ->assertOk()
            ->assertSee('دورك ٢', false)
            ->assertSee('قدامك ١', false);

        $this->actingAs($other)->get(route('intercity.station', $this->from))
            ->assertOk()
            ->assertSee('إنت أول واحد في الدور', false);
    }
}
