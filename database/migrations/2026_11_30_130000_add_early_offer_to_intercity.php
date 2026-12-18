<?php
/** Migration: adds the early booking offer to the intercity departures. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        if (! Schema::hasColumn('intercity_departures', 'offer_state')) {
            Schema::table('intercity_departures', function (Blueprint $table) {
                $table->decimal('offer_price', 8, 2)->nullable();
                $table->string('offer_state', 10)->nullable();
                $table->decimal('early_price', 8, 2)->nullable();
            });
            Schema::table('intercity_bookings', function (Blueprint $table) {
                $table->string('offer_response', 10)->nullable();
            });
        }
    }

    /** Reverses the migration. */
    public function down(): void
    {
    }
};
