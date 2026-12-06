<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Text has to be readable on the surface it sits on, in both themes.
 *
 * A judging panel sees a pale grey label on a cream card immediately, and so did Mohamed:
 * "السابق" on the tour card was almost invisible. The tokens are the only place a colour is
 * allowed to come from, so checking the token pairs covers every screen at once.
 */
class ThemeContrastTest extends TestCase
{
    private const MIN = 4.5; // WCAG AA for body text

    public function test_text_tokens_clear_four_and_a_half_to_one_in_both_themes(): void
    {
        $css = file_get_contents(public_path('css/waygo.css'));
        $themes = [
            'light' => $this->block($css, ':root{'),
            'dark' => $this->block($css, 'html[data-theme="dark"]{'),
        ];

        $pairs = [
            ['ink', 'bg'], ['ink', 'surface'], ['ink', 'surface-2'],
            ['muted', 'surface'], ['muted', 'surface-2'], ['muted', 'bg'],
            ['primary-ink', 'primary'], ['accent-ink', 'accent'],
        ];

        $fails = [];
        foreach ($themes as $name => $tokens) {
            foreach ($pairs as [$fg, $bg]) {
                $this->assertArrayHasKey($fg, $tokens, "{$name} has no --{$fg}");
                $this->assertArrayHasKey($bg, $tokens, "{$name} has no --{$bg}");
                $ratio = $this->contrast($tokens[$fg], $tokens[$bg]);
                if ($ratio < self::MIN) {
                    $fails[] = sprintf('%s: --%s on --%s is %.2f:1', $name, $fg, $bg, $ratio);
                }
            }
        }

        $this->assertSame([], $fails, "These token pairs are below " . self::MIN . ":1:\n" . implode("\n", $fails));
    }

    /** The declarations of one rule block, as token name => colour. */
    private function block(string $css, string $selector): array
    {
        $at = strpos($css, $selector);
        $this->assertNotFalse($at, "missing {$selector}");
        $end = strpos($css, '}', $at);
        $body = substr($css, $at, $end - $at);

        $tokens = [];
        preg_match_all('/--([a-z0-9-]+):\s*(#[0-9a-fA-F]{3,8})/', $body, $m, PREG_SET_ORDER);
        foreach ($m as $one) {
            $tokens[$one[1]] = $one[2];
        }

        return $tokens;
    }

    private function contrast(string $a, string $b): float
    {
        $la = $this->luminance($a);
        $lb = $this->luminance($b);
        $hi = max($la, $lb);
        $lo = min($la, $lb);

        return ($hi + 0.05) / ($lo + 0.05);
    }

    private function luminance(string $hex): float
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        $parts = [];
        foreach ([0, 2, 4] as $i) {
            $c = hexdec(substr($hex, $i, 2)) / 255;
            $parts[] = $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }

        return 0.2126 * $parts[0] + 0.7152 * $parts[1] + 0.0722 * $parts[2];
    }
}
