<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Every village stand is named "the villages stand ...": the noun keeps its definite article.
 * One pass over the station rows fixes the ones written without it, and the seeders write the
 * same string.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        DB::table('stations')
            ->where('name_ar', 'like', 'موقف قرى%')
            ->orderBy('id')
            ->each(function ($row) {
                DB::table('stations')->where('id', $row->id)->update([
                    'name_ar' => 'موقف القرى' . mb_substr($row->name_ar, mb_strlen('موقف قرى')),
                ]);
            });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // The corrected names stay: the old spelling was the mistake.
    }
};
