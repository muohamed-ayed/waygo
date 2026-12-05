<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The demo runs on a LAN with no internet. The map has to draw from tiles that ship with the app,
 * so this test guards the tile set itself: present, complete for the demo area, and small enough
 * to keep the pack a few megabytes rather than fifty.
 */
class OfflineMapTest extends TestCase
{
    use RefreshDatabase;

    private function tiles(string $dir): array
    {
        $out = [];
        foreach (glob(public_path($dir) . '/*/*/*.*') ?: [] as $f) {
            $out[] = $f;
        }
        return $out;
    }

    public function test_the_demo_area_tiles_ship_with_the_app(): void
    {
        $tiles = $this->tiles('tiles');
        $this->assertGreaterThanOrEqual(300, count($tiles), 'the pre-seeded tile set is missing or partial');

        foreach ([10, 11, 12, 13, 14] as $z) {
            $this->assertDirectoryExists(public_path('tiles/' . $z), 'zoom ' . $z . ' is missing');
        }
        $this->assertGreaterThanOrEqual(1, count($this->tiles('tiles-labels')), 'the label tiles are missing');
    }

    public function test_the_tile_set_stays_inside_its_size_budget(): void
    {
        $bytes = 0;
        foreach (array_merge($this->tiles('tiles'), $this->tiles('tiles-labels')) as $f) {
            $bytes += (int) filesize($f);
        }
        $this->assertLessThan(12 * 1024 * 1024, $bytes, 'offline tiles grew past 12 MB');
    }

    public function test_the_map_defaults_to_the_tiles_on_disk(): void
    {
        $js = (string) file_get_contents(public_path('js/waygo.js'));
        $this->assertStringContainsString("WG.prefs.val('mapBase3', 'local')", $js);
        $this->assertStringContainsString("'/tiles'", $js);
        $this->assertStringContainsString('LOCAL_BOUNDS', $js);

        $this->get('/login')->assertOk();
        $this->assertStringContainsString('WG_TILES_URL', (string) file_get_contents(resource_path('views/layouts/app.blade.php')));
    }
}
