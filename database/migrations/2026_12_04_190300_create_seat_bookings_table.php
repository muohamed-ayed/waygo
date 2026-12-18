<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A rider's seat on one trip.
 *
 * Three database constraints carry the concurrency guarantee:
 *  - unique(trip_id, seat_no): one live booking per seat number;
 *  - unique(trip_id, user_id, active_flag): one live booking per rider per trip
 *    (cancelled rows store NULL in active_flag, and NULLs never collide);
 *  - unique(user_id, idempotency_key): a double-clicked submit returns the same booking.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        if (Schema::hasTable('seat_bookings')) {
            return;
        }

        Schema::create('seat_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained('trips')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('seat_no')->nullable();
            // held = seat reserved, payment pending; confirmed = deposit paid; boarded = code checked.
            $table->string('status', 20)->default('held')->index();
            // 1 while the booking holds a seat, NULL once cancelled/expired (unique index trick).
            $table->unsignedTinyInteger('active_flag')->nullable()->default(1);
            $table->string('pickup_kind', 16)->default('station');
            $table->string('pickup_label', 160)->nullable();
            $table->decimal('pickup_lat', 10, 7)->nullable();
            $table->decimal('pickup_lng', 10, 7)->nullable();
            $table->unsignedSmallInteger('pickup_sequence')->default(0);
            $table->decimal('seat_price_egp', 8, 2);
            $table->decimal('fee_egp', 8, 2)->default(0);
            $table->decimal('discount_egp', 8, 2)->default(0);
            $table->decimal('deposit_egp', 8, 2)->default(0);
            $table->decimal('paid_egp', 8, 2)->default(0);
            $table->decimal('refunded_egp', 8, 2)->default(0);
            $table->string('boarding_code', 8);
            $table->string('idempotency_key', 64)->nullable();
            $table->dateTime('hold_expires_at')->nullable();
            $table->dateTime('confirmed_at')->nullable();
            $table->dateTime('boarded_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->string('cancel_reason', 32)->nullable();
            $table->timestamps();

            $table->unique(['trip_id', 'seat_no']);
            $table->unique(['trip_id', 'user_id', 'active_flag']);
            $table->unique(['user_id', 'idempotency_key']);
            $table->index(['status', 'hold_expires_at']);
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::dropIfExists('seat_bookings');
    }
};
