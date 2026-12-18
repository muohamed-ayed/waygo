<?php
/** The Google Maps key and client settings the views read. */

namespace App\Support;

class GoogleMaps
{
    /** The Google Maps key. */
    public static function key(): ?string
    {
        $key = trim((string) (config('maps.google.key') ?: config('services.google_maps.key')));

        if ($key === '' || strlen($key) < 20 || preg_match('/\s|your[-_ ]?key|changeme|xxxx/i', $key)) {
            return null;
        }

        return $key;
    }

    /** The map client settings the views read. */
    public static function client(): ?array
    {
        $key = self::key();

        if ($key === null) {
            return null;
        }

        return [
            'key' => $key,
            'language' => app()->getLocale() === 'en' ? 'en' : (string) (config('maps.google.language') ?: 'ar'),
            'region' => (string) (config('maps.google.region') ?: 'EG'),
        ];
    }
}
