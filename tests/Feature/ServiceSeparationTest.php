<?php

namespace Tests\Feature;

use App\Models\Station;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Centres and villages are two services. A village destination never appears on a centres board,
 * a centre destination never appears on a villages board, and no car is opened across the line.
 */
class ServiceSeparationTest extends TestCase
{
    use RefreshDatabase;

    private User $rider;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $this->rider = User::factory()->create([
            'role' => 'passenger', 'city' => 'El Kharga', 'phone' => '01000000051', 'phone_verified_at' => now(),
        ]);
    }

    public function test_a_centres_board_lists_no_village_destination(): void
    {
        $centres = Station::where('kind', '!=', 'village')->where('is_active', true)->get();
        $this->assertGreaterThan(0, $centres->count());

        foreach ($centres as $station) {
            $html = $this->actingAs($this->rider)->get(route('intercity.station', $station))->assertOk()->getContent();

            $villages = Station::where('kind', 'village')->where('is_active', true)->pluck('name_ar');
            foreach ($villages as $name) {
                $this->assertStringNotContainsString('إلى ' . $name, $html, "{$station->name_ar} lists village {$name}");
            }
        }
    }

    public function test_a_villages_board_lists_no_centre_destination(): void
    {
        $village = Station::where('kind', 'village')->where('is_active', true)->whereNotNull('lat')->firstOrFail();
        $html = $this->actingAs($this->rider)->get(route('intercity.station', $village))->assertOk()->getContent();

        foreach (Station::where('kind', '!=', 'village')->get() as $centre) {
            $this->assertStringNotContainsString('إلى ' . $centre->name_ar, $html, "{$village->name_ar} lists centre {$centre->name_ar}");
        }
    }

    public function test_no_car_is_open_across_the_two_services(): void
    {
        $this->assertGreaterThan(0, Trip::count());

        foreach (Trip::with(['station', 'route.fromStation', 'route.toStation'])->get() as $trip) {
            $stationService = $trip->station?->kind === 'village' ? 'villages' : 'centres';
            $this->assertSame($stationService, $trip->route?->service(), "trip {$trip->id} mixes the two services");
        }
    }

    public function test_the_centres_departures_list_holds_no_village_line(): void
    {
        $html = $this->actingAs($this->rider)->get(route('intercity.index'))->assertOk()->getContent();
        $centresPane = substr($html, strpos($html, 'id="centersPane"'), strpos($html, 'id="villagesPane"') - strpos($html, 'id="centersPane"'));

        foreach (Station::where('kind', 'village')->pluck('name_ar') as $name) {
            $this->assertStringNotContainsString('> ' . $name . '<', $centresPane, "centres pane lists village {$name}");
        }
    }
}
