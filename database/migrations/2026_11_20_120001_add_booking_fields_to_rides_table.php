<?php
/** Migration: adds the booking fields (seats, status, times) to rides. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::table('rides', function (Blueprint $table) {
            if (!Schema::hasColumn('rides', 'payment_method')) {
                $table->string('payment_method')->default('cash');
            }
            if (!Schema::hasColumn('rides', 'offered_fare_egp')) {
                $table->decimal('offered_fare_egp', 8, 2)->nullable();
            }
            if (!Schema::hasColumn('rides', 'driver_id')) {
                $table->foreignId('driver_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            }
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::table('rides', function (Blueprint $table) {
            if (Schema::hasColumn('rides', 'driver_id')) {
                $table->dropConstrainedForeignId('driver_id');
            }
            foreach (['payment_method', 'offered_fare_egp'] as $column) {
                if (Schema::hasColumn('rides', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
