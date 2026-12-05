<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('safari_bookings')) {
            return;
        }
        Schema::create('safari_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('tour_slug', 60);
            $table->date('trip_date');
            $table->unsignedTinyInteger('party_size')->default(2);
            $table->string('pickup', 160);
            $table->string('phone', 20);
            $table->string('notes', 400)->nullable();
            $table->unsignedInteger('estimate_egp');
            $table->string('status', 20)->default('requested');
            $table->string('admin_note', 300)->nullable();
            $table->boolean('is_demo')->default(false);
            $table->timestamps();
            $table->index(['status', 'trip_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('safari_bookings');
    }
};
