<?php

/**
 * Kansen, uitbetalingen en inzetlimieten van het casino.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

return [
    // Hoogste inzet = level maal dit bedrag.
    'max_bet' => ['gokkast' => 250, 'roulette' => 150, 'blackjack' => 200],

    // Gokkast: hoe vaak een teken op een rol staat, en wat drie ervan uitbetalen (maal je inzet).
    'slots' => [
        'symbols' => [
            'crown' => ['name' => 'Kroon', 'icon' => 'crown', 'color' => 'text-gold', 'weight' => 1, 'pays' => 200],
            'gem' => ['name' => 'Diamant', 'icon' => 'gem', 'color' => 'text-will', 'weight' => 1, 'pays' => 120],
            'clover' => ['name' => 'Klaver', 'icon' => 'clover', 'color' => 'text-energy', 'weight' => 2, 'pays' => 40],
            'bell' => ['name' => 'Bel', 'icon' => 'bell', 'color' => 'text-gold', 'weight' => 3, 'pays' => 18],
            'citrus' => ['name' => 'Citroen', 'icon' => 'citrus', 'color' => 'text-gold', 'weight' => 4, 'pays' => 8],
            'cherry' => ['name' => 'Kers', 'icon' => 'cherry', 'color' => 'text-blood-400', 'weight' => 5, 'pays' => 5],
        ],
        // Twee kersen op de drie rollen.
        'pair' => 'cherry',
        'pair_pays' => 2,
    ],

    // Roulette: uitbetaling met je inzet inbegrepen; de nul is het voordeel van het huis.
    'roulette' => ['number' => 36, 'dozen' => 3, 'half' => 2],

    // Magische kasten: een deel van elke inzet gaat in de pot, na een winst begint die op seed maal de inzet.
    'magic' => [
        'machines' => ['klein' => ['name' => 'Kleine kast', 'stake' => 100], 'groot' => ['name' => 'Grote kast', 'stake' => 1000], 'don' => ['name' => 'Kast van de Don', 'stake' => 10000]],
        'wins' => ['111', '555', '999'],
        'pot_share' => 0.9,
        'seed' => 10,
    ],

    // Geluksdoos: kansen op duizend.
    'box' => [
        'price' => 1000,
        'per_day' => 5,
        'prizes' => [
            'cash' => ['weight' => 350, 'min' => 500, 'max' => 2500],
            'crystals' => ['weight' => 250, 'min' => 2, 'max' => 6],
            'item' => ['weight' => 80],
            'thief' => ['weight' => 100, 'percent' => 10, 'max' => 400],
            'nothing' => ['weight' => 220],
        ],
        // Wat er in een doos kan zitten, met hoe vaak.
        'items' => ['Bos rozen' => 24, 'Spelcomputer' => 24, 'Zilveren dollar' => 20, 'Gotische krijgerpop' => 14, 'Zippo van de brandstichter' => 10, 'Nachtkijker' => 5, 'Gouden zegelring' => 2, 'Duivelszwaard' => 1],
    ],

    // Blackjack: de bank past vanaf dit getal; blackjack betaalt anderhalf keer je inzet.
    'blackjack' => ['stand_on' => 17, 'natural' => 1.5],
];
