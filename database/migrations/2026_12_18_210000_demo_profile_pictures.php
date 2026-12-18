<?php

use Database\Seeders\DemoProfileSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * The demo accounts' pictures, on an install that was seeded before they existed.
 *
 * The demo captain wore a stock portrait of a stranger and his "my vehicle" page showed four
 * empty slots; his birthday was empty too. This puts the neutral avatar, the four vehicle photos
 * and the birthday on every demo account of an existing database, and a fresh seed does the same
 * through DemoProfileSeeder. Only rows that are missing are filled for the birthday, and the
 * pictures are always the demo ones, because that is the whole point of replacing them.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        (new DemoProfileSeeder())->run();
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // Nothing to undo: the pictures are the demo accounts' own, and the old ones are gone.
    }
};
