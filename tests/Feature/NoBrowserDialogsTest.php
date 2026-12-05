<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * No browser dialogs anywhere: no alert(), confirm() or prompt(), and no blocking overlay for a
 * confirmation. Errors and confirmations render in the page, next to the control that asked.
 */
class NoBrowserDialogsTest extends TestCase
{
    public function test_no_view_or_script_opens_a_browser_dialog(): void
    {
        $hits = [];
        foreach ([resource_path('views'), public_path('js')] as $dir) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir));
            foreach ($files as $file) {
                if (! $file->isFile() || ! preg_match('/\.(php|js)$/', $file->getFilename())) {
                    continue;
                }
                $src = file_get_contents($file->getPathname());
                // A bare alert(/confirm(/prompt( call. Method calls such as $this->confirm( or
                // WG.confirm( are a different thing and do not match.
                if (preg_match_all('/(?<![.\w$>])(alert|confirm|prompt)\s*\(/', $src, $m)) {
                    $hits[] = $file->getFilename() . ': ' . implode(',', array_unique($m[1]));
                }
            }
        }

        $this->assertSame([], $hits, 'browser dialogs found: ' . implode(' | ', $hits));
    }

    public function test_the_confirm_is_inline_and_announced(): void
    {
        $js = file_get_contents(public_path('js/waygo.js'));

        $this->assertStringContainsString("box.className = 'wg-inline-confirm'", $js);
        $this->assertStringContainsString("box.setAttribute('aria-live', 'polite')", $js);
        $this->assertStringContainsString('WG.notice = (el, message', $js);
        // The old full-screen overlay is gone from both the source and the shipped bundle.
        $this->assertStringNotContainsString('wg-confirm-back', $js);
        $this->assertStringNotContainsString('wg-confirm-back', file_get_contents(public_path('js/waygo.bundle.js')));
    }

    public function test_the_cancel_forms_ask_inline(): void
    {
        $html = $this->get('/login')->assertOk()->getContent();
        $this->assertStringNotContainsString('onsubmit="return confirm', $html);

        foreach ([
            'resources/views/intercity/bookings.blade.php',
            'resources/views/captain/trips.blade.php',
            'resources/views/admin/intercity.blade.php',
        ] as $view) {
            $this->assertStringContainsString('data-confirm=', file_get_contents(base_path($view)), $view);
        }
    }
}
