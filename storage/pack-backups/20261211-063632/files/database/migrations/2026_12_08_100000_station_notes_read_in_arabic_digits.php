<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The seeded station note carried Latin digits ("المساحة 9,316.5 م²") on an Arabic screen,
 * and a database seeded before the seeder was fixed keeps them. Converting the stored text
 * once means the page reads the same whether the row was seeded before or after the fix.
 */
return new class extends Migration
{
    public function up(): void
    {
        $map = ['0' => '٠', '1' => '١', '2' => '٢', '3' => '٣', '4' => '٤', '5' => '٥', '6' => '٦', '7' => '٧', '8' => '٨', '9' => '٩'];

        DB::table('stations')->whereNotNull('notes')->orderBy('id')->each(function ($row) use ($map) {
            $converted = strtr((string) $row->notes, $map);

            if ($converted !== $row->notes) {
                DB::table('stations')->where('id', $row->id)->update(['notes' => $converted]);
            }
        });
    }

    public function down(): void
    {
        // The text is display copy; there is nothing to restore.
    }
};
