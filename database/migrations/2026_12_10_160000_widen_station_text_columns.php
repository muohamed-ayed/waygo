<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The coordinates file carries the reasoning behind a point ("low (name match to one business
 * pin only; near Farafra town)"), which is longer than the 12 characters the column allowed.
 * SQLite ignores a length, MySQL does not: the seed stopped with "Data too long" (1406).
 * The columns are widened to fit what the file actually says, and the seeder clamps to these.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::table('stations', function (Blueprint $table) {
            $table->string('coord_confidence', 120)->nullable()->change();
            $table->string('coord_source', 160)->nullable()->change();
            $table->string('notes', 512)->nullable()->change();
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // Narrowing back would cut the text; the values stay as they are.
    }
};
