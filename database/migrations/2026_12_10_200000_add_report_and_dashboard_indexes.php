<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Scan columns behind the reports, the captain earnings screen, the station board,
 * the admin fleet poll and the route search.
 *
 * All plain (non-unique) indexes: they only make existing queries cheaper. Every
 * step is guarded so the migration is safe on a database that already has one of
 * them from an earlier deploy.
 */
return new class extends Migration
{
    /** table => [index name => columns] */
    private const INDEXES = [
        'rides' => [
            'rides_is_demo_status_index' => ['is_demo', 'status'],
            'rides_created_at_index' => ['created_at'],
            'rides_completed_at_index' => ['completed_at'],
            'rides_driver_status_completed_index' => ['driver_id', 'status', 'completed_at'],
        ],
        'seat_bookings' => [
            'seat_bookings_created_at_index' => ['created_at'],
            'seat_bookings_trip_status_index' => ['trip_id', 'status'],
        ],
        'users' => [
            'users_role_is_demo_index' => ['role', 'is_demo'],
            'users_role_verification_index' => ['role', 'verification_status'],
            'users_location_updated_at_index' => ['location_updated_at'],
        ],
        'intercity_routes' => [
            'intercity_routes_from_active_type_index' => ['from_station_id', 'is_active', 'line_type'],
        ],
    ];

    /** Applies the migration. */
    public function up(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($indexes as $name => $columns) {
                if (Schema::hasIndex($table, $name)) {
                    continue;
                }

                // A column that is not there yet is skipped rather than failing the deploy.
                foreach ($columns as $column) {
                    if (! Schema::hasColumn($table, $column)) {
                        continue 2;
                    }
                }

                Schema::table($table, function (Blueprint $blueprint) use ($columns, $name) {
                    $blueprint->index($columns, $name);
                });
            }
        }
    }

    /** Reverses the migration. */
    public function down(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($indexes as $name => $columns) {
                if (! Schema::hasIndex($table, $name)) {
                    continue;
                }

                Schema::table($table, function (Blueprint $blueprint) use ($name) {
                    $blueprint->dropIndex($name);
                });
            }
        }
    }
};
