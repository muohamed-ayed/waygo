<?php

namespace Tests\Feature;

use App\Exceptions\SeatBookingException;
use App\Models\IntercityRoute;
use App\Models\Station;
use App\Models\StationQueueEntry;
use App\Models\User;
use App\Services\TripService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Centres and villages are two services: separate lines, separate fares, separate consoles.
 * A village line never appears on a centres board or console, and a centres line never appears
 * on a villages one.
 */
class StationServiceSeparationTest extends TestCase
{
    use RefreshDatabase;

    private Station $mut;
    private Station $kharga;
    private Station $balat;
    private IntercityRoute $centresLine;
    private IntercityRoute $villageLine;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mut = Station::create(['slug' => 'mut', 'name_ar' => 'موقف موط', 'name_en' => 'Mut', 'city' => 'Dakhla', 'kind' => 'center', 'lat' => 25.4897, 'lng' => 28.9795, 'is_active' => true, 'sort_order' => 1]);
        $this->kharga = Station::create(['slug' => 'kharga', 'name_ar' => 'موقف الخارجة', 'name_en' => 'Kharga', 'city' => 'El Kharga', 'kind' => 'center', 'lat' => 25.4390, 'lng' => 30.5580, 'is_active' => true, 'sort_order' => 2]);
        $this->balat = Station::create(['slug' => 'balat', 'name_ar' => 'موقف بلاط', 'name_en' => 'Balat', 'city' => 'Dakhla', 'kind' => 'village', 'lat' => 25.56, 'lng' => 29.26, 'is_active' => true, 'sort_order' => 30]);

        $this->centresLine = IntercityRoute::create([
            'from_station_id' => $this->mut->id, 'to_station_id' => $this->kharga->id,
            'official_fare_egp' => 55, 'seat_price_egp' => 55, 'duration_minutes' => 180, 'is_active' => true,
        ]);
        $this->villageLine = IntercityRoute::create([
            'from_station_id' => $this->mut->id, 'to_station_id' => $this->balat->id,
            'official_fare_egp' => 15, 'seat_price_egp' => 15, 'duration_minutes' => 40, 'is_active' => true,
        ]);
    }

    public function test_a_centres_station_board_offers_centres_destinations_only(): void
    {
        $rider = User::factory()->create(['role' => 'passenger', 'city' => 'Dakhla', 'phone' => '01000000041']);

        $page = $this->actingAs($rider)->get(route('intercity.station', $this->mut))->assertOk();
        $page->assertSee('موقف الخارجة');
        $page->assertDontSee('موقف بلاط');
    }

    public function test_a_village_station_board_offers_village_destinations_only(): void
    {
        IntercityRoute::create([
            'from_station_id' => $this->balat->id, 'to_station_id' => $this->mut->id,
            'official_fare_egp' => 15, 'seat_price_egp' => 15, 'duration_minutes' => 40, 'is_active' => true,
        ]);
        $rider = User::factory()->create(['role' => 'passenger', 'city' => 'Dakhla', 'phone' => '01000000042']);

        $this->actingAs($rider)->get(route('intercity.station', $this->balat))
            ->assertOk()->assertSee('موقف موط');
    }

    public function test_a_centres_captain_cannot_open_a_village_line(): void
    {
        $captain = User::factory()->create([
            'role' => 'driver', 'captain_kind' => 'centers_station', 'verification_status' => 'approved',
            'home_station_id' => $this->mut->id, 'city' => 'Dakhla', 'phone' => '01000000043',
        ]);
        StationQueueEntry::create(['station_id' => $this->mut->id, 'captain_id' => $captain->id, 'status' => 'current', 'active_flag' => 1, 'joined_at' => now()]);

        $this->expectException(SeatBookingException::class);

        app(TripService::class)->openTrip($captain, $this->mut, [
            'route_id' => $this->villageLine->id, 'vehicle_type' => 'regular', 'capacity' => 14,
        ]);
    }

    public function test_a_villages_captain_can_open_a_village_line(): void
    {
        $captain = User::factory()->create([
            'role' => 'driver', 'captain_kind' => 'villages_station', 'verification_status' => 'approved',
            'home_station_id' => $this->mut->id, 'city' => 'Dakhla', 'phone' => '01000000044',
        ]);
        StationQueueEntry::create(['station_id' => $this->mut->id, 'captain_id' => $captain->id, 'status' => 'current', 'active_flag' => 1, 'joined_at' => now()]);

        $trip = app(TripService::class)->openTrip($captain, $this->mut, [
            'route_id' => $this->villageLine->id, 'vehicle_type' => 'regular', 'capacity' => 14,
        ]);

        $this->assertSame($this->villageLine->id, $trip->route_id);
    }
}
