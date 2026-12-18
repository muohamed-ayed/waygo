<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Every fare carries the tariff it came from and the date that tariff was published. */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::table('intercity_routes', function (Blueprint $table) {
            if (! Schema::hasColumn('intercity_routes', 'fare_date')) {
                $table->date('fare_date')->nullable()->after('fare_source');
            }
            if (! Schema::hasColumn('intercity_routes', 'fare_source_url')) {
                $table->string('fare_source_url', 300)->nullable()->after('fare_date');
            }
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::table('intercity_routes', function (Blueprint $table) {
            $table->dropColumn(['fare_date', 'fare_source_url']);
        });
    }
};
