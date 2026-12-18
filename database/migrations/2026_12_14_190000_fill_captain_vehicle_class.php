<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Captains registered before the class existed carry no class, so the console read every one of
 * them as regular with 14 seats even when he drives a turbo.
 *
 * The class is on the account now and the seats follow it, so this fills the cars already
 * registered from the seats they had: 15 or more is a turbo, anything else regular. Trips already
 * opened keep the seat count they were booked with; only the account is rewritten here.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        $captains = DB::table('users')
            ->where('role', 'driver')
            ->whereIn('captain_kind', ['centers_station', 'villages_station'])
            ->where(function ($query) {
                $query->whereNull('vehicle_class')->orWhereNotIn('vehicle_class', ['turbo', 'regular']);
            })
            ->get(['id', 'vehicle_capacity']);

        foreach ($captains as $captain) {
            $class = (int) $captain->vehicle_capacity >= 15 ? 'turbo' : 'regular';

            DB::table('users')->where('id', $captain->id)->update([
                'vehicle_class' => $class,
                'vehicle_capacity' => $class === 'turbo' ? 15 : 14,
            ]);
        }
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // Nothing to undo: the column stays, and a class filled in here is still this car's class.
    }
};
