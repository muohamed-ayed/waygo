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
 *
 * The one exception is a town that runs both from a single stand: الخارجة has one terminal, so its
 * page carries the centre destinations and the villages, and the rider gets one entry for it.
 * الداخلة has its own village stands and keeps two.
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
        $centres = Station::where('kind', '!=', 'village')->where('is_active', true)
            ->get()->reject(fn (Station $station) => $station->servesVillages());
        $this->assertGreaterThan(0, $centres->count());

        $villages = Station::where('kind', 'village')->where('is_active', true)->pluck('name_ar');
        foreach ($centres as $station) {
            $html = $this->actingAs($this->rider)->get(route('intercity.station', $station))->assertOk()->getContent();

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
            /* One stand may run both, and then its cars carry either service. */
            if ($trip->station?->servesVillages()) {
                continue;
            }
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

    /**
     * الخارجة runs the villages and the centres from the new regional station: one stand, one entry
     * in the navigation. الداخلة keeps its two village stands and its two entries.
     */
    public function test_kharga_has_one_stand_for_both_services_and_dakhla_keeps_two(): void
    {
        $kharga = Station::oneStandForBoth('El Kharga');
        $this->assertNotNull($kharga);
        $this->assertSame('kharga-regional-station', $kharga->slug);
        $this->assertTrue($kharga->servesVillages());

        $this->assertNull(Station::oneStandForBoth('Dakhla'));
        $this->assertSame(2, Station::query()->villageBoards('Dakhla')->count());

        /* The old البساتين stand is history, and no village line is sold from it. */
        $old = Station::where('slug', 'kharga-villages-station')->first();
        $this->assertNotNull($old);
        $this->assertFalse($old->is_active);
        $this->assertSame(0, $old->routesFrom()->where('is_active', true)->count());

        /* The villages of الخارجة are sold from the terminal, and it is the same stand the
           centres board lists. */
        $villages = Station::where('kind', 'village')->where('city', 'El Kharga')->where('is_active', true)->pluck('name_ar');
        $html = $this->actingAs($this->rider)->get(route('intercity.station', $kharga))->assertOk()->getContent();
        $this->assertStringContainsString('إلى ' . $villages->first(), $html);
        $this->assertStringContainsString('بين القرى والمراكز', $html, 'the Kharga rider gets one intercity entry');
        $this->assertStringNotContainsString('بين قرى', $html);

        $dakhla = User::factory()->create([
            'role' => 'passenger', 'city' => 'Dakhla', 'phone' => '01000000052', 'phone_verified_at' => now(),
        ]);
        $dakhlaHtml = $this->actingAs($dakhla)->get(route('rides.index'))->assertOk()->getContent();
        $this->assertStringContainsString('بين مراكز', $dakhlaHtml);
        $this->assertStringContainsString('بين قرى', $dakhlaHtml);
    }
}
