<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * The two Cairo files the app ships are cut down from the full Google files
 * (tools/build-font-subset.py). This guards the two ways that quietly breaks:
 * a full-size file coming back, and text using a character the subset cannot draw.
 */
class FontSubsetTest extends TestCase
{
    private function manifest(): array
    {
        $path = base_path('resources/fonts/cairo/glyphs.json');
        $this->assertFileExists($path, 'run tools/build-font-subset.py');

        return json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }

    public function test_the_shipped_files_match_the_manifest(): void
    {
        $manifest = $this->manifest();

        foreach ($manifest['files'] as $name => $file) {
            $path = public_path('assets/fonts/cairo/'.$file['file']);
            $this->assertFileExists($path);
            $this->assertSame($file['bytes'], filesize($path), "{$name} is not the file the builder wrote; rebuild the subset");
            $this->assertLessThan(24000, filesize($path), "{$name} grew back towards the full Google file");
        }

        $this->assertSame([400, 900], $manifest['weights']);
    }

    public function test_the_stylesheet_only_points_at_files_that_exist(): void
    {
        $css = file_get_contents(public_path('assets/fonts/cairo/cairo.css'));

        foreach ($this->manifest()['files'] as $file) {
            $this->assertStringContainsString($file['file'], $css);
            $this->assertFileExists(public_path('assets/fonts/cairo/'.$file['file']));
        }

        $this->assertStringNotContainsString('latin-ext', $css, 'the app has no accented Latin, so that file should stay gone');
        $this->assertFileDoesNotExist(public_path('assets/fonts/cairo/cairo-latin-ext-var.woff2'));
        $this->assertStringContainsString('font-display: swap', $css, 'text must never wait for the font');
    }

    public function test_every_character_the_app_can_show_is_in_the_subset(): void
    {
        $covered = array_flip(mb_str_split($this->manifest()['characters'], 1));

        $missing = [];
        $dirs = ['resources/views', 'app', 'database/seeders', 'config', 'lang', 'routes', 'public/js'];
        foreach ($dirs as $dir) {
            if (! is_dir(base_path($dir))) {
                continue;
            }
            foreach ($this->files(base_path($dir)) as $file) {
                foreach (mb_str_split(file_get_contents($file), 1) as $char) {
                    if (! isset($covered[$char]) && ! ctype_space($char)) {
                        $missing[$char] = $file;
                    }
                }
            }
        }

        $this->assertSame([], $missing, 'these characters would render as empty boxes; run tools/build-font-subset.py: '.json_encode($missing, JSON_UNESCAPED_UNICODE));
    }

    private function files(string $dir): array
    {
        $out = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if ($file->isFile() && preg_match('/\.(php|js)$/', $file->getFilename())) {
                $out[] = $file->getPathname();
            }
        }

        return $out;
    }
}
