<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'phone_verified_at')) {
                $table->timestamp('phone_verified_at')->nullable();
                $table->string('phone_otp_hash')->nullable();
                $table->timestamp('phone_otp_expires_at')->nullable();
                $table->unsignedTinyInteger('phone_otp_attempts')->default(0);
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone_verified_at', 'phone_otp_hash', 'phone_otp_expires_at', 'phone_otp_attempts']);
        });
    }
};
