<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A trip's service type must match the captain's registered vehicle. Records made before that rule
 * existed are flagged rather than rewritten: their money is already recorded and must not change.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        if (! Schema::hasColumn('rides', 'vehicle_mismatch')) {
            Schema::table('rides', function (Blueprint $table) {
                $table->boolean('vehicle_mismatch')->default(false)->after('is_demo');
            });
        }

        $scooterTypes = ['motorcycle'];

        DB::table('rides')
            ->join('users', 'users.id', '=', 'rides.driver_id')
            ->whereNotNull('rides.driver_id')
            ->where(function ($q) use ($scooterTypes) {
                // a car captain on a scooter trip
                $q->whereIn('rides.ride_type', $scooterTypes)->where('users.vehicle_type', '<>', 'scooter');
            })
            ->orWhere(function ($q) use ($scooterTypes) {
                // a scooter captain on a car trip
                $q->whereNotIn('rides.ride_type', $scooterTypes)->where('users.vehicle_type', 'scooter');
            })
            ->update(['rides.vehicle_mismatch' => true]);
    }

    /** Reverses the migration. */
    public function down(): void
    {
        if (Schema::hasColumn('rides', 'vehicle_mismatch')) {
            Schema::table('rides', function (Blueprint $table) {
                $table->dropColumn('vehicle_mismatch');
            });
        }
    }
};
