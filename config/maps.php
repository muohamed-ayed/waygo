<?php
/** Map provider settings: the Google Maps key, language and region. */

return [
    'google' => [
        'key' => env('GOOGLE_MAPS_API_KEY'),
        'language' => env('GOOGLE_MAPS_LANGUAGE', 'ar'),
        'region' => env('GOOGLE_MAPS_REGION', 'EG'),
    ],
];
