<?php
/** Migration: creates the platform settings table. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /** Applies the migration. */
    public function up(): void
    {
        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->decimal('base_fare_egp', 8, 2)->default(20);
            $table->decimal('per_km_egp', 8, 2)->default(18);
            $table->decimal('minimum_fare_egp', 8, 2)->default(30);
            $table->decimal('commission_rate', 5, 2)->default(15);
            $table->timestamps();
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::dropIfExists('platform_settings');
    }
};
