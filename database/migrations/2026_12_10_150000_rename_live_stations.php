<?php

use Database\Seeders\StationNamesSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        (new StationNamesSeeder())->run();
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // The old registry names live in NewValleySeeder.
    }
};
