<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The car is part of the captain's account, not a choice he makes at the stand every time.
 *
 * تيربو seats 15 and عادي seats 14, so the seats follow the car he registered with.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('vehicle_class', 12)->nullable()->after('vehicle_capacity');
        });

        DB::table('users')->where('email', 'centers@waygo.test')->update([
            'vehicle_class' => 'turbo',
            'vehicle_capacity' => 15,
        ]);

        DB::table('users')->where('email', 'villages@waygo.test')->update([
            'vehicle_class' => 'regular',
            'vehicle_capacity' => 14,
        ]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('vehicle_class');
        });
    }
};
