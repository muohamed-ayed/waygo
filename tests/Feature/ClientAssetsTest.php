<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\DemoLanes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientAssetsTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_wg_function_used_by_a_page_is_defined_in_the_shared_scripts(): void
    {
        // Pages load the minified bundle, so check the bundle (plus wow.js) rather than the
        // unminified source. Minified code aliases window.WG (const e = window.WG = ...), so
        // collect every alias that points at WG and accept assignments through any of them.
        $bundle = file_get_contents(public_path('js/waygo.bundle.js'));
        $wow = file_get_contents(public_path('js/wow.js'));
        $aliases = ['WG'];
        preg_match_all('/([A-Za-z_$][\w$]*)\s*=\s*window\.WG\s*=/', $bundle, $aliasMatch);
        foreach ($aliasMatch[1] as $alias) {
            $aliases[] = $alias;
        }
        $aliasPattern = implode('|', array_map(static fn ($a) => preg_quote($a, '/'), $aliases));
        $js = $bundle . $wow;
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
            $defined = preg_match('/\b(?:' . $aliasPattern . ')\.' . $name . '\s*=/', $js)
                || preg_match('/WG,\s*\{[^}]*\b' . $name . '\b|\b' . $name . '\s*:/', $js);
            if (! $defined) {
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
        $this->assertMatchesRegularExpression('#js/waygo\.bundle\.js\?v=[a-f0-9]{10}#', $html);
        // waygo.js (defines WG.placePicker) comes before the page script that calls it, and the guard sits between
        $lib = strpos($html, 'js/waygo.bundle.js?v=');
        $guard = strpos($html, 'is older than this page');
        $call = strpos($html, 'WG.placePicker(');
        $this->assertNotFalse($lib);
        $this->assertNotFalse($guard);
        $this->assertNotFalse($call);
        $this->assertTrue($lib < $guard && $guard < $call);
        $this->assertStringContainsString('WG.placePicker = function', $html); // stub so a stale file never kills the page
        $this->assertStringContainsString('WG.placePicker=', file_get_contents(public_path('js/waygo.bundle.js')));
    }

    public function test_the_vector_street_style_is_gone_and_never_served(): void
    {
        // Satellite only, at every zoom. The OpenFreeMap vector style, its MapLibre runtime and the
        // /map-style endpoint were removed, and the page must never load them back.
        $this->get('/map-style/dark.json?lang=ar')->assertNotFound();

        $html = $this->get('/rides')->getContent();
        $this->assertStringNotContainsString('maplibre', $html);
        $this->assertStringNotContainsString('openfreemap', $html);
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

    public function test_google_is_the_basemap_when_a_key_is_set(): void
    {
        config(['services.google_maps.key' => 'TESTKEY']);
        $u = \App\Models\User::factory()->create(['role' => 'passenger']);
        $html = $this->actingAs($u)->get('/rides')->assertOk()->getContent();
        // A key in .env means Google draws the map; there is no opt-in flag in the way any more.
        $this->assertStringContainsString('window.WG_GOOGLE_KEY_SET = true;', $html);
        $this->assertStringNotContainsString("localStorage.getItem('wg-google-on')", $html);
        // No provider button on the map: the demo draws from the tiles that ship with the app, and a
        // Google logo over a local tile map only invites the wrong question on stage.
        $this->assertStringNotContainsString('wg-google-btn', $html);
    }
}
