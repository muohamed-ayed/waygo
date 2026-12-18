<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Balat belongs to the villages, not the centers (corrected by the team). Additive: only the one
 * Balat row is touched, nothing is deleted, and the fares and routes that point at it stay as they are.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        DB::table('stations')->where('slug', 'balat-station')->update([
            'kind' => 'village',
            'name_ar' => 'بلاط',
            'name_en' => 'Balat',
            'notes' => 'قرية على طريق الخارجة–الداخلة. تتبع القرى، والراكب اللي بيخرج من بلاط بيركب من موقف القرى.',
        ]);
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // Intentionally empty: the previous label was a classification error.
    }
};
