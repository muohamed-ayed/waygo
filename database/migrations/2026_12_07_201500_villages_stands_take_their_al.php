<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Every village stand is named «موقف القرى …»: the noun keeps its ال. One pass over the
 * station rows fixes the ones written without it, and the seeders write the same string.
 */
return new class extends Migration
{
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

    public function down(): void
    {
        // The corrected names stay: the old spelling was the mistake.
    }
};
