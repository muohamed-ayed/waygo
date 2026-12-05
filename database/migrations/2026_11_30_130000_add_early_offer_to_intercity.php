<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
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

    public function down(): void
    {
    }
};
