<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Safari was removed from the project. The table is dropped from any database that ran before
 * this, and its original migration was deleted, so it is never created again on a new install.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::dropIfExists('safari_bookings');
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // No rollback: the feature is gone from the code.
    }
};
