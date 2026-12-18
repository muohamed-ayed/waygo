<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        if (! Schema::hasTable('desert_journeys')) {
            Schema::create('desert_journeys', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('driver_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('corridor', 40);
                $table->string('token', 40)->unique();
                $table->string('status', 20)->default('requested');
                $table->timestamp('depart_at');
                $table->unsignedInteger('distance_m')->default(0);
                $table->unsignedInteger('duration_s')->default(0);
                $table->boolean('route_ok')->default(false);
                $table->longText('geometry')->nullable();
                $table->boolean('stalled')->default(false);
                $table->boolean('is_demo')->default(false);
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
                $table->index(['status', 'depart_at']);
            });
        }
        if (! Schema::hasTable('desert_checkpoints')) {
            Schema::create('desert_checkpoints', function (Blueprint $table) {
                $table->id();
                $table->foreignId('journey_id')->constrained('desert_journeys')->cascadeOnDelete();
                $table->unsignedTinyInteger('seq');
                $table->string('name_ar', 80);
                $table->string('name_en', 80);
                $table->string('kind', 12)->default('town');
                $table->decimal('lat', 9, 6);
                $table->decimal('lng', 9, 6);
                $table->decimal('km', 7, 1)->default(0);
                $table->timestamp('eta_at');
                $table->timestamp('reached_at')->nullable();
                $table->index(['journey_id', 'seq']);
            });
        }
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // Children first: intercity_bookings references intercity_departures, and
        // desert_checkpoints references desert_journeys.
        Schema::dropIfExists('desert_checkpoints');
        Schema::dropIfExists('desert_journeys');
    }
};
