<?php

/*
 * New Valley safari and sightseeing catalogue.
 * Prices are INDICATIVE per vehicle (4x4 or car with driver). They are our own planning figures,
 * not quotes from a tour operator. The admin confirms every booking and can change the final price with the captain.
 */
return [
    'tours' => [
        'white-desert' => [
            'itinerary' => [
                ['ar' => 'الانطلاق من بلدة قصر الفرافرة شمالا نحو الصحراء البيضاء، على بعد 45 كم حسب المصدر', 'en' => 'Leave Qasr Farafra town heading north; the White Desert is 45 km north of town (source)'],
                ['ar' => 'التجول بين التكوينات الطباشيرية التي صنعتها الرياح والرمال', 'en' => 'Walk among the chalk formations shaped by wind and sand'],
                ['ar' => 'وقفة للغروب ثم العودة؛ الجبل البلوري يبعد 120 كم عن الفرافرة ويحتاج رحلة أطول', 'en' => 'Sunset stop, then return; Crystal Mountain is 120 km from Farafra and needs a longer trip'],
            ],
            'sources' => ['https://en.wikipedia.org/wiki/White_Desert_National_Park'],
            'area' => 'Farafra', 'hours' => 9, 'per_vehicle_egp' => 4500, 'max_party' => 6, 'image' => 'img/discover/white-desert.jpg',
            'best' => ['ar' => 'الغروب والنجوم', 'en' => 'Sunset and stars'],
            'name' => ['ar' => 'الصحراء البيضاء', 'en' => 'White Desert'],
            'text' => ['ar' => 'تكوينات طباشيرية بيضاء شمال الفرافرة. رحلة يوم كامل بسيارة دفع رباعي، مع وقفة للغروب.', 'en' => 'Chalk formations north of Farafra. A full-day 4x4 trip with a sunset stop.'],
        ],
        'hibis-bagawat' => [
            'itinerary' => [
                ['ar' => 'معبد هيبس شمال مدينة الخارجة بنحو 2 كم: أكبر معبد محفوظ في الخارجة من العصر الصاوي الفارسي', 'en' => 'Hibis Temple, about 2 km north of Kharga: the largest preserved temple in Kharga, Saite-Persian era'],
                ['ar' => 'مقابر البجوات: 263 مقبرة على شكل كنائس صغيرة، وأفضل الرسوم في كنيسة الخروج وكنيسة السلام', 'en' => 'El Bagawat: 263 funerary chapels, with the best frescoes in the Chapel of the Exodus and Chapel of Peace'],
                ['ar' => 'العودة إلى مدينة الخارجة', 'en' => 'Return to Kharga city'],
            ],
            'sources' => ['https://en.wikipedia.org/wiki/Temple_of_Hibis'],
            'area' => 'Kharga', 'hours' => 4, 'per_vehicle_egp' => 900, 'max_party' => 4, 'image' => 'img/discover/hibis.jpg',
            'best' => ['ar' => 'الصباح الباكر', 'en' => 'Early morning'],
            'name' => ['ar' => 'معبد هيبس ومقابر البجوات', 'en' => 'Hibis Temple and Bagawat Necropolis'],
            'text' => ['ar' => 'جولة ثقافية في الخارجة تشمل معبد هيبس ومقابر البجوات المسيحية المبكرة.', 'en' => 'A cultural half-day in Kharga: Hibis Temple and the early Christian Bagawat tombs.'],
        ],
        'qasr-dakhla' => [
            'itinerary' => [
                ['ar' => 'قصر الداخلة: بلدة إسلامية محصنة من القرن الثاني عشر', 'en' => 'Qasr ad-Dakhla: a fortified Islamic town from the 12th century'],
                ['ar' => 'المئذنة بارتفاع 21 م وتاريخها 924م، وبيوت الطوب اللبن حتى أربعة طوابق', 'en' => 'The 21 m minaret dated 924 CE, and mud-brick houses up to four storeys'],
                ['ar' => 'معبد دير الحجر على بعد نحو 10 كم من القصر (يضاف عند الاتفاق مع الكابتن)', 'en' => 'Deir el-Hagar temple about 10 km from the town (add by agreeing with the captain)'],
            ],
            'sources' => ['https://en.wikipedia.org/wiki/Dakhla_Oasis'],
            'area' => 'Dakhla', 'hours' => 3, 'per_vehicle_egp' => 700, 'max_party' => 4, 'image' => 'img/discover/qasr-dakhla.jpg',
            'best' => ['ar' => 'قبل الغروب', 'en' => 'Before sunset'],
            'name' => ['ar' => 'قصر الداخلة القديم', 'en' => 'Old Qasr Dakhla'],
            'text' => ['ar' => 'التجول في أزقة القرية الإسلامية القديمة بالداخلة بين البيوت الطينية.', 'en' => 'Walk the lanes of the old mud-brick Islamic village in Dakhla.'],
        ],
        'mut-spring' => [
            'itinerary' => [
                ['ar' => 'هذه الرحلة غير موثقة بمصدر بعد، وسيؤكد الأدمن التفاصيل قبل التأكيد', 'en' => 'This trip has no documented source yet; the admin confirms details before confirming'],
            ],
            'sources' => ['https://en.wikipedia.org/wiki/Dakhla_Oasis'],
            'unverified' => true,
            'area' => 'Dakhla', 'hours' => 3, 'per_vehicle_egp' => 800, 'max_party' => 4, 'image' => 'img/discover/qasr-dakhla.jpg',
            'best' => ['ar' => 'بعد العصر', 'en' => 'Late afternoon'],
            'name' => ['ar' => 'عين كبريتية قرب موط', 'en' => 'Sulphur spring near Mut'],
            'text' => ['ar' => 'استرخاء في عين كبريتية دافئة قرب موط بالداخلة.', 'en' => 'Relax at a warm sulphur spring near Mut in Dakhla.'],
        ],
        'bir-sitta' => [
            'itinerary' => [
                ['ar' => 'بئر ستة بئر دافئة ذات رائحة كبريتية خفيفة ضمن واحة الفرافرة', 'en' => 'Bir Sitta is a warm, slightly sulphurous well within Farafra Oasis'],
                ['ar' => 'تأكد من المسار والمياه مع الكابتن قبل الانطلاق', 'en' => 'Confirm the route and water with the captain before leaving'],
            ],
            'sources' => ['https://en.wikipedia.org/wiki/Farafra_Oasis'],
            'area' => 'Farafra', 'hours' => 6, 'per_vehicle_egp' => 3200, 'max_party' => 6, 'image' => 'img/discover/bir-sitta.svg',
            'best' => ['ar' => 'الشتاء والصباح', 'en' => 'Winter and morning'],
            'name' => ['ar' => 'بئر ستة', 'en' => 'Bir Sitta'],
            'text' => ['ar' => 'رحلة إلى بئر ستة، من آبار الفرافرة الدافئة قليلة الكبريت، بسيارة دفع رباعي. تأكد من المسار والمياه مع الكابتن قبل الانطلاق.', 'en' => 'A 4x4 drive to Bir Sitta, one of the warm, slightly sulphurous wells. Confirm the route and water supply with the captain before leaving.'],
        ],
        'deir-hagar-ayn-asil' => [
            'area' => 'Dakhla', 'hours' => 4, 'per_vehicle_egp' => 900, 'max_party' => 4, 'image' => 'img/discover/qasr-dakhla.jpg',
            'best' => ['ar' => 'الصباح', 'en' => 'Morning'],
            'name' => ['ar' => 'دير الحجر وعين أسيل', 'en' => 'Deir el-Hagar and Ayn Asil'],
            'text' => ['ar' => 'جولة تاريخية في الداخلة بين معبد روماني من عهد نيرون وموقع قصر الحاكم القديم قرب بلاط.', 'en' => 'A history half-day in Dakhla: a Roman temple from Nero\'s reign and the old governor\'s palace site near Balat.'],
            'itinerary' => [
                ['ar' => 'معبد دير الحجر: معبد روماني من الحجر الرملي مهدى لآمون رع وموت وخونسو وست', 'en' => 'Deir el-Hagar: Roman sandstone temple dedicated to Amun-Ra, Mut, Khonsu and Seth'],
                ['ar' => 'عين أسيل قرب بلاط: موقع عُثر فيه على نحو 500 لوح طيني هيراطيقي', 'en' => 'Ayn Asil near Balat: a site where about 500 hieratic clay tablets were found'],
            ],
            'sources' => ['https://en.wikipedia.org/wiki/Dakhla_Oasis'],
        ],
        'crystal-mountain' => [
            'area' => 'Farafra', 'hours' => 10, 'per_vehicle_egp' => 5200, 'max_party' => 6, 'image' => 'img/discover/white-desert.jpg',
            'best' => ['ar' => 'الشتاء', 'en' => 'Winter'],
            'name' => ['ar' => 'الجبل البلوري والصحراء البيضاء', 'en' => 'Crystal Mountain and White Desert'],
            'text' => ['ar' => 'رحلة يوم كامل أطول تضيف الجبل البلوري إلى الصحراء البيضاء.', 'en' => 'A longer full-day trip that adds Crystal Mountain to the White Desert.'],
            'itinerary' => [
                ['ar' => 'الصحراء البيضاء شمال قصر الفرافرة بنحو 45 كم', 'en' => 'White Desert, about 45 km north of Qasr Farafra'],
                ['ar' => 'الجبل البلوري: قوس من بلورات الباريت والكالسيت، على بعد 120 كم من الفرافرة', 'en' => 'Crystal Mountain: an arch of baryte and calcite crystals, 120 km from Farafra'],
            ],
            'sources' => ['https://en.wikipedia.org/wiki/Crystal_Mountain_(Egypt)', 'https://en.wikipedia.org/wiki/White_Desert_National_Park'],
        ],
    ],
    'statuses' => ['requested', 'confirmed', 'declined', 'cancelled', 'completed'],
];
