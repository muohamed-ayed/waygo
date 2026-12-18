<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The SOS feature was removed from the product: drop its columns where an older install still has them. */
    public function up(): void
    {
        foreach (['sos_at', 'sos_resolved_at', 'sos_lat', 'sos_lng'] as $column) {
            if (Schema::hasColumn('rides', $column)) {
                Schema::table('rides', fn (Blueprint $table) => $table->dropColumn($column));
            }
        }
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // Nothing to restore: the feature no longer exists.
    }
};
