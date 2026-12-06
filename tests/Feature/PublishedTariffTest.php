<?php

namespace Tests\Feature;

use App\Models\IntercityRoute;
use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The fare a rider sees is the governorate's published tariff of 10 March 2026, traceable to its
 * source and date, and a line the tariff does not price carries no number at all.
 */
class PublishedTariffTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
    }

    private function fare(string $fromSlug, string $toSlug): ?IntercityRoute
    {
        $from = Station::where('slug', $fromSlug)->firstOrFail();
        $to = Station::where('slug', $toSlug)->firstOrFail();

        return IntercityRoute::where('from_station_id', $from->id)->where('to_station_id', $to->id)->first();
    }

    public function test_the_named_fares_are_the_published_ones(): void
    {
        $cases = [
            ['kharga-regional-station', 'mut-station', 114],
            ['kharga-regional-station', 'paris-station', 53],
            ['mut-station', 'farafra-station', 168],
            ['mut-station', 'balat-station', 23],
            ['kharga-regional-station', 'alexandria', 480],
        ];

        foreach ($cases as [$from, $to, $egp]) {
            $route = $this->fare($from, $to);
            $this->assertNotNull($route, "line {$from} -> {$to} exists");
            $this->assertSame((float) $egp, (float) $route->official_fare_egp, "fare {$from} -> {$to}");
        }
    }

    public function test_every_fare_keeps_its_source_and_date(): void
    {
        $fares = IntercityRoute::whereNotNull('official_fare_egp')->get();

        $this->assertGreaterThan(50, $fares->count());
        foreach ($fares as $route) {
            $this->assertContains($route->fare_source, ['published_2026', 'tariff_2018']);
            $this->assertFalse((bool) $route->is_estimate, 'a published fare is never an estimate');
            if ($route->fare_source === 'published_2026') {
                $this->assertSame('2026-03-10', $route->fare_date?->format('Y-m-d'));
                $this->assertNotEmpty($route->fare_source_url);
            }
        }
    }

    public function test_a_line_with_no_published_fare_carries_no_number_and_does_not_sell(): void
    {
        $unpriced = IntercityRoute::whereNull('official_fare_egp')->get();

        $this->assertGreaterThan(0, $unpriced->count(), 'some lines have no published fare');
        foreach ($unpriced as $route) {
            $this->assertNull($route->seat_price_egp);
            $this->assertFalse((bool) $route->is_active);
            $this->assertSame('not_published', $route->fare_source);
        }
    }

    public function test_no_fare_is_estimated_any_more(): void
    {
        $this->assertSame(0, IntercityRoute::where('is_estimate', true)->count());
        $this->assertSame(0, IntercityRoute::where('fare_source', 'estimate_2026')->count());
    }

    public function test_a_destination_the_tariff_does_not_list_is_off_the_board(): void
    {
        $luxor = Station::where('name_ar', 'الأقصر')->first();

        $this->assertNotNull($luxor);
        $this->assertFalse((bool) $luxor->is_active);
    }

    public function test_the_station_page_names_the_published_tariff(): void
    {
        $station = Station::where('slug', 'kharga-regional-station')->firstOrFail();
        $rider = \App\Models\User::factory()->create(['role' => 'passenger', 'phone' => '01000000041', 'phone_verified_at' => now()]);

        $this->actingAs($rider)->get(route('intercity.station', $station))
            ->assertOk()
            ->assertSee('114', false)
            ->assertSee('10 مارس 2026', false);
    }
}
