<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable();
            $table->string('national_id')->nullable();
            $table->string('driving_license')->nullable();
            $table->string('vehicle_details')->nullable();
            $table->string('verification_status')->default('pending');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'national_id', 'driving_license', 'vehicle_details', 'verification_status']);
        });
    }
};