<?php
/** Migration: adds the is_demo flag to the rows the demo data creates. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'is_demo')) {
                $table->boolean('is_demo')->default(false);
            }
        });
        Schema::table('rides', function (Blueprint $table) {
            if (! Schema::hasColumn('rides', 'is_demo')) {
                $table->boolean('is_demo')->default(false);
            }
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'is_demo')) {
                $table->dropColumn('is_demo');
            }
        });
        Schema::table('rides', function (Blueprint $table) {
            if (Schema::hasColumn('rides', 'is_demo')) {
                $table->dropColumn('is_demo');
            }
        });
    }
};
