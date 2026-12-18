<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A line with no published fare carries no price at all, so the seat price can be empty. */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::table('intercity_routes', function (Blueprint $table) {
            $table->decimal('seat_price_egp', 10, 2)->nullable()->change();
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // proof variant: keep it nullable, 40 rows carry NULL
    }
};
