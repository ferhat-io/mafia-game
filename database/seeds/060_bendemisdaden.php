<?php

/**
 * Zeven misdaden voor een hele bende, van een tankstation tot de nationale bank.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

use App\Core\Db;

// naam, icoon, leden, minste en hoogste buit, uitleg, begin, gelukt, mislukt
$crimes = [
    ['Het tankstation', 'fuel', 2, 5000, 12000, 'Een nachtwinkel aan de snelweg. Eentje rijdt, eentje loopt naar binnen.',
        'Om drie uur \'s nachts rijden jullie met gedoofde lichten de parking op.',
        'De kassier legt alles op de toonbank. Jullie zijn weg voor zijn koffie koud is.',
        'Onder de toonbank zat een knop. Jullie scheuren weg met lege handen en een sirene achter jullie.'],
    ['De juwelier', 'gem', 3, 20000, 45000, 'Een etalage, een hamer en twee minuten voor de politie er is.',
        'Eén houdt de straat in de gaten, twee stappen met een bivakmuts naar binnen.',
        'De vitrines liggen aan scherven en de tassen zitten vol goud.',
        'Het rolluik viel dicht voor jullie er waren. Binnen lachte de juwelier.'],
    ['De vrachtwagen', 'truck', 5, 75000, 150000, 'Een lading elektronica op een verlaten industrieterrein. De chauffeur stopt altijd voor een sigaret.',
        'Twee wagens sluiten de weg af, precies op de plek waar de chauffeur zijn sigaret opsteekt.',
        'De lading is al verkocht voor de chauffeur zijn baas kan bellen.',
        'De laadbak was leeg. Iemand heeft zijn mond voorbijgepraat.'],
    ['Het geldtransport', 'banknote', 8, 250000, 500000, 'Elke vrijdag dezelfde route, elke vrijdag dezelfde fout.',
        'Vrijdagochtend, een tunnel, een zogezegd wegenwerk en acht man in fluohesjes.',
        'De achterdeur springt open en de geldkoffers gaan van hand tot hand.',
        'De koffers spoten inkt over alles en iedereen. Geen enkel biljet is nog iets waard.'],
    ['De haven', 'ship', 12, 800000, 1500000, 'Een container die niet op de lijst staat. De kraanman staat op jullie loonlijst.',
        'De kraanman zet de container op de verkeerde vrachtwagen, en de poort gaat vanzelf open.',
        'Voor de zon op is, ligt de hele lading verspreid over de stad.',
        'De douane stond al te wachten. Jullie laten alles achter en springen in het water.'],
    ['Het casino', 'dices', 18, 2500000, 5000000, 'Gasten aan elke tafel, een man in de camerakamer en een tunnel onder de kluis.',
        'Iedereen zit op zijn plaats als om middernacht het licht uitvalt.',
        'Als het licht weer aangaat, is de kluis leeg en zit iedereen nog braaf te kaarten.',
        'De noodstroom sprong aan na drie seconden. Veel te vroeg.'],
    ['De nationale bank', 'landmark', 25, 8000000, 15000000, 'Het plan van je leven. Wekenlang voorbereid, een nacht om het waar te maken.',
        'Vijf ploegen, vijf ingangen en een horloge dat voor iedereen gelijk loopt.',
        'De stad wordt wakker met een lege kluis en niemand die iets gezien heeft.',
        'Eén van de horloges liep achter. De hele straat stond vol blauwe lichten.'],
];

return static function () use ($crimes): void {
    foreach ($crimes as $crime) {
        Db::run('INSERT INTO gang_crimes (name, icon, members_needed, cash_min, cash_max, description, start_text, success_text, fail_text) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', $crime);
    }
};
