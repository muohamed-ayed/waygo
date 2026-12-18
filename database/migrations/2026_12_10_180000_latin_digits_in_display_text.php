<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Text that was written into the database with Arabic-Indic digits (station notes, the published
 * fare note) reads with Latin digits, like every number on the screens now does. Only characters
 * change: the words, the sentences and the numbers themselves stay exactly as they were, and a row
 * that already reads in Latin digits is left untouched by the same replacement.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        if (Schema::hasTable('stations') && Schema::hasColumn('stations', 'notes')) {
            DB::table('stations')->whereNotNull('notes')->update([
                'notes' => DB::raw("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(notes, '٠', '0'), '١', '1'), '٢', '2'), '٣', '3'), '٤', '4'), '٥', '5'), '٦', '6'), '٧', '7'), '٨', '8'), '٩', '9'), '٬', ','), '٫', '.')"),
            ]);
        }
        if (Schema::hasTable('intercity_routes') && Schema::hasColumn('intercity_routes', 'fare_note')) {
            DB::table('intercity_routes')->whereNotNull('fare_note')->update([
                'fare_note' => DB::raw("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(fare_note, '٠', '0'), '١', '1'), '٢', '2'), '٣', '3'), '٤', '4'), '٥', '5'), '٦', '6'), '٧', '7'), '٨', '8'), '٩', '9'), '٬', ','), '٫', '.')"),
            ]);
        }
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // The text reads the same either way; nothing is turned back.
    }
};
