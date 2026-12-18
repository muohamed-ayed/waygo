<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The fare between two stands is fixed: no band, no offer, no counter.
 *
 * Bargaining belongs to the in-city ride, which has its own tables. A seat between a
 * centre and a village or between two centres has one price, so the band columns, the
 * two switches and the offer table all go.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::dropIfExists('fare_offers');

        if (Schema::hasColumn('intercity_routes', 'min_fare_egp')) {
            Schema::table('intercity_routes', function (Blueprint $table) {
                $table->dropColumn(['min_fare_egp', 'max_fare_egp']);
            });
        }

        foreach (['negotiation_enabled', 'negotiation_auto_accept'] as $column) {
            if (Schema::hasColumn('platform_settings', $column)) {
                Schema::table('platform_settings', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::table('intercity_routes', function (Blueprint $table) {
            $table->decimal('min_fare_egp', 8, 2)->nullable()->after('seat_price_egp');
            $table->decimal('max_fare_egp', 8, 2)->nullable()->after('min_fare_egp');
        });

        Schema::table('platform_settings', function (Blueprint $table) {
            $table->boolean('negotiation_enabled')->default(true);
            $table->boolean('negotiation_auto_accept')->default(false);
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
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->unique(['trip_id', 'user_id']);
        });
    }
};
