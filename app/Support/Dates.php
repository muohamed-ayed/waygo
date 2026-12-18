<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Human date and time text for the interface.
 *
 * The data views (admin tables, reports, exports) keep the ISO form because it sorts and
 * copies well. Everything a rider or a captain reads uses this, so a ticket says
 * "Friday 4 December, 5:48 pm" instead of "2026-12-04 17:48".
 */
class Dates
{
    /** Every timestamp is stored in UTC; everything a person reads is Cairo wall-clock. */
    public const TZ = 'Africa/Cairo';

    private const AR_MONTHS = [
        1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل', 5 => 'مايو', 6 => 'يونيو',
        7 => 'يوليو', 8 => 'أغسطس', 9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر',
    ];

    private const AR_DAYS = ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];

    private const EN_MONTHS = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'May', 6 => 'Jun',
        7 => 'Jul', 8 => 'Aug', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dec',
    ];

    /**
     * The UTC instants that bound the current Cairo day, for "today" counters. A trip opened at
     * 00:30 Cairo is stored 22:30 UTC the day before, and it still belongs to today.
     *
     * @return array{0:\Carbon\Carbon,1:\Carbon\Carbon}
     */
    public static function todayRange(): array
    {
        return [now(self::TZ)->startOfDay()->utc(), now(self::TZ)->endOfDay()->utc()];
    }

    /**
     * The one conversion point: stored UTC in, Cairo wall-clock out. A ride completed at 22:40 UTC
     * is 00:40 the next day here, and the date has to move with the hour.
     */
    private static function local(?CarbonInterface $at): ?CarbonInterface
    {
        return $at?->copy()->setTimezone(self::TZ);
    }

    /** Date and time, for a departure or a completed trip. */
    public static function dateTime(?CarbonInterface $at, ?string $locale = null): string
    {
        if (! $at) {
            return '—';
        }

        $at = self::local($at);

        // Day, month, year: a departure or a payment is never ambiguous about which year it was.
        return self::dateFull($at, $locale) . ' · ' . self::time($at, $locale);
    }

    /** Date with the year always, for a receipt or an expiry: day, month, year. */
    public static function dateFull(?CarbonInterface $at, ?string $locale = null): string
    {
        if (! $at) {
            return '—';
        }

        $at = self::local($at);

        if (self::isEnglish($locale)) {
            return $at->format('D j') . ' ' . self::EN_MONTHS[(int) $at->month] . ' ' . $at->year;
        }

        return self::AR_DAYS[(int) $at->dayOfWeek] . ' ' . Digits::ar((string) $at->day) . ' '
            . self::AR_MONTHS[(int) $at->month] . ' ' . Digits::ar((string) $at->year);
    }

    /** Date only, for an expiry or a birth date. */
    public static function date(?CarbonInterface $at, ?string $locale = null): string
    {
        if (! $at) {
            return '—';
        }

        $at = self::local($at);

        // A date in another year carries the year, so a one-year expiry never reads like today.
        $withYear = (int) $at->year !== (int) now($at->getTimezone())->year;

        if (self::isEnglish($locale)) {
            return $at->format('D j') . ' ' . self::EN_MONTHS[(int) $at->month] . ($withYear ? ' ' . $at->year : '');
        }

        $day = self::AR_DAYS[(int) $at->dayOfWeek];

        return $day . ' ' . Digits::ar((string) $at->day) . ' ' . self::AR_MONTHS[(int) $at->month] . ($withYear ? ' ' . Digits::ar((string) $at->year) : '');
    }

    /**
     * Which day a departure belongs to, in words, so a departure tomorrow never reads
     * like one in the next hour: today / tomorrow / the date itself.
     */
    public static function dayLabel(?CarbonInterface $at, ?string $locale = null): string
    {
        if (! $at) {
            return '—';
        }

        $at = self::local($at);
        $today = now(self::TZ)->startOfDay();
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

        $at = self::local($at);

        $hour = (int) $at->format('G');
        $minute = $at->format('i');
        $suffix = $hour < 12 ? 'ص' : 'م';
        $twelve = $hour % 12;
        $twelve = $twelve === 0 ? 12 : $twelve;

        if (self::isEnglish($locale)) {
            return $twelve . ':' . $minute . ' ' . ($hour < 12 ? 'AM' : 'PM');
        }

        return Digits::ar((string) $twelve) . ':' . Digits::ar($minute) . ' ' . $suffix;
    }

    /** Whether the page is in English. */
    private static function isEnglish(?string $locale): bool
    {
        return ($locale ?? app()->getLocale()) === 'en';
    }
}
