<?php

use App\Models\Station;
use Illuminate\Database\Migrations\Migration;

/** The stand is a village stand, so its name says so: «موقف القرى جنب إكسبريس». */
return new class extends Migration
{
    public function up(): void
    {
        Station::where('slug', 'mut-villages-station')
            ->where('name_ar', 'موقف جنب إكسبريس')
            ->update(['name_ar' => 'موقف القرى جنب إكسبريس', 'name_en' => 'Village stand next to Express']);
    }

    public function down(): void
    {
        // The clearer name stays.
    }
};
