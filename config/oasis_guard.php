<?php
/** The desert-road service settings: its name, seats, base price and corridors. */

return [
    'name' => 'طريق الوادي',
    'shared' => [
        'seats' => 15,
        'base_price' => 120,
        'extra_price' => 180,
        'step_price' => 20,
        'step_seats' => 3,
        'floor_price' => 120,
        'cutoff_minutes' => 120,
        'grace_minutes' => 120,
        'early_offer_from' => 13,
        'cancel_minutes' => 60,
        'max_seats_per_booking' => 4,
        'stations_to' => [
            'kharga-mut' => 'موقف الداخلة (موط)',
            'dakhla-farafra' => 'موقف سيارات الأجرة بالفرافرة',
            'kharga-baris' => 'موقف الأجرة بالطريق الدائري في باريس',
        ],
        'stations' => [
            'kharga-mut' => 'الموقف الإقليمي بالخارجة (حي المروة)',
            'dakhla-farafra' => 'موقف الداخلة (موط)',
            'kharga-baris' => 'الموقف الإقليمي بالخارجة (حي المروة)',
        ],
    ],
    'late_minutes' => 20,
];
