<?php

/*
 * New Valley safari and sightseeing catalogue.
 * Prices are INDICATIVE per vehicle (4x4 or car with driver). They are our own planning figures,
 * not quotes from a tour operator. The admin confirms every booking and can change the final price with the captain.
 */
return [
    'tours' => [
        'white-desert' => [
            'credit' => ['author' => 'Vyacheslav Argenberg', 'license' => 'CC BY 4.0', 'url' => 'https://commons.wikimedia.org/wiki/File:White_Desert,_Rock_formations_in_desert_landscape,_Egypt.jpg'],
            'itinerary' => [
                ['ar' => 'الانطلاق من بلدة قصر الفرافرة شمالا نحو الصحراء البيضاء، على بعد 45 كم حسب المصدر', 'en' => 'Leave Qasr Farafra town heading north; the White Desert is 45 km north of town (source)'],
                ['ar' => 'التجول بين التكوينات الطباشيرية التي صنعتها الرياح والرمال', 'en' => 'Walk among the chalk formations shaped by wind and sand'],
                ['ar' => 'وقفة للغروب ثم العودة؛ الجبل البلوري يبعد 120 كم عن الفرافرة ويحتاج رحلة أطول', 'en' => 'Sunset stop, then return; Crystal Mountain is 120 km from Farafra and needs a longer trip'],
            ],
            'sources' => ['https://en.wikipedia.org/wiki/White_Desert_National_Park'],
            'area' => 'Farafra', 'hours' => 9, 'per_vehicle_egp' => 4500, 'max_party' => 6, 'image' => 'img/discover/white.jpg',
            'best' => ['ar' => 'الغروب والنجوم', 'en' => 'Sunset and stars'],
            'name' => ['ar' => 'الصحراء البيضاء', 'en' => 'White Desert'],
            'text' => ['ar' => 'تكوينات طباشيرية بيضاء شمال الفرافرة. رحلة يوم كامل بسيارة دفع رباعي، مع وقفة للغروب.', 'en' => 'Chalk formations north of Farafra. A full-day 4x4 trip with a sunset stop.'],
        ],
        'hibis-bagawat' => [
            'credit' => ['author' => 'ASartan', 'license' => 'CC BY-SA 3.0', 'url' => 'https://commons.wikimedia.org/wiki/File:Temple_of_Hibis.jpg'],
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
            'credit' => ['author' => 'VascoPlanet', 'license' => 'CC BY 2.0', 'url' => 'https://commons.wikimedia.org/wiki/File:Al-Qasr_city_(Dakhla_Oasis).jpg'],
            'itinerary' => [
                ['ar' => 'قصر الداخلة: بلدة إسلامية محصنة من القرن الثاني عشر', 'en' => 'Qasr ad-Dakhla: a fortified Islamic town from the 12th century'],
                ['ar' => 'المئذنة بارتفاع 21 م وتاريخها 924م، وبيوت الطوب اللبن حتى أربعة طوابق', 'en' => 'The 21 m minaret dated 924 CE, and mud-brick houses up to four storeys'],
                ['ar' => 'معبد دير الحجر على بعد نحو 10 كم من القصر (يضاف عند الاتفاق مع الكابتن)', 'en' => 'Deir el-Hagar temple about 10 km from the town (add by agreeing with the captain)'],
            ],
            'sources' => ['https://en.wikipedia.org/wiki/Dakhla_Oasis'],
            'area' => 'Dakhla', 'hours' => 3, 'per_vehicle_egp' => 700, 'max_party' => 4, 'image' => 'img/discover/qasr.jpg',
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
            'area' => 'Dakhla', 'hours' => 3, 'per_vehicle_egp' => 800, 'max_party' => 4, 'image' => null,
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
            'area' => 'Farafra', 'hours' => 6, 'per_vehicle_egp' => 3200, 'max_party' => 6, 'image' => null,
            'best' => ['ar' => 'الشتاء والصباح', 'en' => 'Winter and morning'],
            'name' => ['ar' => 'بئر ستة', 'en' => 'Bir Sitta'],
            'text' => ['ar' => 'رحلة إلى بئر ستة، من آبار الفرافرة الدافئة قليلة الكبريت، بسيارة دفع رباعي. تأكد من المسار والمياه مع الكابتن قبل الانطلاق.', 'en' => 'A 4x4 drive to Bir Sitta, one of the warm, slightly sulphurous wells. Confirm the route and water supply with the captain before leaving.'],
        ],
        'deir-hagar-ayn-asil' => [
            'credit' => ['author' => 'Karl Lang', 'license' => 'نسب المصور (Attribution)', 'url' => 'https://commons.wikimedia.org/wiki/File:Deir_el-Hagar_Tempel,_Oase_Dachla,_%C3%84gypten.jpg'],
            'area' => 'Dakhla', 'hours' => 4, 'per_vehicle_egp' => 900, 'max_party' => 4, 'image' => 'img/discover/hagar.jpg',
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
            'credit' => ['author' => 'Viktor Lazić', 'license' => 'CC BY-SA 4.0', 'url' => 'https://commons.wikimedia.org/wiki/File:Crystal_Mountain,_White_Desert,_Egypt_03.jpg'],
            'area' => 'Farafra', 'hours' => 10, 'per_vehicle_egp' => 5200, 'max_party' => 6, 'image' => 'img/discover/crystal.jpg',
            'best' => ['ar' => 'الشتاء', 'en' => 'Winter'],
            'name' => ['ar' => 'الجبل البلوري والصحراء البيضاء', 'en' => 'Crystal Mountain and White Desert'],
            'text' => ['ar' => 'رحلة يوم كامل أطول تضيف الجبل البلوري إلى الصحراء البيضاء.', 'en' => 'A longer full-day trip that adds Crystal Mountain to the White Desert.'],
            'itinerary' => [
                ['ar' => 'الصحراء البيضاء شمال قصر الفرافرة بنحو 45 كم', 'en' => 'White Desert, about 45 km north of Qasr Farafra'],
                ['ar' => 'الجبل البلوري: قوس من بلورات الباريت والكالسيت، على بعد 120 كم من الفرافرة', 'en' => 'Crystal Mountain: an arch of baryte and calcite crystals, 120 km from Farafra'],
            ],
            'sources' => ['https://en.wikipedia.org/wiki/Crystal_Mountain_(Egypt)', 'https://en.wikipedia.org/wiki/White_Desert_National_Park'],
        ],
        'black-desert' => [
            'area' => 'Farafra', 'hours' => 8, 'per_vehicle_egp' => 4200, 'max_party' => 6, 'image' => 'img/discover/black.jpg',
            'best' => ['ar' => 'الغروب', 'en' => 'Sunset'],
            'name' => ['ar' => 'الصحراء السوداء', 'en' => 'Black Desert'],
            'text' => ['ar' => 'تلال بركانية سوداء فوق الرمال الذهبية على الطريق بين الفرافرة والبحرية.', 'en' => 'Black volcanic hills over golden sand on the road between Farafra and Bahariya.'],
            'itinerary' => [
                ['ar' => 'الانطلاق من قصر الفرافرة شمالا على طريق الواحات البحرية', 'en' => 'Leave Qasr Farafra heading north on the Bahariya road'],
                ['ar' => 'الصحراء السوداء قرب الباويطي: تلال مغطاة بالبازلت الداكن، وتقع في محافظة الجيزة لا الوادي الجديد، والأدمن يؤكد المسار', 'en' => 'The Black Desert near Bawiti: hills covered in dark basalt. It lies in Giza governorate, not New Valley; the admin confirms the route'],
            ],
            'sources' => ['https://en.wikipedia.org/wiki/Black_Desert_(Egypt)'],
            'credit' => ['author' => 'Ahmedherz', 'license' => 'CC BY-SA 4.0', 'url' => 'https://commons.wikimedia.org/wiki/File:Black_Desert_in_Bahariya_Oasis.jpg'],
        ],
        'gilf-kebir' => [
            'credit' => ['author' => 'Roland Unger', 'license' => 'CC BY-SA 3.0', 'url' => 'https://commons.wikimedia.org/wiki/File:GilfKebirSouth.jpg'],
            'area' => 'Dakhla', 'hours' => 72, 'per_vehicle_egp' => 24000, 'max_party' => 5, 'image' => 'img/discover/gilf.jpg',
            'best' => ['ar' => 'الشتاء', 'en' => 'Winter'],
            'name' => ['ar' => 'الجلف الكبير ووادي سورا', 'en' => 'Gilf Kebir and Wadi Sura'],
            'text' => ['ar' => 'رحلة استكشافية لعدة أيام إلى هضبة الجلف الكبير ورسوم كهف السبّاحين. رحلة مخصصة تتأكد تفاصيلها وتصاريحها مع الأدمن.', 'en' => 'A multi-day expedition to the Gilf Kebir plateau and the Cave of Swimmers rock art. Custom trip; details and permits are confirmed with the admin.'],
            'itinerary' => [
                ['ar' => 'هضبة الجلف الكبير في جنوب غرب مصر، على بعد مئات الكيلومترات من الداخلة', 'en' => 'The Gilf Kebir plateau in south-west Egypt, hundreds of kilometres from Dakhla'],
                ['ar' => 'وادي سورا وكهف السبّاحين: رسوم صخرية عمرها آلاف السنين', 'en' => 'Wadi Sura and the Cave of Swimmers: rock art thousands of years old'],
                ['ar' => 'مسار الرحلة والتصاريح والمؤن يحددها الأدمن مع الكابتن قبل التأكيد', 'en' => 'Route, permits and supplies are set by the admin with the captain before confirming'],
            ],
            'sources' => ['https://en.wikipedia.org/wiki/Gilf_Kebir'],
        ],
        'great-sand-sea' => [
            'area' => 'Dakhla', 'hours' => 48, 'per_vehicle_egp' => 16000, 'max_party' => 5, 'image' => 'img/discover/sandsea.jpg',
            'best' => ['ar' => 'الشتاء', 'en' => 'Winter'],
            'name' => ['ar' => 'بحر الرمال العظيم', 'en' => 'Great Sand Sea'],
            'text' => ['ar' => 'كثبان رملية طولية بلا نهاية في غرب مصر. رحلة ليلة أو أكثر بسيارة دفع رباعي مع كابتن معتمد.', 'en' => 'Endless linear dunes in western Egypt. An overnight trip or longer by 4x4 with an approved captain.'],
            'itinerary' => [
                ['ar' => 'الانطلاق من الداخلة جنوبا غربا نحو حافة بحر الرمال العظيم', 'en' => 'Leave Dakhla heading south-west to the edge of the Great Sand Sea'],
                ['ar' => 'التخييم بين الكثبان ومشاهدة النجوم', 'en' => 'Camp among the dunes and watch the stars'],
                ['ar' => 'المسار والتصاريح والمؤن يحددها الأدمن مع الكابتن قبل التأكيد', 'en' => 'Route, permits and supplies are set by the admin with the captain before confirming'],
            ],
            'sources' => ['https://en.wikipedia.org/wiki/Great_Sand_Sea'],
            'credit' => ['author' => 'ولاء', 'license' => 'Public domain', 'url' => 'https://commons.wikimedia.org/wiki/File:Great_Sand_Sea30.jpg'],
        ],
        'desert-camping' => [
            'area' => 'Farafra', 'hours' => 20, 'per_vehicle_egp' => 5800, 'max_party' => 6, 'image' => 'img/discover/camp.jpg',
            'best' => ['ar' => 'ليلة تحت النجوم', 'en' => 'A night under the stars'],
            'name' => ['ar' => 'تخييم ليلة في الصحراء البيضاء', 'en' => 'Overnight camp in the White Desert'],
            'text' => ['ar' => 'غروب وسط التكوينات البيضاء، عشاء على النار، نوم في خيمة وشروق الشمس صباحا.', 'en' => 'Sunset among the white formations, dinner by the fire, a night in a tent and sunrise in the morning.'],
            'itinerary' => [
                ['ar' => 'الوصول إلى الصحراء البيضاء قبل الغروب', 'en' => 'Arrive at the White Desert before sunset'],
                ['ar' => 'عشاء ومبيت في الخيام، والعودة بعد الشروق. التجهيزات تتفق عليها مع الأدمن', 'en' => 'Dinner and overnight in tents, back after sunrise. Gear is agreed with the admin'],
            ],
            'sources' => ['https://en.wikipedia.org/wiki/White_Desert_National_Park'],
            'credit' => ['author' => 'Explore White Desert', 'license' => 'CC BY-SA 4.0', 'url' => 'https://commons.wikimedia.org/wiki/File:Desert_camp_at_sunrise,_White_Desert,_Egypt.jpg'],
        ],
    ],
    'statuses' => ['requested', 'confirmed', 'declined', 'cancelled', 'completed'],
];
