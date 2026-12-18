<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The researched road shape of a line, as a GeoJSON LineString.
 *
 * Until now a line knew only its two ends, so every map drew a straight segment between
 * them. The shape comes from the researched roads already in public/geo/roads.json, never
 * from a live routing call: the demo machine has weak internet.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        if (! Schema::hasColumn('intercity_routes', 'geometry')) {
            Schema::table('intercity_routes', function (Blueprint $table) {
                $table->longText('geometry')->nullable()->after('waypoints');
            });
        }
    }

    /** Reverses the migration. */
    public function down(): void
    {
        if (Schema::hasColumn('intercity_routes', 'geometry')) {
            Schema::table('intercity_routes', function (Blueprint $table) {
                $table->dropColumn('geometry');
            });
        }
    }
};
