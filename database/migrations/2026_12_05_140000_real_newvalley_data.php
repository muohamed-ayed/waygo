<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Columns the verified New Valley file needs.
 *
 * stations: a village carries the published population, the local unit it belongs to, and where
 * its point came from (or that it has none).
 * intercity_routes: every fare says where it came from, because three sources exist and two of
 * them are not 2026: the governorate's March 2026 statement, the 2018 line table, and estimates
 * for the lines with no published 2026 value.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::table('stations', function (Blueprint $table) {
            $table->unsignedInteger('pop_2017')->nullable()->after('kind');
            $table->string('local_unit', 120)->nullable()->after('pop_2017');
            $table->string('coord_source', 48)->nullable()->after('source_note');
            $table->string('coord_confidence', 12)->nullable()->after('coord_source');
        });

        Schema::table('intercity_routes', function (Blueprint $table) {
            // published_2026 | tariff_2018 | estimate_2026
            $table->string('fare_source', 24)->default('tariff_2018')->after('official_fare_egp');
            $table->boolean('is_estimate')->default(false)->after('fare_source');
            $table->string('line_type', 24)->nullable()->after('is_estimate');
            $table->string('fare_note', 160)->nullable()->after('line_type');
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::table('stations', function (Blueprint $table) {
            $table->dropColumn(['pop_2017', 'local_unit', 'coord_source', 'coord_confidence']);
        });

        Schema::table('intercity_routes', function (Blueprint $table) {
            $table->dropColumn(['fare_source', 'is_estimate', 'line_type', 'fare_note']);
        });
    }
};
