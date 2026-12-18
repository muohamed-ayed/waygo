<?php
/** Migration: creates the zones table and its relation to rides. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        if (Schema::hasTable('zones')) {
            return;
        }

        Schema::create('zones', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name_ar');
            $table->string('name_en');
            $table->text('description')->nullable();
            $table->decimal('center_lat', 10, 7);
            $table->decimal('center_lng', 10, 7);
            $table->unsignedTinyInteger('default_zoom')->default(11);
            $table->decimal('bbox_north', 10, 7);
            $table->decimal('bbox_south', 10, 7);
            $table->decimal('bbox_east', 10, 7);
            $table->decimal('bbox_west', 10, 7);
            $table->json('geojson')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::dropIfExists('zones');
    }
};
