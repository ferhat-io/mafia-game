<?php

/**
 * Vaste instellingen van het spel.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

return [
    'debug' => false,
    'name' => 'Mafia Game',
    'slogan' => 'Het syndicaat. De vete. De kroning.',
    'timezone' => 'Europe/Brussels',

    // Wie de laatste 15 minuten iets deed, is online.
    'online_minutes' => 15,

    // Herstel om de vijf minuten: gewone speler en VIP.
    'regen' => [
        'seconds' => 300,
        'normal' => ['energy' => 1 / 12.5, 'brave' => 1 / 10, 'health' => 1 / 3, 'will' => 10],
        'vip' => ['energy' => 1 / 6, 'brave' => 1 / 5, 'health' => 1 / 1.5, 'will' => 20],
    ],

    'login_attempts' => 8,
];
