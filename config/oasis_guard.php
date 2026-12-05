<?php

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
    'km_marker_every' => 50,
    'town_radius_km' => 12,
    'corridors' => [
        'kharga-mut' => [
            'from' => 'kharga-center',
            'to' => 'mut',
            'name' => ['ar' => 'الخارجة إلى موط', 'en' => 'Kharga to Mut'],
            'text' => ['ar' => 'الطريق بين واحتي الخارجة والداخلة.', 'en' => 'The road between the Kharga and Dakhla oases.'],
        ],
        'dakhla-farafra' => [
            'from' => 'dakhla-center',
            'to' => 'farafra-center',
            'name' => ['ar' => 'الداخلة إلى الفرافرة', 'en' => 'Dakhla to Farafra'],
            'text' => ['ar' => 'الطريق بين واحتي الداخلة والفرافرة.', 'en' => 'The road between the Dakhla and Farafra oases.'],
        ],
        'kharga-baris' => [
            'from' => 'kharga-center',
            'to' => 'baris',
            'name' => ['ar' => 'الخارجة إلى باريس', 'en' => 'Kharga to Baris'],
            'text' => ['ar' => 'جنوب واحة الخارجة نحو باريس.', 'en' => 'South through the Kharga oasis to Baris.'],
        ],
    ],
];
