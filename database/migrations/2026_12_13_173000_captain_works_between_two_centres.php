<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A centres captain drives between two centres, and that pair belongs to his account.
 *
 * He does not pick from every stand in the governorate: Dakhla to Kharga is his line, and the
 * console offers that line in both directions, from whichever end he is standing at.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('partner_station_id')->nullable()->after('home_station_id');
        });

        $dakhla = DB::table('stations')->where('slug', 'mut-station')->value('id');
        $kharga = DB::table('stations')->where('slug', 'kharga-regional-station')->value('id');

        if ($dakhla && $kharga) {
            DB::table('users')->where('email', 'centers@waygo.test')->update([
                'home_station_id' => $dakhla,
                'partner_station_id' => $kharga,
            ]);
        }
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('partner_station_id');
        });
    }
};
