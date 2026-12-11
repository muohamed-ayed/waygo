<?php

namespace App\Support;

/**
 * Single source of truth for the three operating cities (value stored in DB => label / zone slug).
 */
class Cities
{
    public const LABELS = [
        'El Kharga' => 'الخارجة',
        'Dakhla' => 'الداخلة',
        'Farafra' => 'الفرافرة',
        'Paris' => 'باريس',
        'Balat' => 'بلاط',
    ];

    public const ZONE_SLUGS = [
        'El Kharga' => 'kharga',
        'Dakhla' => 'dakhla',
        'Farafra' => 'farafra',
        'Paris' => 'paris',
        'Balat' => 'balat',
    ];

    public static function keys(): array
    {
        return array_keys(self::LABELS);
    }

    public static function label(?string $city): string
    {
        return self::LABELS[$city] ?? ($city ?: '—');
    }

    public static function zoneSlug(?string $city): ?string
    {
        return self::ZONE_SLUGS[$city] ?? null;
    }

    public static function rule(): string
    {
        return 'in:' . implode(',', self::keys());
    }
}
