<?php

namespace Tests\Feature;

use App\Exceptions\SeatBookingException;
use App\Models\IntercityRoute;
use App\Models\Station;
use App\Models\StationQueueEntry;
use App\Models\Trip;
use App\Models\User;
use App\Services\TripService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The station queue is the only way into a microbus trip, the console belongs to the
 * station captain alone, and the captain never picks an expected departure time.
 */
class CaptainQueueTest extends TestCase
{
    use RefreshDatabase;

    private Station $mut;
    private Station $kharga;
    private IntercityRoute $line;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mut = Station::create(['slug' => 'mut', 'name_ar' => 'موقف موط', 'name_en' => 'Mut', 'city' => 'Dakhla', 'kind' => 'center', 'lat' => 25.48, 'lng' => 28.97, 'is_active' => true, 'sort_order' => 1]);
        $this->kharga = Station::create(['slug' => 'kharga', 'name_ar' => 'موقف الخارجة', 'name_en' => 'Kharga', 'city' => 'El Kharga', 'kind' => 'center', 'lat' => 25.43, 'lng' => 30.55, 'is_active' => true, 'sort_order' => 2]);

        $this->line = IntercityRoute::create([
            'from_station_id' => $this->mut->id, 'to_station_id' => $this->kharga->id,
            'official_fare_egp' => 55, 'seat_price_egp' => 55, 'duration_minutes' => 120,
            'waypoints' => [], 'is_active' => true,
        ]);
    }

    private function captain(string $kind = 'centers_station', ?Station $home = null): User
    {
        return User::factory()->create([
            'role' => 'driver',
            'captain_kind' => $kind,
            'home_station_id' => $home?->id,
            'vehicle_type' => 'microbus',
            'vehicle_capacity' => 14,
            'phone_verified_at' => now(),
            'verification_status' => 'approved',
        ]);
    }

    private function join(Station $station, User $captain): StationQueueEntry
    {
        return app(TripService::class)->joinQueue($station, $captain);
    }

    public function test_a_city_captain_cannot_open_the_microbus_console(): void
    {
        $city = $this->captain('city');

        $this->actingAs($city)->get('/captain/trips')->assertForbidden();
        $this->actingAs($city)->post('/captain/queue/' . $this->mut->slug . '/join')->assertForbidden();
    }

    public function test_a_station_captain_sees_only_his_own_station(): void
    {
        $captain = $this->captain('centers_station', $this->mut);

        $this->actingAs($captain)->get('/captain/trips')->assertOk()
            ->assertSee('موقف موط')
            ->assertDontSee('موقف الخارجة');
    }

    public function test_a_station_captain_cannot_queue_at_another_station(): void
    {
        $captain = $this->captain('centers_station', $this->mut);

        $this->actingAs($captain)->post('/captain/queue/' . $this->kharga->slug . '/join')->assertForbidden();
        $this->assertSame(0, StationQueueEntry::where('captain_id', $captain->id)->count());
    }

    public function test_the_turn_button_is_only_live_for_the_head_of_the_queue(): void
    {
        $first = $this->captain('centers_station', $this->mut);
        $second = $this->captain('centers_station', $this->mut);

        $this->join($this->mut, $first);
        $this->travel(1)->minutes();
        $this->join($this->mut, $second);

        $page = $this->actingAs($second)->get('/captain/trips')->assertOk();
        $page->assertSee('قبلك 1 كابتن')
            ->assertDontSee(route('captain.queue.claim', $this->mut));

        $this->actingAs($second)->post('/captain/queue/' . $this->mut->slug . '/claim')->assertSessionHasErrors('queue');

        $this->actingAs($first)->get('/captain/trips')->assertOk()
            ->assertSee(route('captain.queue.claim', $this->mut));
    }

    public function test_the_head_of_the_queue_claims_the_turn_and_opens_a_trip(): void
    {
        $captain = $this->captain('centers_station', $this->mut);
        $this->join($this->mut, $captain);

        $this->actingAs($captain)->post('/captain/queue/' . $this->mut->slug . '/claim')->assertSessionHasNoErrors();
        $this->assertSame('current', StationQueueEntry::where('captain_id', $captain->id)->first()->status);

        $this->actingAs($captain)->post('/captain/trips/open', [
            'station_id' => $this->mut->id,
            'route_id' => $this->line->id,
            'vehicle_type' => 'regular',
            'capacity' => 14,
        ])->assertSessionHasNoErrors();

        $trip = Trip::where('captain_id', $captain->id)->first();
        $this->assertNotNull($trip);
        $this->assertSame('boarding', $trip->status);
        $this->assertSame(14, $trip->capacity);
    }

    public function test_a_trip_cannot_be_opened_without_holding_the_turn(): void
    {
        $captain = $this->captain('centers_station', $this->mut);
        $this->join($this->mut, $captain);

        $this->actingAs($captain)->post('/captain/trips/open', [
            'station_id' => $this->mut->id,
            'route_id' => $this->line->id,
            'vehicle_type' => 'regular',
            'capacity' => 14,
        ])->assertSessionHasErrors('trip');

        $this->assertSame(0, Trip::count());
    }

    public function test_the_console_never_asks_for_an_expected_departure_time(): void
    {
        $captain = $this->captain('centers_station', $this->mut);
        $this->join($this->mut, $captain);
        app(TripService::class)->claimTurn($this->mut, $captain);

        $this->actingAs($captain)->get('/captain/trips')->assertOk()
            ->assertDontSee('وقت التحرك')
            ->assertDontSee('departs_at');
    }

    public function test_the_captain_sets_the_seat_count_and_bookings_keep_their_place(): void
    {
        $captain = $this->captain('centers_station', $this->mut);
        $this->join($this->mut, $captain);
        app(TripService::class)->claimTurn($this->mut, $captain);

        $trip = app(TripService::class)->openTrip($captain, $this->mut, [
            'route_id' => $this->line->id, 'vehicle_type' => 'regular', 'capacity' => 14,
        ]);

        $this->actingAs($captain)->post('/captain/trips/' . $trip->id . '/capacity', ['capacity' => 12])->assertSessionHasNoErrors();
        $this->assertSame(12, $trip->fresh()->capacity);

        $trip->update(['seats_taken' => 13]);
        $this->actingAs($captain)->post('/captain/trips/' . $trip->id . '/capacity', ['capacity' => 10])->assertSessionHasErrors('capacity');
        $this->assertSame(12, $trip->fresh()->capacity);

        app(TripService::class)->depart($trip);
        $this->actingAs($captain)->post('/captain/trips/' . $trip->id . '/capacity', ['capacity' => 20])->assertSessionHasErrors('capacity');
        $this->assertSame(12, $trip->fresh()->capacity);
    }

    public function test_the_same_captain_queues_separately_at_each_station(): void
    {
        $captain = $this->captain('centers_station', $this->mut);

        $this->join($this->mut, $captain);
        $this->join($this->kharga, $captain);

        $this->assertSame(2, StationQueueEntry::where('captain_id', $captain->id)->where('status', 'waiting')->count());
    }
}
