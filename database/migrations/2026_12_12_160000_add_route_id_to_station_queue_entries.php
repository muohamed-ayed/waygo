<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The turn belongs to a destination, not to the station.
 *
 * A captain who runs Kharga to Port Said and a captain who runs Kharga to Palestine stand in
 * two separate queues at the same stand: each one takes his own turn at the same moment,
 * and only captains on the same line wait behind each other.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        if (! Schema::hasTable('station_queue_entries') || Schema::hasColumn('station_queue_entries', 'route_id')) {
            return;
        }

        Schema::table('station_queue_entries', function (Blueprint $table) {
            $table->foreignId('route_id')->nullable()->after('station_id')->constrained('intercity_routes')->nullOnDelete();
            $table->index(['station_id', 'route_id', 'status', 'joined_at']);
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        if (! Schema::hasColumn('station_queue_entries', 'route_id')) {
            return;
        }

        Schema::table('station_queue_entries', function (Blueprint $table) {
            $table->dropIndex(['station_id', 'route_id', 'status', 'joined_at']);
            $table->dropConstrainedForeignId('route_id');
        });
    }
};
