<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * First-run guided tour.
 *
 * We store, per user, which role tours they have already finished or skipped
 * (e.g. {"passenger":"2026-12-04T14:00:00+02:00"}). A JSON column is used
 * instead of one boolean per role because roles can change (a rider can be
 * approved as a captain later and then deserves the captain tour).
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('tour_seen')->nullable()->after('phone_verified_at');
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('tour_seen');
        });
    }
};
