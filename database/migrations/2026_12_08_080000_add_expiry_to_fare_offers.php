<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An offer that nobody answers must not sit there for ever: it lapses, and the official
 * fare stands. The window is stamped on the row so both sides read the same deadline.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::table('fare_offers', function (Blueprint $table) {
            $table->timestamp('expires_at')->nullable()->after('responded_at');
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::table('fare_offers', function (Blueprint $table) {
            $table->dropColumn('expires_at');
        });
    }
};
