<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Captain turn queue at a station. A captain joins once, the head of the queue is the
 * only one who can open a trip, and claiming the turn is a conditional UPDATE so two
 * captains pressing at the same moment cannot both win.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        if (Schema::hasTable('station_queue_entries')) {
            return;
        }

        Schema::create('station_queue_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('station_id')->constrained('stations')->cascadeOnDelete();
            $table->foreignId('captain_id')->constrained('users')->cascadeOnDelete();
            // waiting -> current -> done, or skipped/left.
            $table->string('status', 16)->default('waiting')->index();
            $table->unsignedTinyInteger('active_flag')->nullable()->default(1);
            $table->dateTime('joined_at');
            $table->dateTime('called_at')->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->timestamps();

            $table->unique(['station_id', 'captain_id', 'active_flag']);
            $table->index(['station_id', 'status', 'joined_at']);
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::dropIfExists('station_queue_entries');
    }
};
