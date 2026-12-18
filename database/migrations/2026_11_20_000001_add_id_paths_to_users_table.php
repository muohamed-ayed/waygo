<?php
/** Migration: adds the paths of the user's ID document pictures. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'id_front_path')) {
                $table->string('id_front_path')->nullable();
            }
            if (!Schema::hasColumn('users', 'id_back_path')) {
                $table->string('id_back_path')->nullable()->after('id_front_path');
            }
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['id_front_path', 'id_back_path']);
        });
    }
};