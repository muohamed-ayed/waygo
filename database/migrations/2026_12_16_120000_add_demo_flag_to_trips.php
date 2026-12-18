<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A departure the demo data puts on the board is not a trip a captain opened. The flag tells the
 * two apart: his console shows him the car he opened, and a seeded car stays on the rider board
 * without ever appearing as the trip he is driving.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::table('trips', function (Blueprint $table) {
            if (! Schema::hasColumn('trips', 'is_demo')) {
                $table->boolean('is_demo')->default(false)->index();
            }
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::table('trips', function (Blueprint $table) {
            if (Schema::hasColumn('trips', 'is_demo')) {
                $table->dropColumn('is_demo');
            }
        });
    }
};
