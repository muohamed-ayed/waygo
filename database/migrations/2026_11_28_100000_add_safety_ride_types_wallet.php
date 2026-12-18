<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::table('rides', function (Blueprint $table) {
            if (! Schema::hasColumn('rides', 'ride_type')) {
                $table->string('ride_type', 20)->default('economy');
            }
            if (! Schema::hasColumn('rides', 'share_token')) {
                $table->string('share_token', 40)->nullable()->unique();
            }
            if (! Schema::hasColumn('rides', 'cancel_fee_egp')) {
                $table->decimal('cancel_fee_egp', 8, 2)->default(0);
            }
            if (! Schema::hasColumn('rides', 'wallet_paid')) {
                $table->boolean('wallet_paid')->default(false);
            }
        });

        Schema::table('platform_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('platform_settings', 'cancellation_fee_egp')) {
                $table->decimal('cancellation_fee_egp', 8, 2)->default(10);
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'wallet_balance_egp')) {
                $table->decimal('wallet_balance_egp', 10, 2)->default(0);
            }
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // A unique index on share_token keeps the column alive: SQLite refuses the drop while
        // the index still points at it, and MySQL would drop the column and leave the index.
        try {
            Schema::table('rides', function (Blueprint $table) {
                $table->dropUnique('rides_share_token_unique');
            });
        } catch (\Throwable $e) {
            // No such index on this database: nothing to undo.
        }

        Schema::table('rides', function (Blueprint $table) {
            foreach (['ride_type', 'wallet_paid', 'share_token', 'cancel_fee_egp'] as $column) {
                if (Schema::hasColumn('rides', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('platform_settings', function (Blueprint $table) {
            if (Schema::hasColumn('platform_settings', 'cancellation_fee_egp')) {
                $table->dropColumn('cancellation_fee_egp');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'wallet_balance_egp')) {
                $table->dropColumn('wallet_balance_egp');
            }
        });
    }
};
