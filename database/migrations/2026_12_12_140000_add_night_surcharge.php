<?php
/** Migration: adds the night surcharge settings and columns. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::table('platform_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('platform_settings', 'night_surcharge_pct')) {
                $table->decimal('night_surcharge_pct', 5, 2)->default(0);
            }
            if (! Schema::hasColumn('platform_settings', 'night_from_hour')) {
                $table->unsignedTinyInteger('night_from_hour')->default(23);
            }
            if (! Schema::hasColumn('platform_settings', 'night_to_hour')) {
                $table->unsignedTinyInteger('night_to_hour')->default(6);
            }
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::table('platform_settings', function (Blueprint $table) {
            foreach (['night_surcharge_pct', 'night_from_hour', 'night_to_hour'] as $c) {
                if (Schema::hasColumn('platform_settings', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
