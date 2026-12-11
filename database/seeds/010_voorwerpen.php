<?php

/**
 * Winkels per stad met hun aanbod, en de potten van de magische kasten.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

use App\Core\Db;

// stad => [naam, uitleg, icoon, aanbod]
$cities = [
    'Thuisstad' => [
        ['Wapenkelder', 'Onder de kapper, drie keer kloppen. Alles om mee te beginnen.', 'sword', ['Honkbalknuppel', 'Dolk', 'Klapstoel', 'Keukenmes', 'Jachtboog', 'Pistool']],
        ['De legerdump', 'Tweedehands bescherming, sommige stukken met een gaatje.', 'shield', ['Dikke jas', 'Vuilnisbakdeksel', 'Leren jas', 'Oproerschild']],
        ['Apotheek De Kruik', 'Vraagt nooit hoe je aan die wonde komt.', 'cross', ['Verband', 'EHBO-kist']],
        ['Snackbar De Vette Hap', 'Open tot de laatste dronkaard naar huis is.', 'sandwich', ['Snoepslang', 'Hamburger']],
    ],
    'Spanje' => [
        ['El Cuchillo', 'De smid slijpt terwijl je wacht, en zwijgt erover.', 'sword', ['Dolk', 'Keukenmes', 'Kettingzaag', 'Pistool', 'Colt']],
        ['Casa del Escudo', 'Bescherming voor wie met de stieren loopt.', 'shield', ['Leren jas', 'Oproerschild', 'Kogelwerend vest']],
        ['Farmacia Sol', 'Zonnebrand, verband en geen vragen.', 'cross', ['Verband', 'EHBO-kist']],
        ['Tapasbar Paco', 'Kleine hapjes, grote monden.', 'sandwich', ['Snoepslang', 'Hamburger']],
    ],
    'Las Vegas' => [
        ['Gun Palace', 'Neonlicht, vuurwapens en een gratis cocktail.', 'crosshair', ['Colt', 'Geweer', 'Benelli M1', 'F90', 'M16']],
        ['Het Colosseum', 'Zwaarden uit de show, maar ze zijn echt.', 'sword', ['Kettingzaag', 'Gladius', 'Katana']],
        ['Casino Security', 'Waar de uitsmijters zich laten kleden.', 'shield', ['Kogelwerend vest', 'Helm en vest']],
        ['Buffet Lucky Seven', 'Eet zoveel je kan. Betalen moet je ook.', 'sandwich', ['Hamburger', 'Lunchpakket']],
        ['Dokter Elvis', 'Lapt gokkers en boksers op.', 'cross', ['Verband', 'EHBO-kist']],
    ],
    'Dubai' => [
        ['Al Saif Wapens', 'Wapens op een bedje van rood fluweel.', 'crosshair', ['M16', 'Minibazooka', 'Sluipschutter', 'Minigun']],
        ['De zwaardensoek', 'Achter de kruiden hangt het staal.', 'sword', ['Katana', 'Slagzwaard']],
        ['Pantser en Parels', 'Voor sjeiks met vijanden.', 'shield', ['Helm en vest', 'Stalen pantser', 'Versterkt pak']],
        ['Gouden Lepel', 'Bladgoud op je boterham.', 'sandwich', ['Hamburger', 'Lunchpakket']],
        ['Kliniek Marina', 'Privézorg met zicht op zee.', 'cross', ['Verband', 'EHBO-kist']],
    ],
    'Argentinië' => [
        ['Armería del Sur', 'Overschot van een leger dat niet meer bestaat.', 'crosshair', ['Minigun', 'Vlammenwerper', 'Machinegeweer', 'Raketwerper']],
        ['Museo Negro', 'Het museum verkoopt zijn stukken, na sluitingstijd.', 'sword', ['Slagzwaard', 'Ragnarok', 'Versterkt pak', 'Gotisch pantser']],
        ['La Parrilla', 'Vlees, vuur en nog meer vlees.', 'sandwich', ['Hamburger', 'Lunchpakket']],
        ['Farmacia Tango', 'Voor wie de laatste dans verloor.', 'cross', ['Verband', 'EHBO-kist']],
    ],
    'Bahama\'s' => [
        ['Diamanten Baai', 'Geslepen stenen, geslepen messen.', 'gem', ['Diamanten dolk', 'Diamanten zwaard', 'Diamanten pak']],
        ['Werf Barracuda', 'Bouwt jachten. En iets met rupsbanden.', 'shield', ['Gotisch pantser', 'Minitank']],
        ['Strandbar Rum & Co', 'Hier komen de krachtrepen van het vasteland binnen.', 'sandwich', ['Lunchpakket', 'Krachtreep']],
        ['Spa Corail', 'Wondverzorging met komkommer op je ogen.', 'cross', ['Verband', 'EHBO-kist']],
    ],
    'Verenigde Staten' => [
        ['Area 52', 'Verkoop aan particulieren bestaat officieel niet.', 'crosshair', ['Raketwerper', 'Mini-railgun', 'Gevechtstoren', 'Railgun']],
        ['De kleermaker', 'Al drie generaties maatwerk voor de familie.', 'shield', ['Godfatherpak', 'Plasmaschild']],
        ['Diner 66', 'Koffie, taart en energie in een wikkel.', 'sandwich', ['Lunchpakket', 'Krachtreep']],
        ['Mercy Pharmacy', 'Altijd open, nooit goedkoop.', 'cross', ['Verband', 'EHBO-kist']],
    ],
    'Tsu Teichu' => [
        ['Plasma Dojo', 'De wapens waar legers voor sparen.', 'zap', ['Plasmapistool', 'Plasmageweer', 'Atoomgeweer', 'Bio 350']],
        ['De laatste smid', 'Hij maakt een zwaard per jaar. Het gloeit.', 'sword', ['Lichtzwaard']],
        ['Huis van Rynax', 'Bescherming die nog niet bestaat.', 'shield', ['Plasmaschild', 'Rynaxschild']],
        ['Theehuis Kumo', 'Thee, en een hap vol energie.', 'sandwich', ['Lunchpakket', 'Krachtreep']],
        ['Tempelkliniek', 'De monniken genezen alles, tegen betaling.', 'cross', ['Verband', 'EHBO-kist']],
    ],
];

return static function () use ($cities): void {
    foreach ($cities as $city => $shops) {
        $cityId = Db::value('SELECT id FROM cities WHERE name = ?', [$city]) ?? throw new RuntimeException("Stad {$city} bestaat niet.");
        foreach ($shops as $i => [$name, $description, $icon, $items]) {
            $shop = Db::insert('INSERT INTO shops (city_id, name, description, icon, sort_order) VALUES (?, ?, ?, ?, ?)', [$cityId, $name, $description, $icon, $i + 1]);
            foreach ($items as $item) {
                $id = Db::value('SELECT id FROM items WHERE name = ? AND is_buyable = 1', [$item]) ?? throw new RuntimeException("{$item} is niet te koop.");
                Db::run('INSERT INTO shop_items (shop_id, item_id) VALUES (?, ?)', [$shop, $id]);
            }
        }
    }

    foreach (config('casino.magic.machines') as $key => $machine) {
        Db::run('INSERT INTO casino_jackpots (machine, pot) VALUES (?, ?)', [$key, $machine['stake'] * config('casino.magic.seed')]);
    }
};
