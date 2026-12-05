<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The pages ship a Bootstrap cut down to the classes the templates can reach. That is only safe if
 * every Bootstrap class a template names still has a rule, so this test recomputes the used set and
 * fails when the subset falls behind the markup.
 */
class BootstrapSubsetTest extends TestCase
{
    use RefreshDatabase;

    private function classesIn(string $css): array
    {
        preg_match_all('/\.(-?[_a-zA-Z][\w-]*)/', $css, $m);
        return array_values(array_unique($m[1]));
    }

    private function usedClasses(): array
    {
        $used = [];
        $files = array_merge(
            glob(resource_path('views/**/*.blade.php')) ?: [],
            glob(resource_path('views/*.blade.php')) ?: [],
            glob(public_path('js/*.js')) ?: []
        );
        foreach ($files as $f) {
            if (str_ends_with($f, '.bundle.js')) {
                continue;
            }
            $body = (string) file_get_contents($f);
            preg_match_all('/class(?:Name)?\s*=\s*["\']([^"\']*)["\']/', $body, $m);
            foreach ($m[1] as $chunk) {
                $used = array_merge($used, preg_split('/\s+/', trim($chunk)) ?: []);
            }
            preg_match_all('/classList\.(?:add|remove|toggle|replace)\(([^)]*)\)/', $body, $m2);
            foreach ($m2[1] as $chunk) {
                preg_match_all('/["\']([^"\']+)["\']/', $chunk, $m3);
                foreach ($m3[1] as $c) {
                    $used = array_merge($used, preg_split('/\s+/', trim($c)) ?: []);
                }
            }
        }
        return array_values(array_unique(array_filter($used)));
    }

    public function test_the_subset_covers_every_bootstrap_class_the_templates_use(): void
    {
        $full = $this->classesIn((string) file_get_contents(public_path('assets/bootstrap/css/bootstrap.rtl.min.css')));
        $subset = $this->classesIn((string) file_get_contents(public_path('assets/bootstrap/css/bootstrap.rtl.subset.css')));
        $used = $this->usedClasses();

        $bootstrapUsed = array_values(array_intersect($used, $full));
        $missing = array_values(array_diff($bootstrapUsed, $subset));

        $this->assertSame([], $missing, 'Bootstrap classes used in markup but missing from the subset: ' . implode(', ', array_slice($missing, 0, 20)));
        $this->assertGreaterThan(150, count($bootstrapUsed), 'the class scan found almost nothing, so the guard is not working');
    }

    public function test_the_subset_stays_small_and_is_served(): void
    {
        foreach (['bootstrap.rtl.subset.css', 'bootstrap.subset.css'] as $file) {
            $path = public_path('assets/bootstrap/css/' . $file);
            $this->assertFileExists($path);
            $this->assertLessThan(120 * 1024, (int) filesize($path), $file . ' grew past 120 KB');
        }

        $layout = (string) file_get_contents(resource_path('views/layouts/app.blade.php'));
        $this->assertStringContainsString('bootstrap.rtl.subset.css', $layout);
        $this->assertStringNotContainsString("'bootstrap.rtl.min.css'", $layout);
    }
}
