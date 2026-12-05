<?php

namespace Tests\Feature;

use App\Models\Ride;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class OfferWindowAndGeoDataTest extends TestCase
{
    use RefreshDatabase;

    private function pending(User $pax): Ride
    {
        return Ride::create([
            'user_id' => $pax->id, 'city' => 'El Kharga', 'pickup_point' => 'A', 'dropoff_point' => 'B',
            'pickup_lat' => 25.4342, 'pickup_lng' => 30.5429, 'dropoff_lat' => 25.44, 'dropoff_lng' => 30.55,
            'status' => 'pending', 'fare_egp' => 50, 'payment_method' => 'cash',
        ]);
    }

    public function test_offer_window_is_enforced_on_the_server_per_captain(): void
    {
        Cache::flush();
        $drv = User::factory()->create(['role' => 'driver', 'city' => 'El Kharga', 'verification_status' => 'approved']);
        $other = User::factory()->create(['role' => 'driver', 'city' => 'El Kharga', 'verification_status' => 'approved']);
        $ride = $this->pending(User::factory()->create(['role' => 'passenger', 'city' => 'El Kharga']));

        $first = $this->actingAs($drv)->getJson(route('driver.feed'))->assertOk();
        $this->assertSame($ride->id, $first->json('requests.0.id'));
        $this->assertLessThanOrEqual(45, $first->json('requests.0.offer_left'));

        // This captain's clock ran out; the other captain still sees a fresh offer.
        Cache::put('offer:'.$ride->id.':'.$drv->id, now()->timestamp - 60, 900);
        $this->actingAs($drv)->getJson(route('driver.feed'))->assertJsonCount(0, 'requests');
        $this->actingAs($other)->getJson(route('driver.feed'))->assertJsonCount(1, 'requests');

        // Declining hides it for the decliner only.
        $this->actingAs($other)->postJson(route('driver.offer.decline', $ride->id))->assertOk();
        $this->actingAs($other)->getJson(route('driver.feed'))->assertJsonCount(0, 'requests');
        $this->actingAs(User::factory()->create(['role' => 'passenger']))->postJson(route('driver.offer.decline', $ride->id))->assertForbidden();
    }

    public function test_a_demo_riders_request_stays_in_the_demo_world_so_demo_captains_see_it(): void
    {
        Cache::flush();
        $demoRider = User::factory()->create(['role' => 'passenger', 'city' => 'El Kharga', 'is_demo' => true]);
        $demoCap = User::factory()->create(['role' => 'driver', 'city' => 'El Kharga', 'is_demo' => true, 'verification_status' => 'approved']);
        $realCap = User::factory()->create(['role' => 'driver', 'city' => 'El Kharga', 'is_demo' => false, 'verification_status' => 'approved']);

        // The demo accounts order real rides too; the ride has to inherit the rider's world, or the
        // captain sitting next to him on the same demo never sees the request.
        $ride = $this->pending($demoRider);
        $this->assertTrue((bool) $ride->fresh()->is_demo, 'a demo rider ride carries the demo flag');

        $this->actingAs($demoCap)->getJson(route('driver.feed'))->assertJsonCount(1, 'requests')->assertJsonPath('requests.0.id', $ride->id);
        $this->actingAs($realCap)->getJson(route('driver.feed'))->assertJsonCount(0, 'requests');
    }

    public function test_zone_and_road_geodata_are_valid(): void
    {
        $zones = json_decode(file_get_contents(public_path('geo/zones.json')), true);
        $this->assertCount(3, $zones['features']);
        foreach ($zones['features'] as $f) {
            $b = $f['properties']['service_bounds'];
            $c = $f['properties']['center'];
            $this->assertTrue($c[0] >= $b[0][0] && $c[0] <= $b[1][0] && $c[1] >= $b[0][1] && $c[1] <= $b[1][1], $f['properties']['slug'].' center inside its bounds');
            $this->assertNotEmpty($f['geometry']['coordinates']);
        }
        $roads = json_decode(file_get_contents(public_path('geo/roads.json')), true);
        $this->assertGreaterThanOrEqual(3, count($roads['features']));
        $this->assertSame('LineString', $roads['features'][0]['geometry']['type']);
    }
}
