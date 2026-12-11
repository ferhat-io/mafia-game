<?php

/**
 * Banen en bedrijfssoorten en opleidingen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

use App\Core\Db;

return static function (): void {
    // naam, icoon, baas, uitleg, rangen [naam, loon, winst kracht/werkkracht/IQ, eis kracht/werkkracht/IQ]
    $jobs = [
        ['McDaniels', 'utensils', 'meneer Daniels', 'Een snackbar waar niemand vragen stelt. Iedereen kan hier beginnen.', [
            ['Schoonmaker', 50, 3, 6, 1, 10, 10, 10],
            ['Burgerbakker', 200, 10, 20, 3, 40, 75, 20],
            ['Drive-inmedewerker', 500, 15, 30, 5, 750, 1200, 50],
            ['Kassier', 1000, 23, 37, 8, 1750, 2000, 100],
            ['Filiaalleider', 2000, 30, 45, 15, 2500, 5000, 200],
        ]],
        ['Politiek', 'landmark', 'de kiezers', 'Handjes schudden, beloftes maken en de stad letterlijk besturen.', [
            ['Burgemeester', 250, 1, 2, 1, 75, 250, 40],
            ['Gouverneur', 700, 3, 7, 5, 250, 800, 100],
            ['Senator', 1750, 7, 13, 9, 750, 2000, 250],
            ['Vicepresident', 4000, 13, 17, 12, 2000, 5000, 750],
            ['President', 10000, 20, 25, 15, 5000, 15000, 2500],
        ]],
        ['Politie', 'siren', 'agent Blackburn', 'Bescherm de burgers overdag. Wat je \'s nachts doet, zien ze niet.', [
            ['Wijkagent', 150, 3, 3, 2, 100, 100, 90],
            ['Brigadier', 400, 12, 10, 5, 325, 300, 200],
            ['Inspecteur', 850, 25, 20, 10, 1500, 1300, 600],
            ['Commissaris', 1700, 32, 27, 17, 3750, 3000, 1000],
            ['Korpschef', 3000, 45, 40, 20, 8500, 5500, 2500],
        ]],
        ['Ziekenhuis', 'stethoscope', 'dokter Radcliffe', 'Red levens en leer waar het pijn doet.', [
            ['Baliemedewerker', 200, 3, 5, 2, 120, 150, 100],
            ['Student geneeskunde', 500, 10, 20, 7, 320, 400, 250],
            ['Verpleger', 1000, 18, 30, 15, 1200, 1500, 1000],
            ['Kinderarts', 2000, 25, 38, 20, 2000, 2250, 1750],
            ['Chirurg', 3500, 32, 45, 25, 3500, 4000, 3000],
        ]],
    ];
    foreach ($jobs as $order => [$name, $icon, $boss, $description, $ranks]) {
        $jobId = Db::insert('INSERT INTO jobs (name, icon, boss, description, sort_order) VALUES (?, ?, ?, ?, ?)', [$name, $icon, $boss, $description, $order]);
        foreach ($ranks as $rank) {
            Db::run('INSERT INTO job_ranks (job_id, name, wage, strength_gain, labour_gain, iq_gain, strength_min, labour_min, iq_min) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', [$jobId, ...$rank]);
        }
    }

    // naam, icoon, uitleg, prijs, dagen, kracht, snelheid, verdediging, werkkracht, IQ, roofkunst
    $courses = [
        ['Avondschool', 'book-open', 'Leren lezen, schrijven en tellen. Vooral tellen.', 500, 1, 0, 0, 0, 0, 20, 0],
        ['Boekhouden', 'calculator', 'Twee boekhoudingen bijhouden zonder je te vergissen.', 2500, 1, 0, 0, 0, 15, 30, 0],
        ['Parkour', 'footprints', 'Over daken, hekken en agenten heen.', 6000, 2, 0, 70, 0, 0, 0, 0],
        ['Zelfverdediging', 'shield', 'Een klap opvangen en er twee teruggeven.', 8000, 2, 50, 0, 70, 0, 0, 0],
        ['Verpleegkunde', 'briefcase-medical', 'Wonden hechten zonder vragen te stellen. Goed voor een baan in het ziekenhuis.', 12000, 2, 0, 0, 0, 40, 90, 0],
        ['Slotenmaker', 'key-round', 'Elk slot gaat open. Je pleegt betere overvallen op bedrijven.', 30000, 3, 0, 40, 0, 0, 20, 10],
        ['Politieschool', 'siren', 'Leer hoe de vijand denkt. Goed voor een baan bij de politie.', 60000, 4, 160, 0, 80, 120, 130, 0],
        ['Rechten', 'scale', 'Elke wet heeft een achterdeur.', 150000, 5, 0, 0, 0, 80, 420, 0],
        ['Bouwkunde', 'hard-hat', 'Huizen bouwen, tunnels graven en beton storten.', 200000, 5, 200, 0, 0, 450, 80, 0],
        ['Commandotraining', 'crosshair', 'Een week in de modder. Wie het volhoudt, is niet bang meer.', 500000, 7, 450, 450, 450, 0, 0, 0],
        ['Meesterdief', 'hand-coins', 'De oude meester leert je alles, behalve zijn naam.', 750000, 7, 0, 250, 0, 0, 100, 30],
        ['Universiteit', 'graduation-cap', 'Tien dagen blokken voor een diploma dat echt is.', 1500000, 10, 0, 0, 0, 300, 1200, 0],
    ];
    foreach ($courses as $course) {
        Db::run('INSERT INTO courses (name, icon, description, price, days, strength, agility, guard_skill, labour, iq, rob_skill) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', $course);
    }

    // naam, icoon, uitleg, prijs, plaatsen, groei, rangen [naam, loon, winst kracht/werkkracht/IQ]
    $types = [
        ['Bloemenwinkel', 'flower-2', 'Voor begrafenissen hoef je nooit ver te zoeken.', 100000, 4, 1, [
            ['Bloemist', 500, 12.5, 25, 0], ['Schoonmaker', 750, 0, 20, 10],
        ]],
        ['Vuurwerkkraam', 'rocket', 'Knallend succes, met feestdagen en zonder.', 500000, 4, 2, [
            ['Verkoper', 1000, 0, 15.25, 30.5], ['Productmanager', 2500, 10, 20, 0], ['Kassier', 5000, 12, 0, 25],
        ]],
        ['Kapsalon', 'scissors', 'Knippen, scheren en alles horen wat er in de stad gebeurt.', 750000, 4, 3, [
            ['Kapper', 800, 0, 12.5, 25], ['Schoonmaker', 1400, 10, 20, 0], ['Haarwasser', 2100, 25, 12.5, 0],
        ]],
        ['Advocatenkantoor', 'scale', 'Onschuldig tot je rekening betaald is.', 4000000, 6, 4, [
            ['Receptionist', 600, 0, 15, 30], ['Schoonmaker', 800, 10, 20, 0], ['Advocaat', 1200, 0, 20, 40],
        ]],
        ['Autohandel', 'car', 'Nieuwe en bijna nieuwe wagens. Vraag niet waar ze vandaan komen.', 6000000, 8, 5, [
            ['Receptionist', 900, 0, 17, 34], ['Schoonmaker', 1400, 10, 20, 0], ['Verkoper', 3400, 15, 30, 0],
        ]],
        ['Voetbalclub', 'trophy', 'Word kampioen, of koop de scheidsrechter.', 12000000, 10, 6, [
            ['Keeper', 3100, 7, 25, 0], ['Scheidsrechter', 3150, 10, 15, 0], ['Speler', 3500, 0, 28, 7],
        ]],
    ];
    foreach ($types as [$name, $icon, $description, $price, $spots, $growth, $ranks]) {
        $typeId = Db::insert('INSERT INTO company_types (name, icon, description, price, start_spots, growth) VALUES (?, ?, ?, ?, ?, ?)', [$name, $icon, $description, $price, $spots, $growth]);
        foreach ($ranks as $rank) {
            Db::run('INSERT INTO company_ranks (type_id, name, wage, strength_gain, labour_gain, iq_gain) VALUES (?, ?, ?, ?, ?, ?)', [$typeId, ...$rank]);
        }
    }
};
