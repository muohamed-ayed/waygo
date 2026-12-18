<?php
/** Migration: adds the start confirmation and the unpaid cancellation columns. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::table('rides', function (Blueprint $table) {
            if (! Schema::hasColumn('rides', 'start_requested_at')) {
                $table->timestamp('start_requested_at')->nullable();
            }
            if (! Schema::hasColumn('rides', 'cancel_fee_unpaid_egp')) {
                $table->decimal('cancel_fee_unpaid_egp', 10, 2)->default(0);
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'unpaid_cancel_count')) {
                $table->unsignedSmallInteger('unpaid_cancel_count')->default(0);
            }
            if (! Schema::hasColumn('users', 'unpaid_cancel_egp')) {
                $table->decimal('unpaid_cancel_egp', 10, 2)->default(0);
            }
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::table('rides', function (Blueprint $table) {
            if (Schema::hasColumn('rides', 'start_requested_at')) {
                $table->dropColumn('start_requested_at');
            }
            if (Schema::hasColumn('rides', 'cancel_fee_unpaid_egp')) {
                $table->dropColumn('cancel_fee_unpaid_egp');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'unpaid_cancel_count')) {
                $table->dropColumn('unpaid_cancel_count');
            }
            if (Schema::hasColumn('users', 'unpaid_cancel_egp')) {
                $table->dropColumn('unpaid_cancel_egp');
            }
        });
    }
};
