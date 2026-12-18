<?php
/** Migration: adds the fare negotiation and the waiting fee columns. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::table('platform_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('platform_settings', 'negotiation_floor_pct')) {
                $table->decimal('negotiation_floor_pct', 5, 2)->default(70);
            }
            if (! Schema::hasColumn('platform_settings', 'wait_free_minutes')) {
                $table->unsignedSmallInteger('wait_free_minutes')->default(5);
            }
            if (! Schema::hasColumn('platform_settings', 'wait_fee_per_min_egp')) {
                $table->decimal('wait_fee_per_min_egp', 8, 2)->default(2);
            }
        });

        Schema::table('rides', function (Blueprint $table) {
            if (! Schema::hasColumn('rides', 'wait_fee_egp')) {
                $table->decimal('wait_fee_egp', 10, 2)->default(0);
            }
            if (! Schema::hasColumn('rides', 'wait_minutes')) {
                $table->unsignedSmallInteger('wait_minutes')->default(0);
            }
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::table('platform_settings', function (Blueprint $table) {
            foreach (['negotiation_floor_pct', 'wait_free_minutes', 'wait_fee_per_min_egp'] as $c) {
                if (Schema::hasColumn('platform_settings', $c)) {
                    $table->dropColumn($c);
                }
            }
        });

        Schema::table('rides', function (Blueprint $table) {
            foreach (['wait_fee_egp', 'wait_minutes'] as $c) {
                if (Schema::hasColumn('rides', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
