<?php
/** Migration: adds the driver's live location columns. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /** Applies the migration. */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'current_lat')) $table->decimal('current_lat', 10, 7)->nullable();
            if (!Schema::hasColumn('users', 'current_lng')) $table->decimal('current_lng', 10, 7)->nullable();
            if (!Schema::hasColumn('users', 'location_updated_at')) $table->timestamp('location_updated_at')->nullable();
            if (!Schema::hasColumn('users', 'is_online')) $table->boolean('is_online')->default(false);
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['current_lat', 'current_lng', 'location_updated_at', 'is_online'] as $column) {
                if (Schema::hasColumn('users', $column)) $table->dropColumn($column);
            }
        });
    }
};
