<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The two Dakhla village stands get their real names.
 *
 * The riders name a stand by the landmark it sits beside, so «موقف جنب الاسم» told nobody
 * anything and «موقف القرى جنب إكسبريس» read as a different stand from the one he means.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('stations')->where('slug', 'mut-villages-station-name')->update([
            'name_ar' => 'موقف القرى بجانب القسم',
            'name_en' => 'Villages stand by the police station',
        ]);

        DB::table('stations')->where('slug', 'mut-villages-station')->update([
            'name_ar' => 'موقف القرى بجانب إكسبريس',
            'name_en' => 'Villages stand by Express',
        ]);
    }

    public function down(): void
    {
        DB::table('stations')->where('slug', 'mut-villages-station-name')->update(['name_ar' => 'موقف جنب الاسم']);
        DB::table('stations')->where('slug', 'mut-villages-station')->update(['name_ar' => 'موقف القرى جنب إكسبريس']);
    }
};
