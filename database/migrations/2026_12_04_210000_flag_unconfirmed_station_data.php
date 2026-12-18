<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Village rows come from published research (CAPMAS 2017 lists plus OSM/Wikidata
 * points), not from an official file handed over by the governorate. They are
 * loaded so the app has the real names, and every row says so: is_unconfirmed
 * marks it, and source_note keeps where the point came from and how sure we are.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::table('stations', function (Blueprint $table) {
            $table->boolean('is_unconfirmed')->default(false)->after('is_active');
            $table->string('source_note', 180)->nullable()->after('is_unconfirmed');
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::table('stations', function (Blueprint $table) {
            $table->dropColumn(['is_unconfirmed', 'source_note']);
        });
    }
};
