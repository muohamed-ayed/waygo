<?php
/** Migration: drops the landmark image column from rides. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        if (Schema::hasColumn('rides', 'landmark_image')) {
            Schema::table('rides', fn (Blueprint $table) => $table->dropColumn('landmark_image'));
        }
    }

    /** Reverses the migration. */
    public function down(): void
    {
    }
};
