<?php
/** Migration: adds the unpaid fare balance to users. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'unpaid_fare_egp')) {
                $table->decimal('unpaid_fare_egp', 10, 2)->default(0);
            }
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'unpaid_fare_egp')) {
                $table->dropColumn('unpaid_fare_egp');
            }
        });
    }
};
