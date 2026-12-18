<?php
/** Migration: adds the ride's fare, fee, tip and rating columns. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /** Applies the migration. */
    public function up(): void
    {
        Schema::table('rides', function (Blueprint $table) {
            if (!Schema::hasColumn('rides', 'commission_rate')) $table->decimal('commission_rate', 5, 2)->nullable();
            if (!Schema::hasColumn('rides', 'platform_fee_egp')) $table->decimal('platform_fee_egp', 8, 2)->default(0);
            if (!Schema::hasColumn('rides', 'driver_earnings_egp')) $table->decimal('driver_earnings_egp', 8, 2)->default(0);
            if (!Schema::hasColumn('rides', 'completed_at')) $table->timestamp('completed_at')->nullable();
            if (!Schema::hasColumn('rides', 'driver_rating')) $table->unsignedTinyInteger('driver_rating')->nullable();
            if (!Schema::hasColumn('rides', 'rider_rating')) $table->unsignedTinyInteger('rider_rating')->nullable();
            if (!Schema::hasColumn('rides', 'rating_comment')) $table->string('rating_comment', 500)->nullable();
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::table('rides', function (Blueprint $table) {
            foreach (['commission_rate', 'platform_fee_egp', 'driver_earnings_egp', 'completed_at', 'driver_rating', 'rider_rating', 'rating_comment'] as $column) {
                if (Schema::hasColumn('rides', $column)) $table->dropColumn($column);
            }
        });
    }
};
