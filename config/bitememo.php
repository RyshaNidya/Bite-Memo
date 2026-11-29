<?php

return [
    // Bobot Quality Score (total = 1.0)
    'quality_weights' => [
        'rating_taste'       => 0.50,
        'rating_service'     => 0.20,
        'rating_ambience'    => 0.15,
        'rating_cleanliness' => 0.15,
    ],

    // Worth-It = Quality * quality + Value * value
    'worth_it_weights' => [
        'quality' => 0.70,
        'value'   => 0.30,
    ],

    // Verdict restoran
    'recommended_min_score' => 4.0,  // + revisit terakhir = definitely
    'avoid_max_score'       => 2.5,  // atau revisit terakhir = never

    // Tipe foto yang boleh ditempel per induk (class basename)
    'photo_types' => [
        'Restaurant' => ['place', 'menu_board'],
        'Visit'      => ['food', 'place', 'receipt'],
        'VisitItem'  => ['food'],
    ],

    'photo_disk' => 'public',
];
