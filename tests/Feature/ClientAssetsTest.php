<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\DemoLanes;
use App\Services\MapStyle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientAssetsTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_wg_function_used_by_a_page_is_defined_in_the_shared_scripts(): void
    {
        $js = file_get_contents(public_path('js/waygo.js')) . file_get_contents(public_path('js/wow.js'));
        $used = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $f) {
            if (! str_ends_with((string) $f, '.blade.php')) {
                continue;
            }
            preg_match_all('/\bWG\.([A-Za-z]+)\b/', file_get_contents((string) $f), $m);
            foreach ($m[1] as $name) {
                $used[$name] = (string) $f;
            }
        }
        $missing = [];
        foreach ($used as $name => $file) {
            if (! preg_match('/WG\.' . $name . '\s*=|WG,\s*\{[^}]*\b' . $name . '\b|\b' . $name . '\s*:/', $js)) {
                $missing[] = $name . ' (used in ' . basename($file) . ')';
            }
        }
        $this->assertSame([], $missing, 'Page scripts call WG members that waygo.js/wow.js do not define.');
    }

    public function test_rides_page_loads_scripts_from_this_tree_in_a_safe_order_without_google(): void
    {
        config(['services.google_maps.key' => '']); // Google blocked or not configured
        $pax = User::factory()->create(['role' => 'passenger', 'city' => 'El Kharga', 'email_verified_at' => now()]);
        $html = $this->actingAs($pax)->get('/rides')->assertOk()->getContent();

        // map libraries are served from this app (no CDN needed to define placePicker)
        $this->assertStringContainsString('vendor/leaflet/leaflet.js?v=', $html);
        $this->assertStringNotContainsString('unpkg.com/leaflet', $html);
        // content-hash cache busting
        $this->assertMatchesRegularExpression('#js/waygo\.js\?v=[a-f0-9]{10}#', $html);
        // waygo.js (defines WG.placePicker) comes before the page script that calls it, and the guard sits between
        $lib = strpos($html, 'js/waygo.js?v=');
        $guard = strpos($html, 'is older than this page');
        $call = strpos($html, 'WG.placePicker(');
        $this->assertNotFalse($lib);
        $this->assertNotFalse($guard);
        $this->assertNotFalse($call);
        $this->assertTrue($lib < $guard && $guard < $call);
        $this->assertStringContainsString('WG.placePicker = function', $html); // stub so a stale file never kills the page
        $this->assertStringContainsString('WG.placePicker = (input', file_get_contents(public_path('js/waygo.js')));
    }

    public function test_map_style_is_served_without_a_key_for_both_themes_and_languages(): void
    {
        foreach (['dark', 'light'] as $t) {
            $json = $this->get('/map-style/' . $t . '.json?lang=ar')->assertOk()->json();
            $this->assertSame(8, $json['version']);
            $this->assertStringContainsString('openfreemap.org', $json['sources']['omt']['url']);
            $this->assertStringNotContainsString('key=', json_encode($json));
        }
        $this->assertNotSame(MapStyle::build('dark', 'ar')['layers'][0], MapStyle::build('light', 'ar')['layers'][0]);
    }

    public function test_demo_lanes_are_real_road_polylines_with_valid_geometry(): void
    {
        $lanes = new DemoLanes();
        $this->assertTrue($lanes->any());
        foreach (['El Kharga', 'Dakhla', 'Farafra'] as $city) {
            $ids = $lanes->idsFor($city);
            $this->assertGreaterThanOrEqual(6, count($ids), $city);
            foreach ($ids as $id) {
                $this->assertGreaterThan(1500, $lanes->length($id));
                [$lat, $lng, $h] = $lanes->at($id, $lanes->length($id) / 2);
                $this->assertGreaterThan(24, $lat);
                $this->assertLessThan(28, $lat);
                $this->assertGreaterThanOrEqual(0, $h);
                $this->assertLessThan(360, $h);
                $this->assertGreaterThan(5, count($lanes->slice($id, 100, 1200)['coordinates']));
            }
        }
    }

    public function test_google_loads_only_on_demand(): void
    {
        config(['services.google_maps.key' => 'TESTKEY']);
        $u = \App\Models\User::factory()->create(['role' => 'passenger']);
        $html = $this->actingAs($u)->get('/rides')->assertOk()->getContent();
        $this->assertStringContainsString("localStorage.getItem('wg-google-on')", $html);
        $this->assertStringContainsString('if (!want) return Promise.resolve(false);', $html);
        $this->assertStringContainsString('wg-google-btn', $html);
    }
}
