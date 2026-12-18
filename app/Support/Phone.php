<?php

namespace App\Support;

/*
 * The app stores Egyptian mobile numbers in the local 11-digit form (01xxxxxxxxx).
 * People type them with a country code, spaces or dashes, and a number saved that way
 * could never be saved again from the profile form because the validator rejected it.
 * Normalizing first means both shapes work and the stored value stays one shape.
 */
class Phone
{
    /** A phone number in the one form the app stores. */
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', $value);

        if ($digits === null || $digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0020')) {
            $digits = substr($digits, 4);
        } elseif (str_starts_with($digits, '20') && strlen($digits) === 12) {
            $digits = substr($digits, 2);
        }

        if (strlen($digits) === 10 && str_starts_with($digits, '1')) {
            $digits = '0'.$digits;
        }

        return $digits;
    }
}
