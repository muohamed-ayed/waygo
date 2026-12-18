<?php

namespace App\Support;

/**
 * The governorate the app serves. A rough bounding box of the New Valley, west of the Nile:
 * every real oasis sits inside it and the Nile cities sit outside it.
 *
 * It is deliberately coarse. It answers one question - "is this point in the governorate at
 * all?" - and nothing finer. Which markaz a point belongs to is Markaz::of().
 */
class ServiceArea
{
    public const MIN_LAT = 22.0;
    public const MAX_LAT = 29.5;
    public const MIN_LNG = 25.0;
    public const MAX_LNG = 33.5;

    /** Whether a point is inside the service area. */
    public static function contains(float $lat, float $lng): bool
    {
        return $lat >= self::MIN_LAT && $lat <= self::MAX_LAT
            && $lng >= self::MIN_LNG && $lng <= self::MAX_LNG;
    }
}
