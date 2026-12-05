<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('rides', 'landmark_image')) {
            Schema::table('rides', fn (Blueprint $table) => $table->dropColumn('landmark_image'));
        }
    }

    public function down(): void
    {
    }
};
