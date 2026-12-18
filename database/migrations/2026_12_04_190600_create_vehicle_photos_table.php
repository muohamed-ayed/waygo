<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Captain vehicle photos (front / side / back). Files live on the private disk and are
 * only served through an authorised controller route, never from public/.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        if (Schema::hasTable('vehicle_photos')) {
            return;
        }

        Schema::create('vehicle_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('side', 10);
            $table->string('path', 255);
            $table->string('mime_type', 64);
            $table->unsignedInteger('byte_size');
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'side']);
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::dropIfExists('vehicle_photos');
    }
};
