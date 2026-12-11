<?php

/**
 * Prijzen en regels voor banken, huizen, reizen en bedrijven.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

return [
    // Prijs van een rekening, kost per storting (met een maximum) en rente per nacht (met een maximum).
    'bank' => ['price' => 20000, 'fee' => 0.02, 'fee_max' => 10000, 'interest' => 0.02, 'interest_max' => 5000000],
    'cyber' => ['price' => 10000000, 'fee' => 0.15, 'fee_max' => 1500000, 'interest' => 0.07, 'interest_max' => 50000000],

    // Deel van de koopprijs dat je terugkrijgt voor een huis.
    'house_resale' => 1.0,

    // Prijs van een ticket en hoeveel keer langer dan met het vliegtuig.
    'travel' => [
        'plane' => ['price' => 24000, 'time' => 1],
        'train' => ['price' => 15000, 'time' => 2],
        'car' => ['price' => 3000, 'time' => 4],
    ],

    // Een dag loon is zoveel geld per punt ervaring.
    'job_cash_per_xp' => 20,

    'company' => [
        'min_level' => 5,
        'max_wage' => 999999,
        'max_spots' => 50,
        'extra_spots' => 5,
        'spot_price' => 1500000,
        'extra_security' => 10,
        'security_price' => 200000,
        'start_security' => 5,

        // Klanten per nacht: dit deel van de oprichtingsprijs, plus de naam maal het aantal actieve mensen.
        'customers' => [0.05, 0.10],
        'tips' => [110, 990],
        'rating_growth' => 5,
        'rating_max' => 100000,
        'stars' => [1000, 5000, 35000, 100000],

        'director_gains' => ['labour' => 50, 'iq' => 50, 'strength' => 50],
        'points' => 1,

        // Overval: deel van de kas (1 op zoveel) en minuten cel als het mislukt.
        'rob_share' => [10, 25],
        'rob_jail' => [10, 40],

        // Voordelen voor bedrijfspunten.
        'perks' => [
            'labour' => ['name' => 'Werkervaring', 'icon' => 'hammer', 'cost' => 10, 'gains' => ['labour' => 100]],
            'strength' => ['name' => 'Krachttraining', 'icon' => 'dumbbell', 'cost' => 10, 'gains' => ['strength' => 100]],
            'iq' => ['name' => 'Bijscholing', 'icon' => 'brain', 'cost' => 10, 'gains' => ['iq' => 100]],
            'guard' => ['name' => 'Bokslessen', 'icon' => 'shield', 'cost' => 10, 'gains' => ['guardSkill' => 100]],
            'crystals' => ['name' => 'Kristallen', 'icon' => 'gem', 'cost' => 25, 'gains' => ['crystals' => 25]],
            'cash' => ['name' => 'Bonus', 'icon' => 'banknote', 'cost' => 25, 'gains' => ['cash' => 100000]],
            'all' => ['name' => 'Alles samen', 'icon' => 'gift', 'cost' => 75, 'gains' => ['labour' => 100, 'strength' => 100, 'iq' => 100, 'guardSkill' => 100, 'crystals' => 25, 'cash' => 100000]],
        ],
    ],
];
