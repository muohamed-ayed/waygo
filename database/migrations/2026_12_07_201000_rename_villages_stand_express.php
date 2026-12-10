<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The Dakhla village stand next to Express is «موقف القرى جنب إكسبريس»: the noun
 * carries its ال like the rest of the stands. Every screen prints the station row,
 * so renaming the row once is enough for the board, the lines table, the captain
 * header and the trips list.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('stations')
            ->where('name_ar', 'موقف قرى جنب إكسبريس')
            ->update(['name_ar' => 'موقف القرى جنب إكسبريس']);
    }

    public function down(): void
    {
        DB::table('stations')
            ->where('name_ar', 'موقف القرى جنب إكسبريس')
            ->update(['name_ar' => 'موقف قرى جنب إكسبريس']);
    }
};
