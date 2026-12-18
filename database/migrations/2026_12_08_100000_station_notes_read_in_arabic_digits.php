<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Obsolete: the interface prints Latin digits everywhere now, so station notes keep the digits the
 * seeder writes. The migration stays in the history and does nothing.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        // Nothing to do: notes are stored with Latin digits.
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // Nothing to restore.
    }
};
