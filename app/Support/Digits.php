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

    /** A percentage with Arabic-Indic digits: 10 -> ١٠%. The ASCII sign is the one in the font subset. */
    public static function percent(string|int|float $value): string
    {
        return self::ar($value) . '%';
    }

    /** Money with the currency: 150 -> ١٥٠ ج.م */
    public static function money(float $value, int $decimals = 0): string
    {
        return self::ar(number_format($value, $decimals)) . ' ' . __('ج.م');
    }
}
