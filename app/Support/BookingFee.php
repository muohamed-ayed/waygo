<?php

namespace App\Support;

use App\Models\IntercityRoute;
use App\Models\PlatformSetting;

/**
 * What WAYGO adds on top of the seat price.
 *
 * A village line rounds its total up to the next five pounds, so the fee is whatever
 * closes the gap: never less than one pound and never more than five. Nobody sets it
 * by hand, so a fare that changes keeps the total round. Centres and the long
 * intercity lines keep the flat fee the admin sets.
 */
class BookingFee
{
    /** The fee for a line: the village round-up, or the admin's flat fee everywhere else. */
    public static function forRoute(?IntercityRoute $route, ?float $flatFee = null): float
    {
        if ($route && $route->isVillageLine()) {
            return self::roundUp((float) $route->seat_price_egp);
        }

        return round($flatFee ?? (float) PlatformSetting::current()->intercity_booking_fee_egp, 2);
    }

    /** The gap from a fare to the next multiple of five; a fare already on a five pays five. */
    public static function roundUp(float $fare): float
    {
        $fare = round($fare, 2);
        if ($fare <= 0) {
            return 0.0;
        }

        return round(5.0 - fmod($fare, 5.0), 2);
    }
}
