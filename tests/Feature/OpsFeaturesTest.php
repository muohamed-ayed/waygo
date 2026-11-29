<?php

namespace Tests\Feature;

use App\Models\Ride;
use App\Models\User;
use App\Models\Zone;
use Database\Seeders\ZoneSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OpsFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function osrmOk(float $meters = 5000): array
    {
        return ['code' => 'Ok', 'routes' => [[
            'distance' => $meters, 'duration' => 600,
            'geometry' => ['type' => 'LineString', 'coordinates' => [[30.55, 25.44], [30.56, 25.45], [30.57, 25.46]]],
        ]]];
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'verification_status' => 'approved']);
    }

    private function driver(array $extra = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'driver', 'city' => 'El Kharga', 'verification_status' => 'approved',
            'is_online' => true, 'current_lat' => 25.44, 'current_lng' => 30.55, 'location_updated_at' => now(),
        ], $extra));
    }

    private function ride(array $extra = [], ?User $passenger = null): Ride
    {
        $passenger ??= User::factory()->create(['role' => 'passenger', 'city' => 'El Kharga']);

        return Ride::create(array_merge([
            'user_id' => $passenger->id, 'city' => 'El Kharga', 'pickup_point' => 'نقطة أ', 'dropoff_point' => 'نقطة ب',
            'pickup_lat' => 25.4342, 'pickup_lng' => 30.5429, 'dropoff_lat' => 25.44, 'dropoff_lng' => 30.55,
            'distance_km' => 2, 'fare_egp' => 60, 'payment_method' => 'cash', 'status' => 'pending',
        ], $extra));
    }

    /* ---------- every dashboard must render (guards Blade/view regressions) ---------- */

    public function test_all_role_dashboards_render(): void
    {
        $this->seed(ZoneSeeder::class);
        $this->ride();

        $this->actingAs($this->admin())->get(route('rides.index'))->assertOk()->assertSee('مركز عمليات المنصة');
        $this->actingAs($this->driver())->get(route('rides.index'))->assertOk()->assertSee('لوحة الكابتن');
        $this->actingAs(User::factory()->create(['role' => 'driver', 'verification_status' => 'pending']))->get(route('rides.index'))->assertOk()->assertSee('قيد مراجعة');
        $this->actingAs(User::factory()->create(['role' => 'passenger', 'city' => 'Farafra']))->get(route('rides.index'))->assertOk()->assertSee('الفرافرة');
    }

    public function test_passenger_with_active_ride_sees_tracking_panel(): void
    {
        $p = User::factory()->create(['role' => 'passenger', 'city' => 'El Kharga']);
        $ride = $this->ride([], $p);
        $this->actingAs($p)->get(route('rides.index'))->assertOk()->assertSee('#WG-' . $ride->id);
    }

    public function test_recovery_pages_render_without_vite_build(): void
    {
        $this->get('/forgot-password')->assertOk();
        $this->actingAs(User::factory()->create())->get('/confirm-password')->assertOk();
    }

    public function test_farafra_is_a_valid_registration_city(): void
    {
        $this->post('/register', [
            'name' => 'راكب فرافرة', 'email' => 'f@example.com', 'password' => 'Str0ng-Pass-2026', 'password_confirmation' => 'Str0ng-Pass-2026',
            'role' => 'passenger', 'city' => 'Farafra', 'phone' => '01055555555', 'accepted_terms' => '1', 'date_of_birth' => '1999-01-01',
        ]);
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'f@example.com', 'city' => 'Farafra']);
    }

    /* ---------- admin filters ---------- */

    public function test_admin_can_filter_rides_by_status_and_city(): void
    {
        $this->ride(['pickup_point' => 'بداية-معلقة', 'status' => 'pending']);
        $this->ride(['pickup_point' => 'بداية-ملغاة', 'status' => 'cancelled']);
        $this->ride(['pickup_point' => 'بداية-داخلة', 'status' => 'pending', 'city' => 'Dakhla']);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('rides.index', ['status' => 'pending']))
            ->assertSee('بداية-معلقة')->assertSee('بداية-داخلة')->assertDontSee('بداية-ملغاة');

        $this->actingAs($admin)->get(route('rides.index', ['status' => 'pending', 'city' => 'Dakhla']))
            ->assertSee('بداية-داخلة')->assertDontSee('بداية-معلقة');

        // hostile query strings must not crash
        $this->actingAs($admin)->get('/rides?status[]=x&city[]=y&q[]=z')->assertOk();
    }

    public function test_admin_can_search_by_ride_number(): void
    {
        $a = $this->ride(['pickup_point' => 'مكان-واحد']);
        $this->ride(['pickup_point' => 'مكان-اثنين']);

        $this->actingAs($this->admin())->get(route('rides.index', ['q' => 'WG-' . $a->id]))
            ->assertSee('مكان-واحد')->assertDontSee('مكان-اثنين');
    }

    public function test_admin_can_cancel_but_not_complete_and_parties_are_notified(): void
    {
        $driver = $this->driver();
        $ride = $this->ride(['status' => 'accepted', 'driver_id' => $driver->id]);
        $admin = $this->admin();

        $this->actingAs($admin)->patch(route('rides.status', $ride), ['status' => 'completed'])->assertStatus(422);
        $this->actingAs($admin)->patch(route('rides.status', $ride), ['status' => 'cancelled'])->assertRedirect();

        $this->assertDatabaseHas('rides', ['id' => $ride->id, 'status' => 'cancelled']);
        $this->assertNotNull($ride->fresh()->cancelled_at);
        $this->assertSame(1, $ride->user->notifications()->count());
        $this->assertSame(1, $driver->notifications()->count());
    }

    /* ---------- live status lifecycle + notifications ---------- */

    public function test_full_trip_lifecycle_updates_stage_and_notifies_passenger(): void
    {
        $driver = $this->driver();
        $ride = $this->ride();

        $this->actingAs($driver)->patchJson(route('rides.status', $ride), ['status' => 'accepted'])
            ->assertOk()->assertJsonPath('ride.stage', 'en_route');

        $this->actingAs($driver)->patchJson(route('rides.stage', $ride), ['action' => 'arrived'])
            ->assertOk()->assertJsonPath('ride.stage', 'arrived');

        $this->actingAs($driver)->patchJson(route('rides.stage', $ride), ['action' => 'started'])
            ->assertOk()->assertJsonPath('ride.stage', 'on_trip');

        $this->actingAs($driver)->patchJson(route('rides.status', $ride), ['status' => 'completed'])
            ->assertOk()->assertJsonPath('ride.stage', 'completed');

        $fresh = $ride->fresh();
        $this->assertNotNull($fresh->accepted_at);
        $this->assertNotNull($fresh->arrived_at);
        $this->assertNotNull($fresh->started_at);
        $this->assertNotNull($fresh->completed_at);
        $this->assertSame(4, $fresh->user->notifications()->count()); // accepted, arrived, started, completed
    }

    public function test_stage_endpoint_is_restricted_to_the_assigned_driver(): void
    {
        $driver = $this->driver();
        $other = $this->driver();
        $ride = $this->ride(['status' => 'accepted', 'driver_id' => $driver->id]);

        $this->actingAs($other)->patchJson(route('rides.stage', $ride), ['action' => 'arrived'])->assertForbidden();
        $this->actingAs($ride->user)->patchJson(route('rides.stage', $ride), ['action' => 'arrived'])->assertForbidden();
        $this->actingAs($driver)->patchJson(route('rides.stage', $ride), ['action' => 'teleport'])->assertStatus(422);
    }

    public function test_tracking_exposes_stage_timeline_and_driver_heading(): void
    {
        $driver = $this->driver(['heading' => 90]);
        $ride = $this->ride(['status' => 'accepted', 'driver_id' => $driver->id, 'arrived_at' => now()]);

        $this->actingAs($ride->user)->getJson(route('rides.tracking', $ride))
            ->assertOk()->assertJsonPath('stage', 'arrived')->assertJsonPath('driver.heading', 90)->assertJsonPath('driver.live', true);
    }

    public function test_notifications_can_be_listed_and_marked_read(): void
    {
        $driver = $this->driver();
        $ride = $this->ride();
        $this->actingAs($driver)->patchJson(route('rides.status', $ride), ['status' => 'accepted']);

        $this->actingAs($ride->user)->getJson(route('notifications.index'))
            ->assertOk()->assertJsonPath('unread', 1)->assertJsonPath('items.0.kind', 'accepted');

        $this->postJson(route('notifications.read'))->assertOk()->assertJsonPath('unread', 0);
        $this->getJson(route('notifications.index'))->assertJsonPath('unread', 0);
    }

    public function test_approving_a_driver_notifies_them(): void
    {
        $driver = User::factory()->create([
            'role' => 'driver', 'verification_status' => 'pending', 'date_of_birth' => '1990-01-01',
            'id_front_path' => 'a.jpg', 'id_back_path' => 'b.jpg', 'license_document_path' => 'c.jpg',
            'avatar_path' => 'd.jpg',
        ]);

        $this->actingAs($this->admin())->post(route('admin.drivers.approve', $driver->id))->assertRedirect();
        $this->assertSame('approved', $driver->fresh()->verification_status);
        $this->assertSame(1, $driver->notifications()->count());
    }

    /* ---------- captain tools ---------- */

    public function test_driver_feed_lists_only_pending_rides_in_their_city(): void
    {
        $driver = $this->driver();
        $this->ride(['pickup_point' => 'طلب-الخارجة']);
        $this->ride(['pickup_point' => 'طلب-الداخلة', 'city' => 'Dakhla']);
        $this->ride(['pickup_point' => 'طلب-ملغي', 'status' => 'cancelled']);

        $res = $this->actingAs($driver)->getJson(route('driver.feed'))->assertOk();
        $this->assertCount(1, $res->json('requests'));
        $this->assertSame('طلب-الخارجة', $res->json('requests.0.pickup_point'));
        $this->assertTrue($res->json('live'));

        $this->actingAs(User::factory()->create(['role' => 'passenger']))->getJson(route('driver.feed'))->assertForbidden();
    }

    public function test_driver_can_go_offline_without_gps_but_not_during_a_trip(): void
    {
        $driver = $this->driver();
        $this->actingAs($driver)->patchJson(route('driver.online'), ['online' => false])->assertOk()->assertJsonPath('online', false);
        $this->assertFalse($driver->fresh()->is_online);

        $this->ride(['status' => 'accepted', 'driver_id' => $driver->id]);
        $this->actingAs($driver)->patchJson(route('driver.online'), ['online' => false])->assertStatus(409);
    }

    public function test_driver_location_stores_heading(): void
    {
        $driver = $this->driver();
        $this->actingAs($driver)->postJson(route('driver.location'), ['lat' => 25.45, 'lng' => 30.56, 'heading' => 271.4, 'online' => true])->assertOk();
        $this->assertSame(271, $driver->fresh()->heading);
        $this->actingAs($driver)->postJson(route('driver.location'), ['lat' => 25.45, 'lng' => 30.56, 'heading' => 999])->assertStatus(422);
    }

    /* ---------- admin live data ---------- */

    public function test_fleet_and_snapshot_are_admin_only_and_flag_busy_captains(): void
    {
        $busy = $this->driver(['city' => 'El Kharga']);
        $idle = $this->driver(['city' => 'Dakhla']);
        $stale = $this->driver(['is_online' => true, 'location_updated_at' => now()->subMinutes(10)]);
        $this->ride(['status' => 'accepted', 'driver_id' => $busy->id]);
        $admin = $this->admin();

        $fleet = $this->actingAs($admin)->getJson(route('admin.fleet'))->assertOk()->json();
        $byId = collect($fleet)->keyBy('id');
        $this->assertTrue($byId[$busy->id]['busy']);
        $this->assertTrue($byId[$busy->id]['online']);
        $this->assertSame('kharga', $byId[$busy->id]['zone']);
        $this->assertSame('dakhla', $byId[$idle->id]['zone']);
        $this->assertFalse($byId[$stale->id]['online']); // visible but greyed

        $this->getJson(route('admin.snapshot'))->assertOk()
            ->assertJsonStructure(['stats' => ['online', 'pending_rides', 'platform_revenue'], 'fleet', 'incoming', 'generated_at'])
            ->assertJsonPath('stats.online', 2);

        $this->actingAs($busy)->getJson(route('admin.snapshot'))->assertForbidden();
        $this->actingAs($busy)->getJson(route('admin.fleet'))->assertForbidden();
    }

    /* ---------- OSRM / fare ---------- */

    public function test_route_estimate_returns_road_geometry_and_server_fare(): void
    {
        Http::fake(['*' => Http::response($this->osrmOk(5000), 200)]);
        $p = User::factory()->create(['role' => 'passenger']);

        $res = $this->actingAs($p)->postJson(route('rides.route'), ['pickup_lat' => 25.44, 'pickup_lng' => 30.55, 'dropoff_lat' => 25.46, 'dropoff_lng' => 30.57])
            ->assertOk()->assertJsonPath('ok', true)->assertJsonPath('geometry.type', 'LineString');

        $this->assertEquals(5, $res->json('distance_km'));
        $this->assertEquals(110, $res->json('fare_egp'));
    }

    public function test_route_estimate_never_returns_a_fake_line_when_osrm_is_down(): void
    {
        Http::fake(['*' => Http::response('boom', 500)]);
        $p = User::factory()->create(['role' => 'passenger']);

        $this->actingAs($p)->postJson(route('rides.route'), ['pickup_lat' => 25.44, 'pickup_lng' => 30.55, 'dropoff_lat' => 25.46, 'dropoff_lng' => 30.57])
            ->assertOk()->assertJsonPath('ok', false)->assertJsonPath('geometry', null)->assertJsonPath('provider', 'estimate');
    }

    public function test_osrm_failures_are_not_cached(): void
    {
        config(['services.google_maps.key' => null]); // exercise the OSRM path on its own
        Http::fakeSequence()->push(['code' => 'NoRoute'], 200)->push($this->osrmOk(), 200);
        $svc = app(\App\Services\RoutingService::class);

        $this->assertFalse($svc->route(25.44, 30.55, 25.46, 30.57)['ok']);
        $this->assertTrue($svc->route(25.44, 30.55, 25.46, 30.57)['ok']); // retried, not served from cache
        $this->assertTrue($svc->route(25.44, 30.55, 25.46, 30.57)['ok']); // success is cached (no 3rd HTTP call needed)
    }

    public function test_google_routes_is_used_before_osrm_when_a_key_is_set(): void
    {
        config(['services.google_maps.key' => 'test-key']);
        Http::fake([
            'routes.googleapis.com/*' => Http::response(['routes' => [[
                'distanceMeters' => 9349,
                'duration' => '1157s',
                'polyline' => ['encodedPolyline' => '_p~iF~ps|U_ulLnnqC_mqNvxq`@'],
            ]]], 200),
            '*' => Http::response($this->osrmOk(5000), 200),
        ]);

        $res = app(\App\Services\RoutingService::class)->route(25.44, 30.55, 25.48, 30.56);

        $this->assertTrue($res['ok']);
        $this->assertSame('google', $res['provider']);
        $this->assertSame(9349.0, $res['distance_m']);
        $this->assertSame('LineString', $res['geometry']['type']);
        $this->assertGreaterThan(2, count($res['geometry']['coordinates']));
    }

    public function test_ride_is_priced_on_osrm_road_distance(): void
    {
        Http::fake(['*' => Http::response($this->osrmOk(5000), 200)]);
        $p = User::factory()->create(['role' => 'passenger', 'city' => 'El Kharga']);

        $this->actingAs($p)->postJson(route('rides.store'), [
            'city' => 'El Kharga', 'pickup_point' => 'أ', 'dropoff_point' => 'ب',
            'pickup_lat' => 25.44, 'pickup_lng' => 30.55, 'dropoff_lat' => 25.46, 'dropoff_lng' => 30.57, 'payment_method' => 'cash',
        ])->assertCreated()->assertJsonPath('ride.route_provider', 'osrm');

        $this->assertDatabaseHas('rides', ['user_id' => $p->id, 'distance_km' => 5.00, 'fare_egp' => 110.00]);
    }

    public function test_pickup_outside_the_city_zone_is_rejected(): void
    {
        Http::fake(['*' => Http::response($this->osrmOk(), 200)]);
        $this->seed(ZoneSeeder::class);
        $this->assertSame(3, Zone::count());
        $p = User::factory()->create(['role' => 'passenger', 'city' => 'El Kharga']);

        $this->actingAs($p)->postJson(route('rides.store'), [
            'city' => 'El Kharga', 'pickup_point' => 'قاهرة', 'dropoff_point' => 'ب',
            'pickup_lat' => 30.04, 'pickup_lng' => 31.23, 'dropoff_lat' => 25.46, 'dropoff_lng' => 30.57,
        ])->assertStatus(422)->assertJsonValidationErrors('pickup_lat');
    }

    public function test_route_leg_follows_the_trip_stage(): void
    {
        Http::fake(['*' => Http::response($this->osrmOk(), 200)]);
        $driver = $this->driver();
        $ride = $this->ride(['status' => 'accepted', 'driver_id' => $driver->id]);

        $this->actingAs($ride->user)->getJson(route('rides.leg', $ride))->assertOk()->assertJsonPath('leg', 'to_pickup');
        $ride->update(['started_at' => now()]);
        $this->getJson(route('rides.leg', $ride))->assertJsonPath('leg', 'to_dropoff');
        $this->actingAs(User::factory()->create(['role' => 'passenger']))->getJson(route('rides.leg', $ride))->assertForbidden();
    }

    /* ---------- demo fleet simulation ---------- */

    public function test_fleet_simulation_is_blocked_outside_local(): void
    {
        $this->artisan('waygo:simulate-fleet', ['--once' => true])->assertFailed();
    }

    public function test_fleet_simulation_moves_only_demo_captains_along_a_road_route(): void
    {
        Http::fake(['*' => Http::response($this->osrmOk(), 200)]);
        $demo = $this->driver(['email' => 'demo.sim@waygo.local', 'is_demo' => true]);
        $real = $this->driver(['email' => 'real@example.com']);
        $this->ride(['city' => 'El Kharga', 'pickup_lat' => 25.46, 'pickup_lng' => 30.58, 'dropoff_lat' => 25.47, 'dropoff_lng' => 30.59]);

        $this->artisan('waygo:simulate-fleet', ['--once' => true, '--force' => true])->assertSuccessful();

        $demo->refresh();
        $this->assertNotEquals(25.44, (float) $demo->current_lat);
        $this->assertNotNull($demo->heading);
        $this->assertEquals(25.44, (float) $real->fresh()->current_lat);
    }

    public function test_fleet_simulation_does_not_move_when_osrm_is_down(): void
    {
        Http::fake(['*' => Http::response('down', 503)]);
        $demo = $this->driver(['email' => 'demo.sim2@waygo.local']);
        $this->ride(['pickup_lat' => 25.46, 'pickup_lng' => 30.58, 'dropoff_lat' => 25.47, 'dropoff_lng' => 30.59]);

        $this->artisan('waygo:simulate-fleet', ['--once' => true, '--force' => true])->assertSuccessful();
        $this->assertEquals(25.44, (float) $demo->fresh()->current_lat);
    }
}
