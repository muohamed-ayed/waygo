<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * sessions.last_activity was created as a TIMESTAMP column
 * (0001_01_01_000000_create_users_table.php:34), but Laravel's database
 * session driver writes a unix timestamp (an integer) into it.
 *
 * On MySQL in strict mode every session write fails with
 *   1292 Incorrect datetime value: '...' for column 'last_activity'
 * so no session is ever stored: the CSRF token from the page never matches
 * on submit and every POST returns 419. Nobody can log in.
 *
 * On a host with a non-strict sql_mode the insert silently stores
 * 0000-00-00 00:00:00, so sessions look ancient, the garbage collector
 * deletes them, and users are logged out at random.
 *
 * This migration widens the column to what the driver actually writes.
 * Safe to run more than once, and a no-op on SQLite (which does not enforce
 * the declared type, so the integer is already stored correctly there).
 */
return new class extends Migration
{
    private const COLUMN = 'last_activity';

    /** Applies the migration. */
    public function up(): void
    {
        if (! Schema::hasTable('sessions')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();

        if ($driver !== 'mysql' && $driver !== 'mariadb') {
            return;
        }

        $current = DB::selectOne(
            'SHOW COLUMNS FROM `sessions` WHERE Field = ?',
            [self::COLUMN]
        );

        if ($current === null) {
            return;
        }

        // Already an integer column: nothing to change, keep the table untouched.
        if (stripos((string) $current->Type, 'int') !== false) {
            return;
        }

        DB::statement('ALTER TABLE `sessions` MODIFY `last_activity` INT UNSIGNED NOT NULL');
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // Deliberately not reversible: putting the TIMESTAMP type back restores
        // the broken state, and would fail on rows that already hold integers.
    }
};
