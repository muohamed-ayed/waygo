<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Rides between two markazs (tourists/newcomers) get their own kind and their own pricing. */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::table('rides', function (Blueprint $table) {
            if (! Schema::hasColumn('rides', 'is_intercity')) {
                $table->boolean('is_intercity')->default(false)->after('ride_type');
            }
        });

        Schema::table('platform_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('platform_settings', 'intercity_base_egp')) {
                $table->decimal('intercity_base_egp', 8, 2)->default(150);
            }
            if (! Schema::hasColumn('platform_settings', 'intercity_per_km_egp')) {
                $table->decimal('intercity_per_km_egp', 8, 2)->default(4.50);
            }
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::table('rides', function (Blueprint $table) {
            if (Schema::hasColumn('rides', 'is_intercity')) {
                $table->dropColumn('is_intercity');
            }
        });
        Schema::table('platform_settings', function (Blueprint $table) {
            foreach (['intercity_base_egp', 'intercity_per_km_egp'] as $col) {
                if (Schema::hasColumn('platform_settings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
