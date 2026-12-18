<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Checks that every static file the views ask for is really in the folder.
 *
 * The test suite never fetches a stylesheet, so a pack can pass every test while
 * shipping without its map library and render a blank map box. This walks the
 * views, resolves every asset() call and every url() inside the shipped CSS, and
 * fails when a file is missing. Run it on the extracted zip before handing it over:
 *
 *   php artisan waygo:pack-check
 */
class WaygoPackCheck extends Command
{
    protected $signature = 'waygo:pack-check {--list : Print every reference, not only the problems}';

    protected $description = 'Verify that every static asset referenced by the views and CSS exists in public/';

    /** Files a complete copy must carry, whatever the views say. */
    private const REQUIRED = [
        'index.php',
        '.htaccess',
        'manifest.webmanifest',
        'sw.js',
        'offline.html',
        'css/waygo.css',
        'js/waygo.bundle.js',
    ];

    /** Checks the files the pack refers to and reports the missing ones. */
    public function handle(): int
    {
        $refs = [];

        foreach ($this->viewFiles() as $file) {
            $body = (string) file_get_contents($file);
            // asset('path') and asset("path")
            if (preg_match_all('/asset\(\s*[\'"]([^\'"]+)[\'"]/', $body, $m)) {
                foreach ($m[1] as $path) {
                    $refs[$this->clean($path)][] = $this->short($file);
                }
            }
            // src="/path" and href="/path" written by hand
            if (preg_match_all('/(?:src|href)="(\/[^"#?]+)"/', $body, $m)) {
                foreach ($m[1] as $path) {
                    $refs[$this->clean($path)][] = $this->short($file);
                }
            }
        }

        foreach ($this->cssFiles() as $file) {
            $body = (string) file_get_contents($file);
            if (preg_match_all('/url\(\s*[\'"]?([^\'")]+)[\'"]?\s*\)/', $body, $m)) {
                foreach ($m[1] as $path) {
                    if (str_starts_with($path, 'data:') || str_starts_with($path, '#') || preg_match('#^(https?:)?//#', $path)) {
                        continue;
                    }
                    // CSS urls are relative to the stylesheet.
                    $resolved = $this->resolveRelative($this->short($file), $path);
                    $refs[$resolved][] = $this->short($file);
                }
            }
        }

        $missing = [];
        foreach ($refs as $path => $sources) {
            if ($path === '' || preg_match('#^(https?:)?//#', $path)) {
                continue;
            }
            if ($this->option('list')) {
                $this->line((file_exists(public_path($path)) ? 'ok   ' : 'MISS ') . $path . '  ← ' . implode(', ', array_unique($sources)));
            }
            if (! file_exists(public_path($path))) {
                $missing[$path] = array_unique($sources);
            }
        }

        $absent = array_values(array_filter(self::REQUIRED, fn ($p) => ! file_exists(public_path($p))));

        $this->info(sprintf(
            'Checked %d asset references across %d views and %d stylesheets.',
            count($refs), count($this->viewFiles()), count($this->cssFiles())
        ));

        if (! $missing && ! $absent) {
            $this->info('PASS: every referenced static file is present.');
            return self::SUCCESS;
        }

        foreach ($missing as $path => $sources) {
            $this->error('MISSING ' . $path . '  ← ' . implode(', ', $sources));
        }
        foreach ($absent as $path) {
            $this->error('MISSING required file ' . $path);
        }

        return self::FAILURE;
    }

    /** @return string[] */
    private function viewFiles(): array
    {
        return $this->collect(resource_path('views'), 'blade.php');
    }

    /** @return string[] */
    private function cssFiles(): array
    {
        return array_merge(
            $this->collect(public_path('css'), '.css'),
            $this->collect(public_path('assets/fontawesome/css'), '.css'),
            $this->collect(public_path('assets/fonts'), '.css'),
            $this->collect(public_path('vendor'), '.css'),
        );
    }

    /** @return string[] */
    private function collect(string $dir, string $suffix): array
    {
        if (! is_dir($dir)) {
            return [];
        }

        $out = [];
        $walk = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($walk as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), $suffix)) {
                $out[] = $file->getPathname();
            }
        }
        sort($out);

        return $out;
    }

    /** The path part of a URL, without its query. */
    private function clean(string $path): string
    {
        $path = parse_url($path, PHP_URL_PATH) ?: $path;

        return ltrim($path, '/');
    }

    /** A file path relative to the project root. */
    private function short(string $file): string
    {
        $root = base_path() . '/';

        return str_starts_with($file, $root) ? substr($file, strlen($root)) : $file;
    }

    /** Turn a relative CSS url() into a path relative to public/. */
    private function resolveRelative(string $cssPath, string $url): string
    {
        // cssPath arrives as a repo path (public/css/waygo.css); public/ is the web root.
        $cssPath = str_starts_with($cssPath, 'public/') ? substr($cssPath, 7) : $cssPath;
        $dir = str_contains($cssPath, '/') ? substr($cssPath, 0, strrpos($cssPath, '/')) : '';
        $parts = explode('/', $dir);
        foreach (explode('/', $url) as $piece) {
            if ($piece === '..') {
                array_pop($parts);
            } elseif ($piece !== '.') {
                $parts[] = $piece;
            }
        }

        return ltrim(implode('/', array_filter($parts, fn ($p) => $p !== '')), '/');
    }
}
