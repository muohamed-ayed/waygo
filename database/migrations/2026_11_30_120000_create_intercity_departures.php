<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        if (! Schema::hasTable('intercity_departures')) {
            Schema::create('intercity_departures', function (Blueprint $table) {
                $table->id();
                $table->string('corridor', 40);
                $table->timestamp('depart_at');
                $table->string('kind', 12)->default('scheduled');
                $table->string('status', 12)->default('open');
                $table->unsignedTinyInteger('seats_total')->default(15);
                $table->foreignId('driver_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('journey_id')->nullable()->constrained('desert_journeys')->nullOnDelete();
                $table->string('station', 120)->nullable();
                $table->boolean('is_demo')->default(false);
                $table->timestamps();
                $table->index(['status', 'depart_at']);
            });
        }
        if (! Schema::hasTable('intercity_bookings')) {
            Schema::create('intercity_bookings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('departure_id')->constrained('intercity_departures')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->unsignedTinyInteger('seats');
                $table->decimal('price_per_seat', 8, 2);
                $table->string('status', 12)->default('booked');
                $table->timestamps();
                $table->index(['departure_id', 'status']);
            });
        }
        if (! Schema::hasColumn('desert_journeys', 'last_lat')) {
            Schema::table('desert_journeys', function (Blueprint $table) {
                $table->decimal('last_lat', 9, 6)->nullable();
                $table->decimal('last_lng', 9, 6)->nullable();
                $table->timestamp('last_pos_at')->nullable();
            });
        }
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // Children first: intercity_bookings references intercity_departures, and
        // desert_checkpoints references desert_journeys.
        Schema::dropIfExists('intercity_bookings');
        Schema::dropIfExists('intercity_departures');
    }
};
