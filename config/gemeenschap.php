<?php

/**
 * Gemeenschap: forum, krant, stemsites en contact.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

return [
    // Forum.
    'topics_per_page' => 20,
    'posts_per_page' => 15,
    'post_seconds' => 15,
    'post_max' => 5000,
    // Vanaf zoveel berichten krijg je deze titel op het forum.
    'forum_ranks' => [
        0 => 'Nieuweling', 3 => 'Loopjongen', 7 => 'Uitkijk', 12 => 'Chauffeur', 18 => 'Smokkelaar',
        25 => 'Afperser', 50 => 'Soldaat', 100 => 'Capo', 200 => 'Straatbaas', 350 => 'Onderbaas',
        500 => 'Raadgever', 750 => 'Baas', 1200 => 'Don', 1800 => 'Don der dons', 2500 => 'Legende',
    ],

    // Krant.
    'paper_name' => 'De Nachtkrant',
    'ad_price' => 10000,
    'ad_days' => 7,
    'ad_limit' => 2,

    // Stemsites: naam op het adres => naam, link en beloning.
    // Beloning: cash, crystals, energy (procent), brave (procent), will (procent) of item (nummer van het voorwerp).
    // Voorbeeld: 'toplijst' => ['name' => 'Toplijst', 'url' => 'https://...', 'reward' => ['energy' => 20]],
    'vote_sites' => [],

    // Zoveel berichten per uur per IP-adres.
    'contact_per_hour' => 3,
    'reports_per_hour' => 5,
];
