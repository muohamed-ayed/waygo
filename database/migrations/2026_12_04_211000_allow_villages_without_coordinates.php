<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A village name is real data even when no published point exists for it. The
 * research found points for 98 of 119 units; the other 21 are loaded with null
 * coordinates instead of an estimate. Such a row is never active, so it can never
 * be routed to, and it shows the gap instead of hiding it.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::table('stations', function (Blueprint $table) {
            $table->decimal('lat', 10, 7)->nullable()->change();
            $table->decimal('lng', 10, 7)->nullable()->change();
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // proof variant: keep them nullable, 58 stations carry NULL
    }
};
