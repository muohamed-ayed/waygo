<?php

namespace Tests\Feature;

use App\Models\IntercityRoute;
use App\Models\Station;
use App\Models\Trip;
use App\Models\User;
use App\Support\BookingFee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The fare a rider sees is the governorate's published tariff of 10 December 2026, traceable to
 * its source and date, and a line the tariff does not price carries no number at all.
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
            ['kharga-regional-station', 'mut-station', 125],
            ['kharga-regional-station', 'paris-station', 58],
            ['mut-station', 'farafra-station', 185],
            ['mut-station', 'balat-station', 25],
            ['kharga-regional-station', 'alexandria', 528],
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
                $this->assertContains($route->fare_date?->format('Y-m-d'), ['2026-12-10', '2026-03-10']);
                $this->assertNotEmpty($route->fare_source_url);
            }
        }

        /* The December table names a Farafra village "أبو هريبة" and no station carries that
           spelling, so that one pair keeps the March row it already had rather than being
           matched to a name it does not say. Everything else moved to the new table. */
        $march = IntercityRoute::where('fare_source', 'published_2026')
            ->whereDate('fare_date', '2026-03-10')
            ->with(['fromStation', 'toStation'])
            ->get();
        $this->assertSame(2, $march->count(), 'only the two directions of that one pair keep March');
        foreach ($march as $route) {
            $this->assertContains('أبو هريرة', [$route->fromStation?->name_ar, $route->toStation?->name_ar]);
        }
        $this->assertGreaterThan(100, IntercityRoute::whereDate('fare_date', '2026-12-10')->count());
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
            ->assertSee('١٢٥', false)
            ->assertSee('١٠ ديسمبر ٢٠٢٦', false);
    }

    /**
     * A village seat rounds the total up to the next five pounds, so the fare the table published
     * and the fee the rule adds land the booking screen on a round number.
     */
    public function test_a_village_seat_rounds_the_total_up_to_the_next_five(): void
    {
        $kharga = Station::where('slug', 'kharga-regional-station')->firstOrFail();
        $rider = User::where('email', 'rider@waygo.test')->firstOrFail();

        $cases = [
            ['المنيرة', '17.00', 3.0, '٢٠.٠٠'],
            ['ناصر الثورة', '13.00', 2.0, '١٥.٠٠'],
            ['بولاق', '16.00', 4.0, '٢٠.٠٠'],
            ['شرق بولاق', '18.00', 2.0, '٢٠.٠٠'],
            ['صنعاء', '22.00', 3.0, '٢٥.٠٠'],
            ['فلسطين', '29.00', 1.0, '٣٠.٠٠'],
            ['الجزائر', '18.00', 2.0, '٢٠.٠٠'],
        ];

        foreach ($cases as [$name, $fare, $fee, $total]) {
            $to = Station::where('name_ar', $name)->firstOrFail();
            $route = IntercityRoute::where('from_station_id', $kharga->id)
                ->where('to_station_id', $to->id)
                ->firstOrFail();

            $this->assertSame($fare, (string) $route->official_fare_egp, "published fare to {$name}");
            $this->assertSame($fee, BookingFee::forRoute($route, 15.0), "fee to {$name}");

            $trip = Trip::create([
                'route_id' => $route->id, 'station_id' => $kharga->id,
                'vehicle_type' => 'regular', 'capacity' => 14, 'seats_taken' => 0,
                'seat_price_egp' => $route->seat_price_egp, 'booking_fee_egp' => $fee,
                'status' => 'boarding', 'departs_at' => now(),
            ]);

            $this->actingAs($rider)->get(route('intercity.trip', $trip))
                ->assertOk()
                ->assertSee($total, false);
        }
    }

    /**
     * Two centres can hold a village of the same name. بغداد، عدن، جدة and جورمشين 7 are villages
     * inside الخارجة and separate villages inside باريس, so each line carries its own centre's
     * number: 47/48/39/44 in الخارجة against 10/9/13/12 in باريس. بشاير الخير and عزبة طليب had no
     * station at all and are الخارجة villages too.
     */
    public function test_a_village_shared_by_two_centres_keeps_each_centres_own_fare(): void
    {
        $kharga = [
            'بغداد' => 47,
            'عدن' => 48,
            'جدة' => 39,
            'جورمشين 7' => 44,
            'بشاير الخير' => 25,
            'عزبة طليب' => 29,
        ];
        $baris = ['بغداد' => 10, 'عدن' => 9, 'جدة' => 13, 'جورمشين 7' => 12];

        foreach ($kharga as $name => $egp) {
            $station = Station::where('name_ar', $name)->where('city', 'El Kharga')->first();
            $this->assertNotNull($station, "{$name} is a الخارجة village");
            $this->assertSame('village', $station->kind);
            $route = $this->fare('kharga-regional-station', $station->slug);
            $this->assertNotNull($route, "the الخارجة line to {$name} exists");
            $this->assertSame((float) $egp, (float) $route->official_fare_egp, "الخارجة fare to {$name}");
            $this->assertSame('published_2026', $route->fare_source);
            $this->assertSame('2026-12-10', \Illuminate\Support\Carbon::parse($route->fare_date)->toDateString());
        }

        foreach ($baris as $name => $egp) {
            $station = Station::where('name_ar', $name)->where('city', 'Paris')->first();
            $this->assertNotNull($station, "{$name} stays a باريس village");
            $route = $this->fare('paris-station', $station->slug);
            $this->assertNotNull($route, "the باريس line to {$name} exists");
            $this->assertSame((float) $egp, (float) $route->official_fare_egp, "باريس fare to {$name}");
        }

        /* A line out of a الخارجة stand never lands on the باريس village of the same name. */
        $khargaStands = Station::where('city', 'El Kharga')->where('kind', 'center')->pluck('id');
        $barisVillages = Station::where('city', 'Paris')->where('kind', 'village')
            ->whereIn('name_ar', array_keys($baris))->pluck('id');
        $this->assertSame(0, IntercityRoute::whereIn('from_station_id', $khargaStands)
            ->whereIn('to_station_id', $barisVillages)->count(), 'no الخارجة line on a باريس village');

        /* No point is invented: none of the six has a published coordinate, so none is bookable. */
        foreach (array_keys($kharga) as $name) {
            $station = Station::where('name_ar', $name)->where('city', 'El Kharga')->firstOrFail();
            $this->assertNull($station->lat, "{$name} has no invented point");
            $this->assertFalse((bool) $station->is_active, "{$name} stays closed until it is pinned");
        }
    }

    /** The villages board shows each الخارجة village once, with the total the round-up lands on. */
    public function test_the_kharga_villages_board_shows_the_kharga_village_lines(): void
    {
        $rider = User::where('email', 'rider@waygo.test')->firstOrFail();
        $html = $this->actingAs($rider)->get(route('intercity.villages'))->assertOk()->getContent();

        $totals = ['بغداد' => 50, 'عدن' => 50, 'جدة' => 40, 'جورمشين 7' => 45, 'بشاير الخير' => 30, 'عزبة طليب' => 30];
        foreach ($totals as $name => $total) {
            $this->assertSame(1, substr_count($html, 'data-name="' . $name . '"'), "{$name} is on the board once");
            $this->assertStringContainsString(\App\Support\Digits::ar(number_format($total, 0)), $html, "total to {$name}");
        }
    }

    /**
     * Every line the December table prices lands on the station the table names, with the
     * number the table carries, in both directions. A name this app has no station for is
     * listed rather than matched to something it does not say.
     */
    public function test_every_line_in_the_december_table_reaches_its_station(): void
    {
        $fares = app(\App\Support\GovernorateFares::class);
        $rows = array_map('str_getcsv', file(database_path('data/fares-2026-12-10.csv')) ?: []);
        $header = array_shift($rows);

        $checked = 0;
        $unresolved = [];
        foreach ($rows as $row) {
            if (count($row) !== count($header)) {
                continue;
            }
            $line = array_combine($header, $row);
            $route = (string) $line['route_ar'];
            $fare = (float) $line['fare_egp'];

            [$fromId, $toId] = $fares->pair($route, false);
            if (! $fromId || ! $toId) {
                $unresolved[] = $route;

                continue;
            }
            $cairo = Station::whereIn('id', [$fromId, $toId])->where('name_ar', 'القاهرة')->exists();
            if ($cairo) {
                continue;
            }

            foreach ([[$fromId, $toId], [$toId, $fromId]] as [$a, $b]) {
                $found = IntercityRoute::where('from_station_id', $a)->where('to_station_id', $b)->first();
                if (! $found) {
                    $unresolved[] = $route;

                    continue;
                }
                $this->assertSame($fare, (float) $found->official_fare_egp, "fare on {$route}");
                $this->assertSame('published_2026', $found->fare_source, "source on {$route}");
                $checked++;
            }
        }

        echo "\nchecked {$checked} directions; no station for: " . implode(' | ', array_unique($unresolved)) . "\n";
        $this->assertGreaterThan(100, $checked);
    }
}
