<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * The drawn route must keep the same width in screen pixels at every zoom level.
 * That holds only while the stroke weight stays a fixed number: the moment it is
 * multiplied by the zoom (or by a scale factor), the line grows and shrinks as the
 * rider pinches. This guards the drawing code, and the screenshots at three zoom
 * levels are the visual proof.
 */
class MapRouteStabilityTest extends TestCase
{
    private function js(): string
    {
        return (string) file_get_contents(public_path('js/waygo.js'));
    }

    public function test_the_route_stroke_weight_is_a_fixed_pixel_number(): void
    {
        $js = $this->js();

        $this->assertMatchesRegularExpression(
            '/draw\(map,\s*geometry,\s*\{\s*color\s*=\s*WG\.route\.COLOR,\s*weight\s*=\s*7\s*\}/',
            $js,
            'the route drawing must default to a fixed weight of 7 screen pixels'
        );
    }

    public function test_the_route_weight_is_never_scaled_by_zoom(): void
    {
        $js = $this->js();

        // Any of these patterns would make the line grow with the zoom.
        foreach ([
            'weight: weight * map.getZoom',
            'weight * zoom',
            'weight: weight * scale',
            'strokeWeight: weight *',
        ] as $bad) {
            $this->assertStringNotContainsString($bad, $js, 'the route line must not scale with zoom: ' . $bad);
        }
    }

    public function test_the_route_line_and_its_casing_are_drawn_as_two_fixed_strokes(): void
    {
        $js = $this->js();

        $this->assertStringContainsString("weight: weight + 5", $js, 'the dark casing keeps a fixed 5px offset');
        $this->assertStringContainsString("lineCap: 'round'", $js, 'round caps stop the ends from drifting at high zoom');
    }
}
