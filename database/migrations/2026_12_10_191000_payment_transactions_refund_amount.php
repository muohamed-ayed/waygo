<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A refund has to say how much went back, not only that it happened. */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        if (! Schema::hasTable('payment_transactions') || Schema::hasColumn('payment_transactions', 'refund_egp')) {
            return;
        }

        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->decimal('refund_egp', 10, 2)->nullable()->after('amount_egp');
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        if (Schema::hasColumn('payment_transactions', 'refund_egp')) {
            Schema::table('payment_transactions', function (Blueprint $table) {
                $table->dropColumn('refund_egp');
            });
        }
    }
};
