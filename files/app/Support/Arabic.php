<?php

namespace App\Support;

/**
 * The noun after a number, in the form Arabic actually uses.
 *
 * Arabic changes the noun with the count: مقعد واحد، مقعدين، 3 مقاعد، 11 مقعدًا، 100 مقعد.
 * Every counter in the interface goes through here so a screen never says "فاضل 9 مقعد".
 */
class Arabic
{
    /** "3 مقاعد" · "مقعدين" · "11 مقعدًا" · "100 مقعد" */
    public static function count(int $n, string $one, string $two, string $few, string $many): string
    {
        $n = abs($n);

        return match (true) {
            $n === 1 => $one,
            $n === 2 => $two,
            $n >= 3 && $n <= 10 => $n . ' ' . $few,
            $n >= 11 && $n <= 99 => $n . ' ' . $many,
            default => $n . ' ' . $one,
        };
    }
}
