<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Annual membership card: one per user, gives a discount on the booking fee and
 * collects a stamp per completed trip (six stamps = one free seat, simulated).
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        if (Schema::hasTable('membership_cards')) {
            return;
        }

        Schema::create('membership_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('card_no', 20)->unique();
            $table->string('status', 16)->default('active');
            $table->date('starts_on');
            $table->date('expires_on');
            $table->decimal('discount_pct', 5, 2)->default(10);
            $table->unsignedInteger('rides_count')->default(0);
            $table->unsignedTinyInteger('stamps')->default(0);
            $table->timestamps();
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::dropIfExists('membership_cards');
    }
};
