<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Human date and time text for the interface.
 *
 * The data views (admin tables, reports, exports) keep the ISO form because it sorts and
 * copies well. Everything a rider or a captain reads uses this, so a ticket says
 * "الجمعة 4 ديسمبر · 5:48 م" instead of "2026-12-04 17:48".
 */
class Dates
{
    private const AR_MONTHS = [
        1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل', 5 => 'مايو', 6 => 'يونيو',
        7 => 'يوليو', 8 => 'أغسطس', 9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر',
    ];

    private const AR_DAYS = ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];

    private const EN_MONTHS = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'May', 6 => 'Jun',
        7 => 'Jul', 8 => 'Aug', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dec',
    ];

    /** Date and time, for a departure or a completed trip. */
    public static function dateTime(?CarbonInterface $at, ?string $locale = null): string
    {
        if (! $at) {
            return '—';
        }

        return self::date($at, $locale) . ' · ' . self::time($at, $locale);
    }

    /** Date only, for an expiry or a birth date. */
    public static function date(?CarbonInterface $at, ?string $locale = null): string
    {
        if (! $at) {
            return '—';
        }

        // A date in another year carries the year, so a one-year expiry never reads like today.
        $withYear = (int) $at->year !== (int) now($at->getTimezone())->year;

        if (self::isEnglish($locale)) {
            return $at->format('D j') . ' ' . self::EN_MONTHS[(int) $at->month] . ($withYear ? ' ' . $at->year : '');
        }

        $day = self::AR_DAYS[(int) $at->dayOfWeek];

        return $day . ' ' . $at->day . ' ' . self::AR_MONTHS[(int) $at->month] . ($withYear ? ' ' . $at->year : '');
    }

    /**
     * Which day a departure belongs to, in words, so a departure tomorrow never reads
     * like one in the next hour: اليوم / غدًا / the date itself.
     */
    public static function dayLabel(?CarbonInterface $at, ?string $locale = null): string
    {
        if (! $at) {
            return '—';
        }

        $today = now()->startOfDay();
        $day = $at->copy()->startOfDay();
        // Carbon returns a float here, and 0.0 === 0 is false in PHP.
        $diff = (int) round($today->diffInDays($day, false));

        if ($diff === 0) {
            return self::isEnglish($locale) ? 'Today' : 'اليوم';
        }
        if ($diff === 1) {
            return self::isEnglish($locale) ? 'Tomorrow' : 'غدًا';
        }
        if ($diff === -1) {
            return self::isEnglish($locale) ? 'Yesterday' : 'أمس';
        }

        return self::date($at, $locale);
    }

    /** Time of day, twelve hour clock with the Arabic or English suffix. */
    public static function time(?CarbonInterface $at, ?string $locale = null): string
    {
        if (! $at) {
            return '—';
        }

        $hour = (int) $at->format('G');
        $minute = $at->format('i');
        $suffix = $hour < 12 ? 'ص' : 'م';
        $twelve = $hour % 12;
        $twelve = $twelve === 0 ? 12 : $twelve;

        if (self::isEnglish($locale)) {
            return $twelve . ':' . $minute . ' ' . ($hour < 12 ? 'AM' : 'PM');
        }

        return $twelve . ':' . $minute . ' ' . $suffix;
    }

    private static function isEnglish(?string $locale): bool
    {
        return ($locale ?? app()->getLocale()) === 'en';
    }
}
