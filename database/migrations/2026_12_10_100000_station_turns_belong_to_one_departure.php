<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A turn belongs to one departure, not to the line.
 *
 * Two riders waiting for two different cars on the same destination are not in the same line: the
 * 10:00 car and the 12:00 car leave separately, so each rider is first for his own car. Keying the
 * turn on the trip is what stops two people holding number one on the same car.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        if (Schema::hasTable('station_turns') && ! Schema::hasColumn('station_turns', 'trip_id')) {
            Schema::table('station_turns', function (Blueprint $table) {
                $table->foreignId('trip_id')->nullable()->after('to_station_id')->constrained('trips')->cascadeOnDelete();
                $table->index(['trip_id', 'status']);
            });
        }
    }

    /** Reverses the migration. */
    public function down(): void
    {
        if (Schema::hasTable('station_turns') && Schema::hasColumn('station_turns', 'trip_id')) {
            Schema::table('station_turns', function (Blueprint $table) {
                $table->dropForeign(['trip_id']);
                $table->dropIndex(['trip_id', 'status']);
                $table->dropColumn('trip_id');
            });
        }
    }
};
