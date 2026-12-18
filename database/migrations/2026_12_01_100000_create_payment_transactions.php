<?php
/** Migration: creates the payment transactions table. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::create('payment_transactions', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 32)->unique();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('purpose', 24);
            $t->foreignId('ride_id')->nullable()->constrained()->nullOnDelete();
            $t->string('method', 16);
            $t->string('driver', 16)->default('simulated');
            $t->decimal('amount_egp', 10, 2);
            $t->string('status', 24)->default('pending');
            $t->string('stage', 24)->default('start');
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->string('payer_hint', 40)->nullable();
            $t->string('failure_reason', 120)->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamp('refunded_at')->nullable();
            $t->timestamps();
            $t->index(['status', 'created_at']);
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
    }
};
