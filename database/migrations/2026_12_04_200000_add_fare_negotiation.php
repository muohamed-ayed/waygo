<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fare negotiation on intercity lines.
 *
 * Each line can carry an admin-set minimum and maximum band. A rider may offer a
 * price inside that band; the captain (or admin) may counter once; the rider then
 * accepts or declines. When both band columns are null the line does not negotiate
 * and the fixed seat price stays the only price, so nothing changes for old data.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::table('intercity_routes', function (Blueprint $table) {
            $table->decimal('min_fare_egp', 8, 2)->nullable()->after('seat_price_egp');
            $table->decimal('max_fare_egp', 8, 2)->nullable()->after('min_fare_egp');
        });

        Schema::table('platform_settings', function (Blueprint $table) {
            // Off by default on a fresh install: negotiation is opt-in per line anyway.
            $table->boolean('negotiation_enabled')->default(true)->after('membership_discount_pct');
            // The captain answers, the rider accepts: an offer never accepts itself.
            $table->boolean('negotiation_auto_accept')->default(false)->after('negotiation_enabled');
        });

        Schema::create('fare_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('route_id')->nullable()->constrained('intercity_routes')->nullOnDelete();
            $table->decimal('offered_egp', 8, 2);
            $table->decimal('counter_egp', 8, 2)->nullable();
            $table->decimal('final_egp', 8, 2)->nullable();
            $table->string('status', 16)->default('pending');
            $table->boolean('counter_used')->default(false);
            $table->string('note', 160)->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            // One negotiation per rider per trip: a second offer updates the first,
            // so a rider can never open two competing prices on the same seat.
            $table->unique(['trip_id', 'user_id']);
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::dropIfExists('fare_offers');

        Schema::table('platform_settings', function (Blueprint $table) {
            $table->dropColumn(['negotiation_enabled', 'negotiation_auto_accept']);
        });

        Schema::table('intercity_routes', function (Blueprint $table) {
            $table->dropColumn(['min_fare_egp', 'max_fare_egp']);
        });
    }
};
