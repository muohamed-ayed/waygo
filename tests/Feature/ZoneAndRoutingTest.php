<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Zone;
use App\Services\RoutingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ZoneAndRoutingTest extends TestCase
{
    // Note: tests assume migrations can run; use sqlite in-memory when available.

    public function test_zone_model_fillable_and_casts(): void
    {
        $zone = new Zone([
            'slug' => 'test',
            'name_ar' => 'اختبار',
            'name_en' => 'Test',
            'center_lat' => 25.4,
            'center_lng' => 30.5,
            'default_zoom' => 11,
            'bbox_north' => 25.5,
            'bbox_south' => 25.3,
            'bbox_east' => 30.7,
            'bbox_west' => 30.3,
            'geojson' => ['type' => 'Feature'],
            'is_active' => true,
        ]);

        $this->assertSame('test', $zone->slug);
        $this->assertIsArray($zone->geojson);
        $this->assertTrue($zone->is_active);
        $bounds = $zone->bounds;
        $this->assertCount(2, $bounds);
    }

    public function test_routing_service_fallback_on_failure(): void
    {
        Http::fake([
            '*' => Http::response(['code' => 'NoRoute'], 200),
        ]);

        $svc = new RoutingService();
        $result = $svc->route(25.44, 30.55, 25.45, 30.56);

        $this->assertFalse($result['ok']);
        $this->assertSame('fallback', $result['provider']);
        $this->assertNull($result['geometry']);
        $this->assertGreaterThan(0, $result['distance_m']);
        $this->assertArrayHasKey('message', $result);
    }

    public function test_routing_service_success_mocked(): void
    {
        Http::fake([
            '*' => Http::response([
                'code' => 'Ok',
                'routes' => [[
                    'distance' => 4200,
                    'duration' => 600,
                    'geometry' => [
                        'type' => 'LineString',
                        'coordinates' => [[30.55, 25.44], [30.56, 25.45]],
                    ],
                ]],
            ], 200),
        ]);

        // Clear any cache from previous
        cache()->flush();

        $svc = new RoutingService();
        $result = $svc->route(25.44, 30.55, 25.45, 30.56);

        $this->assertTrue($result['ok']);
        $this->assertSame('osrm', $result['provider']);
        $this->assertEquals(4200, $result['distance_m']);
        $this->assertEquals(600, $result['duration_s']);
        $this->assertNotNull($result['geometry']);
    }

    public function test_route_estimate_requires_auth(): void
    {
        $response = $this->postJson('/rides/route-estimate', [
            'pickup_lat' => 25.44,
            'pickup_lng' => 30.55,
            'dropoff_lat' => 25.45,
            'dropoff_lng' => 30.56,
        ]);
        $response->assertUnauthorized();
    }

    public function test_localities_json_is_valid(): void
    {
        $path = public_path('geo/localities.json');
        $this->assertFileExists($path);
        $json = json_decode(file_get_contents($path), true);
        $this->assertIsArray($json);
        $this->assertSame('FeatureCollection', $json['type']);
        $this->assertNotEmpty($json['features']);

        $ids = [];
        foreach ($json['features'] as $f) {
            $this->assertArrayHasKey('properties', $f);
            $this->assertArrayHasKey('geometry', $f);
            $coords = $f['geometry']['coordinates'];
            $this->assertCount(2, $coords);
            // lng, lat order in GeoJSON
            $this->assertGreaterThanOrEqual(-180, $coords[0]);
            $this->assertLessThanOrEqual(180, $coords[0]);
            $this->assertGreaterThanOrEqual(-90, $coords[1]);
            $this->assertLessThanOrEqual(90, $coords[1]);
            if (isset($f['properties']['id'])) {
                $this->assertNotContains($f['properties']['id'], $ids);
                $ids[] = $f['properties']['id'];
            }
        }
    }
}
