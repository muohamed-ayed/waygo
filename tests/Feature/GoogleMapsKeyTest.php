<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Google Maps is the basemap when .env carries a key, and the local tiles carry the map when it
 * does not: no key, a script that never arrives, or no internet all end on the tiles on disk,
 * with no reload and no message on screen.
 */
class GoogleMapsKeyTest extends TestCase
{
    public function test_without_a_key_the_page_never_asks_google_for_a_map(): void
    {
        config(['services.google_maps.key' => '']);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('window.WG_GOOGLE_KEY_SET = false;', $html);
        $this->assertStringContainsString('if (!key) return Promise.resolve(false);', $html);
    }

    public function test_a_key_makes_google_the_basemap(): void
    {
        config(['services.google_maps.key' => 'AIzaTESTKEY']);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('window.WG_GOOGLE_KEY_SET = true;', $html);
        $this->assertStringContainsString("maps/api/js?key=", $html);
    }

    public function test_the_loader_falls_back_instead_of_reloading(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        // Offline, a rejected key, and a script that never arrives all resolve to false.
        $this->assertStringContainsString("if (!want || navigator.onLine === false) return Promise.resolve(false);", $html);
        $this->assertStringContainsString("finish(false); }, 7000);", $html);
        $this->assertStringContainsString("document.dispatchEvent(new Event('wg-google-failed'))", $html);
        $this->assertDoesNotMatchRegularExpression('/gm_authFailure[\s\S]{0,400}location\.reload/', $html);
    }

    public function test_env_example_ships_an_empty_key(): void
    {
        $this->assertMatchesRegularExpression(
            '/^GOOGLE_MAPS_API_KEY=$/m',
            file_get_contents(base_path('.env.example')),
            '.env.example should ship GOOGLE_MAPS_API_KEY empty: the app then uses the local tiles'
        );
    }
}
