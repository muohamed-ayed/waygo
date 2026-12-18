<?php

namespace App\Support;

/**
 * Numbers in the interface are Latin digits, everywhere, in both languages.
 *
 * The app is Arabic-first, but a screen that mixes 6 with 150 reads as unfinished: every number a
 * person sees (money, distances, dates, counters, seat numbers) is printed in Latin digits, and this
 * class stays the single place the interface formats them. Machine values (phone numbers, codes,
 * coordinates) were always Latin; now they are not the odd ones out.
 */
class Digits
{
    /** Kept as the single formatting point: 150 -> 150, in both languages. */
    public static function ar(string|int|float|null $value): string
    {
        if ($value === null) {
            return '';
        }

        return (string) $value;
    }

    /** A percentage: 10 -> 10%. */
    public static function percent(string|int|float $value): string
    {
        return self::ar($value) . '%';
    }

    /** Money split so the fraction reads as a fraction: 25.5 -> 25 . 50. */
    public static function moneySplit(float $value, int $decimals = 2): string
    {
        $parts = explode('.', number_format($value, $decimals, '.', ''));

        if (count($parts) < 2) {
            return '<span class="wg-money">' . $parts[0] . '</span>';
        }

        return '<span class="wg-money">' . $parts[0]
            . '<span class="wg-money-dot">.</span><span class="wg-money-frac">' . $parts[1] . '</span></span>';
    }

    /** A relative time in Latin digits: "25 seconds ago". */
    public static function ago(?\Carbon\CarbonInterface $at): string
    {
        if (! $at) {
            return '';
        }

        $seconds = (int) $at->diffInSeconds(now());

        /* The unit is part of the sentence, so it follows the page language instead of leaving the
           Arabic "ago" in front of an English unit in the middle of an English table. */
        $en = app()->getLocale() === 'en';

        if ($seconds < 60) {
            return $en ? $seconds . ' s ago' : 'منذ ' . $seconds . ' ثانية';
        }

        $minutes = intdiv($seconds, 60);
        if ($minutes < 60) {
            return $en ? $minutes . ' min ago' : 'منذ ' . $minutes . ' دقيقة';
        }

        $hours = intdiv($minutes, 60);
        if ($hours < 24) {
            return $en ? $hours . ' h ago' : 'منذ ' . $hours . ' ساعة';
        }

        $days = intdiv($hours, 24);
        if ($days < 30) {
            return $en ? $days . ' d ago' : 'منذ ' . $days . ' يوم';
        }

        return Dates::dateFull($at);
    }

    /** Money with the currency: 150 -> 150 EGP */
    public static function money(float $value, int $decimals = 0): string
    {
        return self::ar(number_format($value, $decimals)) . ' ' . "\u{2068}" . __('ج.م') . "\u{2069}";
    }
}
