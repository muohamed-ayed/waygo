<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A rider's turn at a station for one destination.
 *
 * He arrives, registers his turn and sees how many people are ahead of him. Joining puts him at
 * the end; his position is the number of waiting turns that joined before his. No tiers, no
 * scoring, nothing but arrival order.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        if (! Schema::hasTable('station_turns')) {
            Schema::create('station_turns', function (Blueprint $table) {
                $table->id();
                $table->foreignId('station_id')->constrained('stations')->cascadeOnDelete();
                $table->foreignId('to_station_id')->constrained('stations')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('status', 12)->default('waiting');
                $table->timestamp('joined_at');
                $table->timestamp('served_at')->nullable();
                $table->timestamps();
                $table->index(['station_id', 'to_station_id', 'status']);
                $table->index(['user_id', 'status']);
            });
        }
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::dropIfExists('station_turns');
    }
};
