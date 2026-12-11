<?php

use Database\Seeders\StationNamesSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new StationNamesSeeder())->run();
    }

    public function down(): void
    {
        // The old registry names live in NewValleySeeder.
    }
};
