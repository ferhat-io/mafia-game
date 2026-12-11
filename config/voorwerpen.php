<?php

/**
 * Voorwerpen, markten, winkels van spelers en VIP.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

return [
    // 'test' levert een bestelling meteen (alleen met debug aan); al de rest toont "Binnenkort".
    'payments' => 'test',

    // Hoogste aantal per aankoop.
    'max_quantity' => 1000,

    'market' => [
        'max_listings' => 20,
        'max_price' => ['cash' => 10_000_000_000, 'crystals' => 1_000_000],
    ],

    'crystal_market' => ['max_listings' => 10, 'max_price' => 1_000_000],

    // Kristaltempel: prijzen in kristallen, opbrengst per kristal.
    'temple' => ['refill' => 12, 'iq' => 5, 'cash' => 200, 'rob' => 200],

    // Spelerswinkel: elke winkel die al open is, maakt de volgende duurder.
    'player_shop' => [
        'open_price' => 1000,
        'open_step' => 1000,
        'start_size' => 5,
        'grow_by' => 5,
        'grow_step' => 100,
        'max_size' => 500,
        'signs' => ['wapens' => 'Wapens', 'auto-voor' => 'Oldtimer', 'stad' => 'De skyline', 'straat' => 'De steeg', 'casino' => 'Speeltafel', 'gangster' => 'De gangster', 'dame' => 'De dame', 'misdaad' => 'Handboeien'],
    ],

    // Prijs in euro; dagen VIP en wat je erbij krijgt.
    'vip' => [
        'starter' => ['name' => 'Starter', 'price' => 3.00, 'days' => 30, 'cash' => 5000, 'crystals' => 50, 'iq' => 50],
        'kristal' => ['name' => 'Kristal', 'price' => 3.00, 'days' => 30, 'crystals' => 100],
        'brein' => ['name' => 'Brein', 'price' => 3.00, 'days' => 30, 'iq' => 120],
        'capo' => ['name' => 'Capo', 'price' => 5.00, 'days' => 55, 'cash' => 15000, 'crystals' => 75, 'iq' => 80],
        'don' => ['name' => 'Don', 'price' => 10.00, 'days' => 115, 'cash' => 35000, 'crystals' => 160, 'iq' => 180, 'item' => 'Geweer'],
        'wildrank' => ['name' => 'Wildrank', 'price' => 1.00, 'item' => 'Wildrank'],
        'wildrank5' => ['name' => 'Vijf wildranken', 'price' => 4.50, 'item' => 'Wildrank', 'quantity' => 5],
    ],
];
