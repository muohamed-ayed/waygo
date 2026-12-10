<?php

namespace Tests\Feature;

use App\Models\Station;
use Database\Seeders\VillageListSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The village list is research data: every row is flagged unconfirmed, a row without a
 * published point keeps null coordinates, and no village becomes a bookable stop by
 * being loaded.
 */
class VillageListTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_whole_researched_list_is_loaded_and_flagged(): void
    {
        $this->seed(VillageListSeeder::class);

        /* The researched list is the rows this seeder writes, slug "village-"; the tariff's own
           village stations (the الخارجة villages the December table prices) are separate rows. */
        $villages = Station::where('kind', 'village')->where('slug', 'like', 'village-%')->get();

        $this->assertSame(119, $villages->count(), 'the researched list holds 119 village and local-unit rows');
        $this->assertSame(119, $villages->where('is_unconfirmed', true)->count(), 'every village row must be flagged unconfirmed');
        $this->assertSame(98, $villages->whereNotNull('lat')->whereNotNull('lng')->count(), 'the research found a published point for 98 of the 119 units');
    }

    public function test_a_village_without_a_published_point_keeps_no_coordinates(): void
    {
        $this->seed(VillageListSeeder::class);

        $withoutPoint = Station::where('kind', 'village')->where('slug', 'like', 'village-%')->whereNull('lat')->get();

        $this->assertTrue($withoutPoint->isNotEmpty(), 'some researched units have no published point and must stay null');
        foreach ($withoutPoint as $village) {
            $this->assertNull($village->lng, $village->name_ar . ' must not carry an invented longitude');
            $this->assertFalse((bool) $village->is_active, $village->name_ar . ' cannot be bookable without a point');
        }
    }

    public function test_loading_the_list_sells_no_new_line(): void
    {
        $this->seed(VillageListSeeder::class);

        $this->assertSame(0, Station::where('kind', 'village')->where('slug', 'like', 'village-%')->where('is_active', true)->count());
    }
}
