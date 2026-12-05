<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * The test suite never fetches a stylesheet or a script, so a copy can pass every
 * test while shipping without its map library. These checks cover the files a
 * browser asks for, which is the only thing a person sees on the first page load.
 */
class PackIntegrityTest extends TestCase
{
    public function test_every_asset_the_views_ask_for_exists(): void
    {
        $this->artisan('waygo:pack-check')->assertExitCode(0);
    }

    public function test_the_files_a_browser_needs_on_the_first_page_are_present(): void
    {
        $files = [
            'css/waygo.css',
            'css/waygo.bundle.css',
            'js/waygo.bundle.js',
            'assets/fontawesome/css/used.min.css',
            'assets/fontawesome/webfonts/fa-solid-900.woff2',
            'assets/fonts/cairo/cairo-arabic-var.woff2',
            'assets/bootstrap/css/bootstrap.rtl.min.css',
            'vendor/leaflet/leaflet.js',
            'vendor/leaflet/leaflet.css',
            'vendor/leaflet/images/marker-icon.png',
            'vendor/maplibre/maplibre-gl.js',
            'vendor/maplibre/maplibre-gl.css',
            'sw.js',
            'offline.html',
            'manifest.webmanifest',
            'geo/localities.json',
            'images/hero-map-poster.webp',
            'js/waygo-motion.js',
            'vendor/gsap/gsap.min.js',
            'vendor/gsap/ScrollTrigger.min.js',
            'vendor/lenis/lenis.min.js',
            'vendor/lenis/LICENSE.txt',
        ];

        foreach ($files as $file) {
            $path = public_path($file);
            $this->assertFileExists($path, "public/{$file} is missing from this copy");
            $this->assertGreaterThan(0, filesize($path), "public/{$file} is empty");
        }
    }

    public function test_the_shipped_env_example_keeps_debug_off(): void
    {
        // Demo night runs on a school machine: a stack trace on an error page shows file paths
        // and environment values to the room. Debug stays off in the file people copy.
        $example = file_get_contents(base_path('.env.example'));
        $this->assertStringContainsString('APP_DEBUG=false', $example);
        $this->assertStringNotContainsString('APP_DEBUG=true', $example);
    }

    public function test_the_stylesheet_bundle_is_the_concatenation_of_its_sources(): void
    {
        // The app loads one stylesheet. A bundle built from an older copy of the sources ships
        // rules that were changed hours ago, and nobody sees the difference until a screen looks wrong.
        require_once base_path('tools/build-css.php');
        $expected = waygo_build_css(base_path());

        $this->assertSame($expected, file_get_contents(public_path('css/waygo.bundle.css')),
            'public/css/waygo.bundle.css is stale: run php tools/build-css.php');
    }

    public function test_the_unused_full_icon_stylesheet_is_gone(): void
    {
        // The subset replaced it; shipping both would send 102 KB nobody loads.
        $this->assertFileDoesNotExist(public_path('assets/fontawesome/css/all.min.css'));
    }

    public function test_the_motion_libraries_are_self_hosted_and_licensed(): void
    {
        // The demo runs on a school LAN that may have no internet, so a CDN link would break the
        // landing page. Every motion file must sit in public/ and carry its license note.
        foreach (['gsap/gsap.min.js', 'gsap/ScrollTrigger.min.js', 'lenis/lenis.min.js'] as $file) {
            $path = public_path('vendor/'.$file);
            $this->assertFileExists($path);
            $this->assertGreaterThan(10000, filesize($path), $file.' looks truncated');
        }

        $this->assertStringContainsString('gsap.com/standard-license', file_get_contents(public_path('vendor/gsap/gsap.min.js')));
        $this->assertStringContainsString('MIT License', file_get_contents(public_path('vendor/lenis/LICENSE.txt')));
        $this->assertFileExists(base_path('docs/LICENSES.md'));

        // Nothing may point at a CDN from a view or the layout.
        foreach (['resources/views/layouts/app.blade.php', 'resources/views/landing.blade.php'] as $view) {
            $this->assertStringNotContainsString('cdn.jsdelivr.net', file_get_contents(base_path($view)), $view.' must not use a CDN');
            $this->assertStringNotContainsString('unpkg.com', file_get_contents(base_path($view)), $view.' must not use a CDN');
        }
    }
}
