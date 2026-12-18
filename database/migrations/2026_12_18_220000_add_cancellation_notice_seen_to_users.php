<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The cancelled-ride notice on the rider's home screen.
 *
 * A cancellation leaves a refund line and a receipt behind, and the notice that carries them was
 * shown on every visit until the day ran out: the rider could not get rid of it, and it sat over
 * the booking form. One timestamp on the account says when he last closed it, so a notice older
 * than that stays closed on every device, and the next cancellation still gets its own.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('cancellation_notice_seen_at')->nullable()->after('tour_seen');
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('cancellation_notice_seen_at');
        });
    }
};
