<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * The demo runs on SQLite here, but the real install is XAMPP with MySQL. Every test
 * so far used SQLite, so this guard keeps the code portable: no SQLite-only SQL in the
 * app or in the migrations, and no raw statement that would fail on MySQL.
 */
class DatabasePortabilityTest extends TestCase
{
    private function phpFiles(string $dir): array
    {
        $out = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(base_path($dir)));
        foreach ($it as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $out[] = $file->getPathname();
            }
        }

        return $out;
    }

    public function test_no_sqlite_only_sql_in_the_application(): void
    {
        $bad = ['strftime(', 'julianday(', 'PRAGMA ', 'INSERT OR REPLACE', 'INSERT OR IGNORE', 'AUTOINCREMENT', 'sqlite_master'];

        foreach (array_merge($this->phpFiles('app'), $this->phpFiles('database/migrations'), $this->phpFiles('database/seeders')) as $path) {
            $code = (string) file_get_contents($path);
            foreach ($bad as $needle) {
                $this->assertStringNotContainsString(
                    $needle,
                    $code,
                    basename($path) . ' contains SQLite-only SQL: ' . $needle
                );
            }
        }
    }

    public function test_every_migration_is_valid_php(): void
    {
        foreach ($this->phpFiles('database/migrations') as $path) {
            $output = [];
            $status = 0;
            exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($path) . ' 2>&1', $output, $status);
            $this->assertSame(0, $status, basename($path) . ' has a syntax error: ' . implode(' ', $output));
        }
    }

    public function test_the_default_connection_can_be_switched_to_mysql(): void
    {
        $mysql = config('database.connections.mysql');

        $this->assertSame('mysql', $mysql['driver']);
        foreach (['host', 'port', 'database', 'username', 'charset', 'collation'] as $key) {
            $this->assertArrayHasKey($key, $mysql);
        }
    }
}
