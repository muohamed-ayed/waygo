<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        if (! Schema::hasTable('promo_codes')) {
            Schema::create('promo_codes', function (Blueprint $table) {
                $table->id();
                $table->string('code', 32)->unique();
                $table->string('type', 10)->default('percent'); // percent | fixed
                $table->decimal('value', 8, 2);
                $table->decimal('max_discount_egp', 8, 2)->nullable();
                $table->unsignedInteger('max_uses')->nullable();
                $table->unsignedInteger('used_count')->default(0);
                $table->timestamp('expires_at')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // Starter codes for the demo (admins can change or stop them from the dashboard).
        DB::table('promo_codes')->insertOrIgnore([
            ['code' => 'WELCOME', 'type' => 'percent', 'value' => 15, 'max_discount_egp' => 30, 'max_uses' => null, 'used_count' => 0, 'expires_at' => null, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'WAYGO10', 'type' => 'fixed', 'value' => 10, 'max_discount_egp' => null, 'max_uses' => null, 'used_count' => 0, 'expires_at' => null, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        if (! Schema::hasTable('ride_messages')) {
            Schema::create('ride_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ride_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('body', 500);
                $table->timestamps();
                $table->index(['ride_id', 'id']);
            });
        }

        Schema::table('rides', function (Blueprint $table) {
            if (! Schema::hasColumn('rides', 'promo_code')) {
                $table->string('promo_code', 32)->nullable();
                $table->decimal('discount_egp', 8, 2)->default(0);
            }
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::table('rides', function (Blueprint $table) {
            foreach (['promo_code', 'discount_egp'] as $column) {
                if (Schema::hasColumn('rides', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
        Schema::dropIfExists('ride_messages');
        Schema::dropIfExists('promo_codes');
    }
};
