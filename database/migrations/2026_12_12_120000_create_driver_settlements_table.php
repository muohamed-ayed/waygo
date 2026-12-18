<?php
/** Migration: creates the driver settlements table. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        if (Schema::hasTable('driver_settlements')) {
            return;
        }

        Schema::create('driver_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('rides_count')->default(0);
            $table->decimal('cash_egp', 10, 2)->default(0);
            $table->decimal('commission_egp', 10, 2)->default(0);
            $table->decimal('net_egp', 10, 2)->default(0);
            $table->timestamp('from_at')->nullable();
            $table->timestamp('to_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::dropIfExists('driver_settlements');
    }
};
