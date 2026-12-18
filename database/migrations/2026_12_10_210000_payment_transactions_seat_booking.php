<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An intercity deposit paid from the wallet is a payment row of its own, and a refund has to
 * find that row again: the booking it belongs to is what ties them together.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        if (! Schema::hasTable('payment_transactions') || Schema::hasColumn('payment_transactions', 'seat_booking_id')) {
            return;
        }

        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->foreignId('seat_booking_id')->nullable()->after('ride_id')
                ->constrained('seat_bookings')->nullOnDelete();
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        if (! Schema::hasColumn('payment_transactions', 'seat_booking_id')) {
            return;
        }

        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('seat_booking_id');
        });
    }
};
