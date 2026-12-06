<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * The landing must be readable with no JavaScript and without the deferred sheets: content is
 * visible by default, and the pinned scroll story is an enhancement switched on by a script.
 */
class LandingReadableByDefaultTest extends TestCase
{
    public function test_story_steps_are_static_and_visible_until_the_script_goes_live(): void
    {
        $css = file_get_contents(public_path('css/waygo.bundle.css'));

        // Descendant selectors keep their space (the minifier once dropped it after ")").
        $this->assertStringContainsString('.wg-story:not(.wg-story-live) .wg-story-step{position:static;opacity:1', $css);
        $this->assertStringContainsString('.wg-story:not(.wg-story-live) .wg-story-pin{position:static', $css);
        $this->assertStringContainsString('.wg-story:not(.wg-story-live){height:auto}', $css);
    }

    public function test_the_pinned_story_only_starts_on_wide_screens_with_motion_allowed(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString("classList.add('wg-story-live')", $html);
        $this->assertStringContainsString('(min-width: 821px)', $html);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $html);
        foreach (['حدّد مكانك ووجهتك', 'أقرب كابتن يتحرك ناحيتك', 'توصل وتقيّم'] as $step) {
            $this->assertStringContainsString($step, $html);
        }
    }

    public function test_the_minifier_keeps_the_space_after_a_closing_parenthesis(): void
    {
        require_once base_path('tools/build-css.php');

        $this->assertSame('a:not(.x) .y{color:red}', waygo_minify_css("a:not(.x)   .y { color : red }"));
    }
}
