<?php

use App\Support\Cities;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * "Kharga stand" everywhere.
 *
 * A centre stand used to carry its registry name ("the new regional terminal in Kharga city"),
 * which ran across three lines on a phone and reads like an address, not a place. The app names
 * centre stands by their town now, and this puts the same short name on the rows an existing
 * database already holds, so a machine that has been seeded before does not keep showing the
 * sentence.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        $stands = DB::table('stations')
            ->where('kind', 'center')
            ->where('is_active', true)
            ->whereNotNull('city')
            ->get(['id', 'name_ar', 'city']);

        foreach ($stands as $stand) {
            $short = 'موقف ' . Cities::label($stand->city);
            $name = trim((string) $stand->name_ar);

            if ($name === $short) {
                continue;
            }

            // Only the registry sentences are rewritten: a name somebody chose on purpose stays.
            if (! preg_match('/الموقف الإقليمي|موقف سيارات الأجرة|بمدينة/u', $name)) {
                continue;
            }

            DB::table('stations')->where('id', $stand->id)->update(['name_ar' => $short, 'updated_at' => now()]);
        }
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // The old registry names are not restored: nothing reads them, and the short ones are right.
    }
};
