<?php

namespace Tests\Feature;

use App\Models\IntercityRoute;
use App\Models\Station;
use App\Models\User;
use Database\Seeders\GovernorateFaresSeeder;
use Database\Seeders\NewValleySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The intercity network comes from the verified New Valley file. These tests hold the three
 * promises that file makes: four centers (Balat is a village under الداخلة), no invented
 * coordinate, and every fare labelled with where it came from.
 */
class NewValleyDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(NewValleySeeder::class);
        $this->seed(GovernorateFaresSeeder::class);
    }

    private function source(): array
    {
        return json_decode((string) file_get_contents(database_path('data/newvalley-geodata.json')), true) ?: [];
    }

    public function test_the_centers_are_four_and_balat_is_a_village_under_dakhla(): void
    {
        $centers = Station::where('kind', 'center')->where('is_active', true)->orderBy('sort_order')->get();

        $this->assertSame(['El Kharga', 'Dakhla', 'Paris', 'Farafra'], $centers->pluck('city')->all());
        $this->assertSame(0, Station::where('name_ar', 'بلاط')->where('kind', 'center')->count());

        $balat = Station::where('slug', 'balat-station')->firstOrFail();
        $this->assertSame('village', $balat->kind);
        $this->assertSame('Dakhla', $balat->city);
        $this->assertSame('بلاط', $balat->name_ar);
        $this->assertTrue((bool) $balat->is_active);

        // Balat's 22 villages fold into Dakhla's list instead of a center of their own.
        $this->assertGreaterThan(43, Station::where('kind', 'village')->where('city', 'Dakhla')->count());
    }

    public function test_the_47_local_units_are_the_village_stations(): void
    {
        $this->assertSame(47, Station::whereNotNull('local_unit')->count());
        $this->assertSame(0, Station::whereNotNull('local_unit')->where('kind', '!=', 'village')->count());
    }

    public function test_a_village_point_is_only_ever_a_published_one(): void
    {
        // Every coordinate on a village row has to exist in the source file, to five decimals.
        $points = collect($this->source()['villages'])
            ->filter(fn ($v) => ($v['lat'] ?? null) !== null)
            ->map(fn ($v) => round($v['lat'], 5) . ',' . round($v['lon'], 5))
            ->push('25.56187,29.2647') // بلاط itself, from the centers table
            ->all();

        $withPoint = Station::where('kind', 'village')->whereNotNull('lat')->get();
        $this->assertGreaterThan(20, $withPoint->count());
        foreach ($withPoint as $station) {
            $this->assertContains(
                round($station->lat, 5) . ',' . round($station->lng, 5),
                $points,
                $station->name_ar . ' carries a coordinate the source file does not have'
            );
        }

        // A village with no published point stays in the list and is never bookable.
        $this->assertGreaterThan(90, Station::where('kind', 'village')->whereNull('lat')->count());
        $this->assertSame(0, Station::where('kind', 'village')->whereNull('lat')->where('is_active', true)->count());
        $this->assertSame(0, Station::where('kind', 'village')->whereNull('is_unconfirmed')->count());
    }

    public function test_the_kharga_dakhla_line_carries_the_published_2026_fare_and_the_real_road_distance(): void
    {
        $route = $this->route('kharga-regional-station', 'mut-station');

        $this->assertSame('125.00', (string) $route->official_fare_egp);
        $this->assertSame('published_2026', $route->fare_source);
        $this->assertFalse((bool) $route->is_estimate);

        // The road distance comes from the geodata distance table, on the line the file seeds.
        $seeded = $this->route('kharga-station', 'mut-station');
        $this->assertSame(190.5, (float) $seeded->distance_km);
        $this->assertSame(136, (int) $seeded->duration_minutes);
    }

    public function test_a_line_with_no_published_fare_carries_no_number_and_does_not_sell(): void
    {
        $route = IntercityRoute::where('fare_source', 'not_published')->firstOrFail();

        $this->assertNull($route->official_fare_egp);
        $this->assertNull($route->seat_price_egp);
        $this->assertFalse((bool) $route->is_active);
        $this->assertFalse((bool) $route->is_estimate);
    }

    public function test_a_village_line_keeps_the_last_published_official_tariff(): void
    {
        $route = $this->route('kharga-regional-station', 'v-v002'); // المنيرة

        $this->assertSame('published_2026', $route->fare_source);
        $this->assertFalse((bool) $route->is_estimate);
        $this->assertSame('17.00', (string) $route->official_fare_egp);
    }

    public function test_intercity_fares_are_fixed_with_no_bargaining_band(): void
    {
        // Fixed fares: the negotiation band columns are gone, so no line can carry one.
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('intercity_routes', 'min_fare_egp'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('intercity_routes', 'max_fare_egp'));
        $this->assertGreaterThan(50, IntercityRoute::count());
    }

    public function test_the_station_page_names_the_published_tariff_and_never_an_estimate(): void
    {
        $rider = User::factory()->create(['role' => 'passenger', 'city' => 'El Kharga', 'phone_verified_at' => now()]);
        $kharga = Station::where('slug', 'kharga-regional-station')->firstOrFail();

        // Every fare on the board is the governorate's published one, dated, with no estimate left.
        $this->actingAs($rider)->get(route('intercity.station', $kharga))
            ->assertOk()
            ->assertDontSee('تقديري', false)
            ->assertSee('١٠ ديسمبر ٢٠٢٦', false);

        $this->assertSame(0, IntercityRoute::where('is_estimate', true)->count());
        $this->assertSame(0, IntercityRoute::where('fare_source', 'estimate_2026')->count());
    }

    /** Two services, two boards: the centres page and the villages page, each for his own city. */
    public function test_the_rider_sees_the_centres_board_and_the_villages_board(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $rider = User::where('email', 'rider@waygo.test')->firstOrFail();
        $kharga = Station::where('slug', 'kharga-regional-station')->firstOrFail();

        $this->actingAs($rider)->get(route('intercity.index'))
            ->assertOk()
            ->assertSee(route('intercity.station', $kharga), false);

        $this->actingAs($rider)->get(route('intercity.villages'))
            ->assertOk()
            ->assertSee('مواقف القرى في', false);
    }

    private function route(string $from, string $to): IntercityRoute
    {
        $a = Station::where('slug', $from)->firstOrFail();
        $b = Station::where('slug', $to)->firstOrFail();

        return IntercityRoute::where('from_station_id', $a->id)->where('to_station_id', $b->id)->firstOrFail();
    }
}
