<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What the captain did with the rider's price: took it, or took the ride at the normal fare.
 * The rider's screen reads this to say which one happened instead of guessing.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        if (! Schema::hasColumn('rides', 'offer_outcome')) {
            Schema::table('rides', function (Blueprint $table) {
                $table->string('offer_outcome', 16)->nullable()->after('offered_fare_egp');
            });
        }

        DB::table('rides')->whereNotNull('offered_fare_egp')->whereNull('offer_outcome')->update(['offer_outcome' => 'pending']);
    }

    /** Reverses the migration. */
    public function down(): void
    {
        if (Schema::hasColumn('rides', 'offer_outcome')) {
            Schema::table('rides', function (Blueprint $table) {
                $table->dropColumn('offer_outcome');
            });
        }
    }
};
