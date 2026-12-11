<?php

/**
 * Voorwerpen met hun prijs, kracht en werking.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

use App\Core\Db;

return static function (): void {
    $types = ['Eten' => 'sandwich', 'Elektronica' => 'gamepad-2', 'Slagwapen' => 'sword', 'Vuurwapen' => 'crosshair', 'Medisch' => 'cross', 'Verzamelobject' => 'gem', 'Bescherming' => 'shield', 'Voertuig' => 'car'];
    $ids = [];
    foreach ($types as $name => $icon) {
        $ids[$name] = Db::insert('INSERT INTO item_types (name, icon) VALUES (?, ?)', [$name, $icon]);
    }

    // type => [naam, uitleg, koopprijs, verkoopprijs, wapenkracht, pantser, werking [eigenschap, hoeveel, eenheid]]; koopprijs 0 = niet te koop
    $items = [
        'Eten' => [
            ['Snoepslang', 'Een slang vol suiker. Net genoeg voor een sprintje.', 10, 5, 0, 0, ['energy', 1, 'fixed']],
            ['Hamburger', 'Vet, warm en snel op.', 300, 150, 0, 0, ['energy', 3, 'fixed']],
            ['Lunchpakket', 'Alles wat je lichaam nodig heeft, met een stuk taart erbij.', 95000, 40000, 0, 0, ['energy', 50, 'percent']],
            ['Krachtreep', 'Vult je energie in een hap helemaal bij.', 2500000, 1000000, 0, 0, ['energy', 100, 'percent']],
        ],
        'Medisch' => [
            ['Verband', 'Stopt het ergste bloeden.', 500, 400, 0, 0, ['health', 25, 'percent']],
            ['EHBO-kist', 'Lapt je weer bijna helemaal op.', 1500, 750, 0, 0, ['health', 60, 'percent']],
            ['Wildrank', 'Vult je wil helemaal bij. Alleen te krijgen met VIP of een beloning.', 0, 0, 0, 0, ['will', 100, 'percent']],
        ],
        'Slagwapen' => [
            ['Honkbalknuppel', 'De klassieker van elke bende.', 75, 50, 4, 0, null],
            ['Dolk', 'Klein, scherp en makkelijk te verstoppen.', 200, 100, 6, 0, null],
            ['Klapstoel', 'Niemand verwacht een klapstoel.', 750, 375, 8, 0, null],
            ['Keukenmes', 'Uit het beste restaurant van de stad.', 2500, 1500, 12, 0, null],
            ['Kettingzaag', 'Luid, maar overtuigend.', 13250, 10925, 22, 0, null],
            ['Gladius', 'Een zwaard dat al eeuwen meegaat.', 40000, 30000, 30, 0, null],
            ['Katana', 'Snijdt door alles, ook door een pantser.', 95000, 78000, 42, 0, null],
            ['Slagzwaard', 'Zwaar en middeleeuws.', 125000, 95000, 48, 0, null],
            ['Ragnarok', 'Een zwaard uit een oude legende.', 175000, 125000, 55, 0, null],
            ['Diamanten dolk', 'Steekt door alles heen.', 450000, 275000, 72, 0, null],
            ['Diamanten zwaard', 'Het scherpste dat er is.', 2000000, 1700000, 110, 0, null],
            ['Lichtzwaard', 'Niemand weet waar het vandaan komt.', 50000000, 40000000, 240, 0, null],
            ['Duivelszwaard', 'Alleen te winnen, nooit te koop.', 0, 0, 300, 0, null],
        ],
        'Vuurwapen' => [
            ['Jachtboog', 'Stil en raak.', 425, 210, 7, 0, null],
            ['Pistool', 'Het eerste wapen van elke maffioso.', 500, 400, 8, 0, null],
            ['Colt', 'Degelijk en betrouwbaar.', 5000, 3750, 15, 0, null],
            ['Geweer', 'Voor wie van ver wil schieten.', 25000, 17850, 26, 0, null],
            ['Benelli M1', 'Een halfautomatisch jachtgeweer.', 33000, 26500, 28, 0, null],
            ['F90', 'Razendsnel op korte afstand.', 40000, 30000, 31, 0, null],
            ['M16', 'Legerwapen. Vraag niet hoe het hier komt.', 49000, 38000, 33, 0, null],
            ['Minibazooka', 'Past in een sporttas.', 99450, 78765, 43, 0, null],
            ['Sluipschutter', 'Een schot, een doel.', 99500, 78353, 44, 0, null],
            ['Minigun', 'Pure kracht.', 100000, 75000, 45, 0, null],
            ['Vlammenwerper', 'Laat niets over.', 150000, 115000, 52, 0, null],
            ['Machinegeweer', 'Brute vuurkracht.', 175000, 130000, 56, 0, null],
            ['Raketwerper', 'Boem.', 220000, 170000, 60, 0, null],
            ['Mini-railgun', 'Nieuwe technologie.', 4000000, 3000000, 130, 0, null],
            ['Gevechtstoren', 'Je eigen vesting.', 5000000, 4000000, 140, 0, null],
            ['Railgun', 'Staat meestal op een tank.', 10000000, 7500000, 165, 0, null],
            ['Plasmapistool', 'Vuurt bollen plasma af.', 35000000, 22500000, 220, 0, null],
            ['Plasmageweer', 'Volautomatisch plasma.', 75000000, 50000000, 270, 0, null],
            ['Atoomgeweer', 'Een schot is genoeg.', 200000000, 125000000, 350, 0, null],
            ['Bio 350', 'Groen plasma. Het duurste wapen ter wereld.', 500000000, 300000000, 450, 0, null],
        ],
        'Bescherming' => [
            ['Dikke jas', 'Houdt vooral de kou tegen.', 100, 75, 0, 3, null],
            ['Vuilnisbakdeksel', 'Rond, hard en gratis als je het steelt.', 200, 150, 0, 4, null],
            ['Leren jas', 'Ziet er goed uit en schuurt minder.', 750, 500, 0, 8, null],
            ['Oproerschild', 'Van een agent die het niet meer nodig had.', 3000, 2250, 0, 14, null],
            ['Kogelwerend vest', 'Goed voor beginners.', 8750, 6000, 0, 20, null],
            ['Helm en vest', 'Hoofd en borst beschermd.', 25000, 17850, 0, 27, null],
            ['Stalen pantser', 'Zwaar, maar stevig.', 75000, 50000, 0, 38, null],
            ['Versterkt pak', 'Laag op laag verstevigd.', 150000, 125000, 0, 48, null],
            ['Gotisch pantser', 'Uit een museum, zeggen ze.', 300000, 225000, 0, 60, null],
            ['Minitank', 'Bijna kogelvrij, en je kan ermee rijden.', 750000, 550000, 0, 78, null],
            ['Diamanten pak', 'Licht en bijna onbreekbaar.', 1500000, 1100000, 0, 100, null],
            ['Godfatherpak', 'Maatwerk voor de baas der bazen.', 3250000, 2800000, 0, 125, null],
            ['Plasmaschild', 'Werkt op batterijen.', 25000000, 17500000, 0, 210, null],
            ['Rynaxschild', 'Een nieuw soort energie.', 60000000, 40000000, 0, 260, null],
        ],
        'Elektronica' => [
            ['Spelcomputer', 'Het nieuwste van het nieuwste in 2002.', 0, 400, 0, 0, null],
        ],
        'Verzamelobject' => [
            ['Gouden zegelring', 'Het teken van een oude familie.', 0, 25000, 0, 0, null],
            ['Zippo van de brandstichter', 'De vlam gaat nooit uit.', 0, 5000, 0, 0, null],
            ['Gotische krijgerpop', 'Verzamelaars betalen er veel voor.', 0, 3500, 0, 0, null],
            ['Zilveren dollar', 'Van voor de oorlog.', 0, 1500, 0, 0, null],
            ['Bos rozen', 'Tweehonderdeenendertig rozen.', 0, 750, 0, 0, null],
            ['Nachtkijker', 'Titanium. Je ziet alles.', 0, 12000, 0, 0, null],
            ['Eremunt', 'Voor spelers die anderen helpen.', 0, 5000, 0, 0, null],
        ],
        'Voertuig' => [
            ['GS-R Turbo', 'Gestolen, dus snel verkopen.', 0, 1500, 0, 0, null],
            ['F-150', 'Een pick-up zonder papieren.', 0, 4000, 0, 0, null],
            ['Hummer', 'Opvallend, duur en niet van jou.', 0, 9000, 0, 0, null],
        ],
    ];

    foreach ($items as $type => $list) {
        foreach ($list as [$name, $description, $buy, $sell, $weapon, $armor, $effect]) {
            $id = Db::insert(
                'INSERT INTO items (type_id, name, description, buy_price, sell_price, is_buyable, weapon_power, armor_power) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$ids[$type], $name, $description, $buy, $sell, $buy > 0 ? 1 : 0, $weapon, $armor],
            );
            if ($effect !== null) {
                Db::run('INSERT INTO item_effects (item_id, stat, amount, unit) VALUES (?, ?, ?, ?)', [$id, ...$effect]);
            }
        }
    }

    // De buit van autodiefstal wijst naar het voertuig.
    Db::run('UPDATE crimes c JOIN items i ON i.name = c.loot SET c.loot_item_id = i.id');
};
