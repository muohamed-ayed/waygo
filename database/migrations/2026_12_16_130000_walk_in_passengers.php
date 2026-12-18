<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Riders who board at the stand without booking through the site.
 *
 * Only part of a car's load is booked online; the rest walks up to the microbus and pays the
 * captain in cash. Those riders have no account, so the booking row carries the name and the
 * phone the captain typed, and user_id becomes nullable for them. Everything else on the row
 * (seat, price, cash collected) stays the same so the seat counter and the revenue figures
 * keep reading one table.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::table('seat_bookings', function (Blueprint $table) {
            // A walk-up rider has no account. The unique(trip_id, user_id, active_flag) index
            // still holds: NULL user ids never collide.
            $table->unsignedBigInteger('user_id')->nullable()->change();

            $table->string('rider_name', 80)->nullable()->after('user_id');
            $table->string('rider_phone', 24)->nullable()->after('rider_name');
            // app = booked on the site, walk_in = added by the captain at the stand.
            $table->string('source', 16)->default('app')->after('rider_phone');
            $table->foreignId('added_by_captain_id')->nullable()->after('source')
                ->constrained('users')->nullOnDelete();
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // These rows only exist because of this migration, and they carry no account to keep.
        DB::table('seat_bookings')->where('source', 'walk_in')->delete();

        Schema::table('seat_bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('added_by_captain_id');
            $table->dropColumn(['rider_name', 'rider_phone', 'source']);
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
        });
    }
};
