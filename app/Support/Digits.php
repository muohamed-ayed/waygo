<?php

namespace App\Support;

/**
 * Arabic-Indic digits, so one screen never mixes ٦ with 150.
 *
 * The app is Arabic-first and the UI copy already uses ٦, ١٢, ٣٠; anything printed next to those
 * has to use the same digits. Latin digits stay for machine values (phone numbers, coordinates,
 * codes the rider types).
 */
class Digits
{
    private const WESTERN = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

    private const ARABIC = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];

    /** 150 -> ١٥٠. The English interface keeps its Latin digits: one screen, one system. */
    public static function ar(string|int|float|null $value): string
    {
        if ($value === null) {
            return '';
        }

        if (! str_starts_with((string) app()->getLocale(), 'ar')) {
            return (string) $value;
        }

        return str_replace(self::WESTERN, self::ARABIC, (string) $value);
    }

    /** A percentage with Arabic-Indic digits and the Arabic percent sign: 10 -> ١٠٪. */
    public static function percent(string|int|float $value): string
    {
        return self::ar($value) . (str_starts_with((string) app()->getLocale(), 'ar') ? '٪' : '%');
    }

    /** Money split so the fraction reads as a fraction: 25.5 -> ٢٥ . ٥٠ with the separator apart. */
    public static function moneySplit(float $value, int $decimals = 2): string
    {
        $parts = explode('.', number_format($value, $decimals, '.', ''));

        if (count($parts) < 2) {
            return '<span class="wg-money">' . self::ar($parts[0]) . '</span>';
        }

        return '<span class="wg-money">' . self::ar($parts[0])
            . '<span class="wg-money-dot">.</span><span class="wg-money-frac">' . self::ar($parts[1]) . '</span></span>';
    }

    /** A relative time in the reader's digits: "منذ 25 ثانية" -> "منذ ٢٥ ثانية". */
    public static function ago(?\Carbon\CarbonInterface $at): string
    {
        return $at ? self::ar($at->diffForHumans()) : '';
    }

    /** Money with the currency: 150 -> ١٥٠ ج.م */
    public static function money(float $value, int $decimals = 0): string
    {
        return self::ar(number_format($value, $decimals)) . ' ' . __('ج.م');
    }
}
