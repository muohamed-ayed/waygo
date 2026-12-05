<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * The landing inlines the rules its first screen needs and loads the three big
 * sheets without blocking. These checks keep the inline block small and make
 * sure the other pages still get the plain blocking links.
 */
class CriticalCssTest extends TestCase
{
    public function test_landing_inlines_its_critical_css(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('id="wg-critical-css"', $html);
        $this->assertStringContainsString('.wg-land-hero', $html);
    }

    public function test_landing_defers_the_big_sheets_and_keeps_a_noscript_fallback(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        foreach (['assets/bootstrap/css/[^"]*subset\.css', 'assets/fontawesome/css/used\.min\.css', 'css/waygo\.bundle\.css'] as $sheet) {
            $this->assertMatchesRegularExpression(
                '#href="[^"]*' . $sheet . '[^"]*"\s+media="print"#',
                $html,
                $sheet . ' should load without blocking the first paint'
            );
        }

        $this->assertStringContainsString('<noscript><link rel="stylesheet"', $html);
    }

    public function test_other_pages_keep_blocking_stylesheets(): void
    {
        $html = $this->get('/login')->assertOk()->getContent();

        $this->assertStringNotContainsString('id="wg-critical-css"', $html);
        $this->assertDoesNotMatchRegularExpression('/waygo\.bundle\.css[^>]*media="print"/', $html);
    }

    public function test_the_inline_block_stays_under_the_budget(): void
    {
        $path = resource_path('css/critical-landing.css');

        $this->assertFileExists($path);
        $this->assertLessThan(15360, filesize($path), 'critical-landing.css should stay under 15 KB');
    }
}
