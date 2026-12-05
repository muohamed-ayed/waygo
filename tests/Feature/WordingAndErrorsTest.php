<?php

namespace Tests\Feature;

use App\Models\IntercityRoute;
use App\Models\SeatBooking;
use App\Models\Station;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Copy rules the user cares about: boarding is "ركوب" everywhere (never "صعود"),
 * and every error reaches the visitor as a branded Arabic page instead of a stack trace.
 */
class WordingAndErrorsTest extends TestCase
{
    use RefreshDatabase;

    private Station $mut;
    private Station $kharga;
    private Trip $trip;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mut = Station::create(['slug' => 'mut', 'name_ar' => 'موقف موط', 'name_en' => 'Mut', 'city' => 'Dakhla', 'kind' => 'center', 'lat' => 25.4897, 'lng' => 28.9795, 'is_active' => true, 'sort_order' => 1]);
        $this->kharga = Station::create(['slug' => 'kharga', 'name_ar' => 'موقف الخارجة', 'name_en' => 'Kharga', 'city' => 'El Kharga', 'kind' => 'center', 'lat' => 25.4390, 'lng' => 30.5580, 'is_active' => true, 'sort_order' => 2]);

        $route = IntercityRoute::create([
            'from_station_id' => $this->mut->id, 'to_station_id' => $this->kharga->id,
            'official_fare_egp' => 114, 'seat_price_egp' => 114, 'duration_minutes' => 180, 'is_active' => true,
            'waypoints' => [['name' => 'بلاط', 'lat' => 25.56, 'lng' => 29.26, 'minutes' => 90]],
        ]);

        $this->trip = Trip::create([
            'route_id' => $route->id, 'station_id' => $this->mut->id, 'vehicle_type' => 'regular',
            'capacity' => 14, 'seats_taken' => 0, 'seat_price_egp' => 114, 'booking_fee_egp' => 15,
            'status' => 'boarding', 'departs_at' => now()->addHour(),
        ]);
    }

    private function user(string $role = 'passenger'): User
    {
        return User::factory()->create([
            'role' => $role, 'email_verified_at' => now(), 'phone_verified_at' => now(),
            'verification_status' => 'approved',
        ]);
    }

    public function test_boarding_is_written_as_rokoub_not_sououd(): void
    {
        $rider = $this->user();

        $page = $this->actingAs($rider)->get(route('intercity.trip', $this->trip))->assertOk();
        $page->assertSee('هتركب منين');
        $page->assertDontSee('هتصعد');

        SeatBooking::create([
            'trip_id' => $this->trip->id, 'user_id' => $rider->id, 'seat_no' => 1, 'status' => 'confirmed',
            'boarding_code' => 'ABC12', 'pickup_kind' => 'station', 'seat_price_egp' => 114, 'fee_egp' => 15,
            'deposit_egp' => 64.5, 'active_flag' => 1, 'idempotency_key' => 'wording-test',
        ]);

        $tickets = $this->actingAs($rider)->get(route('intercity.bookings'))->assertOk();
        $tickets->assertSee('كود الركوب');
        $tickets->assertDontSee('كود الصعود');
    }

    public function test_scooter_is_never_called_motosycle_in_the_ui(): void
    {
        // The user wants the cleaner word everywhere in the interface; enum values stay as they are.
        $offenders = [];
        foreach (['resources/views', 'resources/lang', 'lang', 'resources/assistant'] as $dir) {
            if (! is_dir(base_path($dir))) {
                continue;
            }
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(base_path($dir))) as $file) {
                if (! $file->isFile()) {
                    continue;
                }
                if (str_contains((string) file_get_contents((string) $file), 'موتوسيكل')) {
                    $offenders[] = (string) $file;
                }
            }
        }
        $this->assertSame([], $offenders, 'UI still says موتوسيكل; it must say سكوتر.');
    }

    public function test_the_phone_bottom_bar_is_there_for_riders_and_not_for_guests(): void
    {
        $rider = $this->user();

        // Guest first: an authenticated request to /login is redirected to the dashboard.
        $this->get('/login')->assertOk()->assertDontSee('wg-bottomnav', false);

        $this->actingAs($rider)->get(route('intercity.index'))->assertOk()
            ->assertSee('wg-bottomnav', false)
            ->assertSee('بين المراكز');
    }

    public function test_booking_endpoint_is_rate_limited(): void
    {
        $rider = $this->user();
        $statuses = [];
        for ($i = 0; $i < 15; $i++) {
            $statuses[] = $this->actingAs($rider)->post(route('intercity.book', $this->trip), [])->status();
        }
        $this->assertContains(429, $statuses, 'the booking endpoint must stop a burst of requests');
    }

    public function test_a_missing_page_gets_the_branded_404(): void
    {
        $this->get('/this-page-does-not-exist')->assertNotFound()
            ->assertSee('مش لاقيين الصفحة')
            ->assertSee('الرئيسية');
    }

    public function test_wrong_role_gets_the_branded_403(): void
    {
        $this->actingAs($this->user())->get(route('captain.trips'))->assertForbidden()
            ->assertSee('مالكش صلاحية هنا');
    }

    public function test_a_missing_trip_gets_the_branded_404(): void
    {
        $this->actingAs($this->user())->get('/intercity/trip/999999')->assertNotFound()
            ->assertSee('مش لاقيين الصفحة');
    }

    /** The demo fleet must cover every in-city ride type, so the map and the picker never show an empty class. */
    public function test_demo_fleet_covers_every_in_city_ride_type(): void
    {
        $this->seed(\Database\Seeders\DemoAccountsSeeder::class);

        $types = config('waygo.ride_types');
        $this->assertSame(['economy', 'comfort', 'xl', 'motorcycle'], array_keys($types));

        $online = \App\Models\User::where('is_demo', true)->where('is_online', true)
            ->whereNotNull('current_lat')->get();

        $this->assertTrue($online->contains(fn ($d) => $d->vehicle_details && str_contains($d->vehicle_details, 'اقتصادي')), 'missing economy demo car');
        $this->assertTrue($online->contains(fn ($d) => $d->vehicle_details && str_contains($d->vehicle_details, 'مريح')), 'missing comfort demo car');
        $this->assertTrue($online->contains(fn ($d) => $d->vehicle_details && str_contains($d->vehicle_details, 'إكس إل')), 'missing XL demo car');
        $this->assertTrue($online->contains(fn ($d) => $d->vehicle_details && str_contains($d->vehicle_details, 'سكوتر')), 'missing scooter demo vehicle');

        foreach ($types as $key => $type) {
            $this->assertNotSame('موتوسيكل', $type['label'], "ride type {$key} must be called سكوتر, not موتوسيكل");
        }
    }
}
