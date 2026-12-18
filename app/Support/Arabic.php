<?php

namespace App\Support;

/**
 * The noun after a number, in the form Arabic actually uses.
 *
 * Arabic changes the noun with the count: one seat, two seats, 3 seats, 11 seats, 100 seats.
 * Every counter in the interface goes through here so a screen never says "9 seat left".
 */
class Arabic
{
    /** "3 seats", "two seats", "11 seats", "100 seats", and "3 seats" when the site is English */
    public static function count(int $n, string $one, string $two, string $few, string $many, array $english = []): string
    {
        $n = abs($n);

        /* English has two forms, and a counter that kept the Arabic noun left the Arabic plural in
           the middle of an English screen. The caller passes its own English pair where it has one. */
        if ($english !== [] && app()->getLocale() === 'en') {
            return $n . ' ' . ($n === 1 ? $english[0] : $english[1]);
        }

        return match (true) {
            $n === 1 => $one,
            $n === 2 => $two,
            $n >= 3 && $n <= 10 => $n . ' ' . $few,
            $n >= 11 && $n <= 99 => $n . ' ' . $many,
            default => $n . ' ' . $one,
        };
    }
}
