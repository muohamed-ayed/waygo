<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The price the app quoted before anyone haggled. Accepting a rider's offer overwrites fare_egp
 * with the agreed price, so without this the screen that shows "his offer vs the normal fare"
 * would print the same number twice.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        if (! Schema::hasColumn('rides', 'quoted_fare_egp')) {
            Schema::table('rides', function (Blueprint $table) {
                $table->decimal('quoted_fare_egp', 10, 2)->nullable()->after('offered_fare_egp');
            });
        }

        DB::table('rides')->whereNull('quoted_fare_egp')->update(['quoted_fare_egp' => DB::raw('fare_egp')]);
    }

    /** Reverses the migration. */
    public function down(): void
    {
        if (Schema::hasColumn('rides', 'quoted_fare_egp')) {
            Schema::table('rides', function (Blueprint $table) {
                $table->dropColumn('quoted_fare_egp');
            });
        }
    }
};
