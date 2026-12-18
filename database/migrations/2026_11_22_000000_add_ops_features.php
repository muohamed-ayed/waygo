<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive only: lifecycle timestamps for rides, driver heading, database notifications.
 * Safe to run with a plain `php artisan migrate` — nothing is dropped or rewritten.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::table('rides', function (Blueprint $table) {
            foreach (['accepted_at', 'arrived_at', 'started_at', 'cancelled_at'] as $col) {
                if (! Schema::hasColumn('rides', $col)) {
                    $table->timestamp($col)->nullable();
                }
            }
            if (! Schema::hasColumn('rides', 'route_provider')) {
                // 'osrm' = distance measured on the road network, 'estimate' = approximate fallback
                $table->string('route_provider', 20)->nullable();
            }
        });

        Schema::table('rides', function (Blueprint $table) {
            $table->index(['status', 'city'], 'rides_status_city_index');
        });

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'heading')) {
                $table->unsignedSmallInteger('heading')->nullable();
            }
        });

        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::dropIfExists('notifications');

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'heading')) {
                $table->dropColumn('heading');
            }
        });

        Schema::table('rides', function (Blueprint $table) {
            $table->dropIndex('rides_status_city_index');
            foreach (['accepted_at', 'arrived_at', 'started_at', 'cancelled_at', 'route_provider'] as $col) {
                if (Schema::hasColumn('rides', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
