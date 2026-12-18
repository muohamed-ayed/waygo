<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::create("rides", function (Blueprint $table) {
            $table->id();
            $table->foreignId("user_id")->constrained()->cascadeOnDelete();
            $table->string("city"); // El Kharga or Dakhla
            $table->string("pickup_point");
            $table->string("dropoff_point");
            $table->decimal("distance_km", 8, 2)->default(0);
            $table->decimal("fare_egp", 8, 2)->default(0);
            $table->enum("status", ["pending", "accepted", "completed", "cancelled"])->default("pending");
            $table->timestamps();
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::dropIfExists("rides");
    }
};

