<?php

return [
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
