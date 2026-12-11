<?php

/**
 * Tegenstanders van de vechttent en de ladders.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

use App\Core\Db;

return static function (): void {
    // naam, uitleg, level, kracht, snelheid, verdediging, wapen, aanval, pantser, beloning
    foreach ([
        ['Kleine Nico', 'Steelt fietsen en snoep. Grote mond, kleine vuisten.', 1, 9, 9, 9, 'fietspomp', 2, 0, 250],
        ['Rooie Frank', 'Uitsmijter van café De Zwaan. Al drie keer buitengezet door zijn eigen klanten.', 3, 32, 22, 28, 'biljartkeu', 7, 3, 1000],
        ['De Slager', 'Hakt op de vismarkt en praat nooit. Ook niet tijdens het vechten.', 5, 62, 44, 56, 'hakmes', 12, 8, 2500],
        ['Tante Agnes', 'Breit, kaart en breekt duimen. Onderschat haar niet.', 8, 96, 118, 92, 'breinaalden', 18, 14, 6000],
        ['De Tweeling', 'Je vecht tegen twee, maar je krijgt maar één keer betaald.', 12, 150, 168, 140, 'boksbeugels', 26, 20, 15000],
        ['Sergeant Buis', 'Twintig jaar leger, nul jaar geduld.', 16, 215, 190, 220, 'legergeweer', 33, 27, 35000],
        ['IJzeren Ivan', 'Trok ooit een tram voort met zijn tanden.', 22, 340, 210, 330, 'ijzeren staaf', 45, 38, 80000],
        ['De Notaris', 'Stil, netjes en altijd als eerste bij een sterfgeval.', 30, 430, 480, 400, 'sluipgeweer', 60, 48, 200000],
        ['El Toro', 'Won negentig gevechten. Het eenennegentigste was afgelast.', 45, 720, 620, 700, 'diamanten dolk', 90, 78, 750000],
        ['De Oude Don', 'Niemand heeft hem ooit zien vallen. Sommigen hebben het geprobeerd.', 70, 1250, 1150, 1200, 'gouden machinegeweer', 140, 125, 3000000],
    ] as [$name, $description, $level, $strength, $agility, $guard, $weapon, $power, $armor, $reward]) {
        Db::run(
            'INSERT INTO tent_fighters (name, description, level, strength, agility, guard_skill, weapon_name, weapon_power, armor_power, health, reward) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$name, $description, $level, $strength, $agility, $guard, $weapon, $power, $armor, 50 + $level * 50, $reward],
        );
    }

    // naam, vanaf level, tot level, geld en kristallen voor de eerste plaats
    foreach ([
        ['Beginners', 1, 4, 20000, 10],
        ['Amateurs', 5, 9, 75000, 25],
        ['Profs', 10, 14, 250000, 50],
        ['Meesters', 15, null, 1000000, 100],
    ] as $ladder) {
        Db::run('INSERT INTO ladders (name, min_level, max_level, prize_cash, prize_crystals) VALUES (?, ?, ?, ?, ?)', $ladder);
    }
};
