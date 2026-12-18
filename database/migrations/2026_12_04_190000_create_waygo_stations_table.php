<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Boarding stations (markaz taxi stands) and village stops used by the intercity
 * microbus service. One row per real place a rider can walk to and board.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        if (Schema::hasTable('stations')) {
            return;
        }

        Schema::create('stations', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 64)->unique();
            $table->string('name_ar', 120);
            $table->string('name_en', 120);
            // Markaz key, same values as App\Support\Cities (El Kharga, Dakhla, ...).
            $table->string('city', 32)->index();
            // center = markaz taxi stand, village = village stop or road-side boarding point.
            $table->string('kind', 16)->default('center');
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(100);
            $table->string('notes', 255)->nullable();
            $table->timestamps();
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::dropIfExists('stations');
    }
};
