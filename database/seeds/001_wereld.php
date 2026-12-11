<?php

/**
 * Vaste spelgegevens: steden, huizen en misdaden.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

use App\Core\Db;

$world = [
    // naam, uitleg, vanaf level, reistijd in minuten
    'cities' => [
        ['Thuisstad', 'Hier begint iedereen, zonder cent op zak.', 1, 0],
        ['Spanje', 'Waar het illegale legaal wordt.', 1, 2],
        ['Las Vegas', 'Hier gaat iedereen heen voor het grote geld.', 10, 5],
        ['Dubai', 'Leun achterover en verdien met gemak.', 25, 10],
        ['Argentinië', 'De plek waar de onschuldige altijd de schuld krijgt.', 50, 20],
        ['Bahama\'s', 'Rust uit en vergeet je misdaadleven.', 90, 30],
        ['Verenigde Staten', 'Altijd al eens willen gaan? Dit is je kans.', 150, 40],
        ['Tsu Teichu', 'Beroemd om zijn superwapens.', 200, 50],
    ],

    // naam, prijs, hoogste wilskracht
    'houses' => [
        ['Kraakpand', 0, 100], ['Hut', 50000, 125], ['Woonwagen', 100000, 150], ['Appartement', 150000, 200],
        ['Klein huis', 250000, 250], ['Groot huis', 500000, 300], ['Strandhuis', 750000, 400], ['Chalet', 1000000, 500],
        ['Villa', 1500000, 600], ['Penthouse', 2000000, 650], ['Landhuis', 3500000, 900], ['Ranch', 5500000, 1100],
        ['Kasteel', 9500000, 1300], ['Motel', 14000000, 1500], ['Hotel', 30000000, 2000], ['Klein eiland', 45000000, 2600],
        ['Groot eiland', 75000000, 3400], ['Privé-eiland', 150000000, 4400],
    ],

    // Per groep: icoon en misdaden met
    // naam, lef, wilsfactor, leveldeler, geld, buit, cel in minuten, misdaadpunten, uitleg, gelukt, mislukt, gepakt
    'crimes' => [
        ['Kruimelwerk', 'wallet', [
            ['Goten afzoeken', 1, 0.8 / 1, 4, 10, null, 10, 10, 'Zoek rond het buurthuis naar kleingeld. Weinig geld, bijna geen risico.', 'Tussen de bladeren vind je een paar dollar.', 'Alleen peuken en doppen. Geen cent te vinden.', 'Een agent vindt je gedrag verdacht en neemt je mee.'],
            ['Onder de barak', 1, 0.8 / 1.5, 4, 20, null, 5, 10, 'Dave van de straat verstopt zijn geld onder zijn barak. Wacht tot hij slaapt.', 'Je graaft een koffieblik met geld op.', 'Dave was je voor en heeft alles verplaatst.', 'Dave wordt wakker en belt de politie.'],
            ['Muziek-cd\'s', 3, 0.8 / 3, 4, 30, null, 7, 15, 'Verkoop gekopieerde cd\'s op de markt voor iemand doorheeft dat ze leeg zijn.', 'De hele stapel is weg voor de middag.', 'Niemand koopt nog cd\'s vandaag.', 'Je beste klant blijkt een agent in burger.'],
            ['Dvd\'s', 3, 0.8 / 3.5, 4, 34, null, 10, 15, 'Films die nog in de bioscoop draaien, vanuit je kofferbak.', 'Je verkoopt uit en rijdt rustig weg.', 'Het regent en de straat is leeg.', 'De politie doorzoekt je kofferbak.'],
            ['Hondenrennen', 30, 0.7 / 30, 5, 50000, null, 60, 60, 'Organiseer een illegale race en hou zelf de inzet bij.', 'Jouw hond wint en jij houdt de pot.', 'Je hond ging achter een kat aan.', 'De dierenpolitie valt de loods binnen.'],
            ['Fightclub', 85, 0.7 / 35.9, 25, 500000, null, 190, 190, 'Vecht in een kelder voor een zaal vol gokkers.', 'Een ronde, een stoot, een zak vol geld.', 'Je wordt wakker in een steeg, zonder geld.', 'Iemand heeft over de club gepraat. Inval.'],
            ['Dolgedraaid', 100, 0.7 / 35.9, 75, 1200000, null, 200, 200, 'Neem het op tegen een hele kroeg en neem de kassa mee.', 'Niemand staat nog recht, behalve jij.', 'De uitsmijter was toch groter dan gedacht.', 'Zes agenten waren nodig, maar ze hebben je.'],
            ['De grote slag', 200, 0.7 / 35.9, 125, 8000000, null, 400, 400, 'Kraak het systeem van de bank en maak een fortuin over.', 'Het geld staat op je rekening in het buitenland.', 'De firewall gooit je er net op tijd uit.', 'Je verbinding is getraceerd tot aan je deur.'],
        ]],
        ['Diefstal', 'hand-coins', [
            ['Zakkenrollen', 6, 0.8 / 6, 4, 50, null, 15, 20, 'Een drukke tramhalte en snelle vingers.', 'Portefeuille in je mouw, niemand merkte iets.', 'Hij hield zijn hand op zijn zak.', 'Je pols wordt vastgegrepen, recht door een agent.'],
            ['Straatschoffie', 6, 0.8 / 6.5, 4, 100, null, 25, 25, 'Een jonge dealer met te veel geld en te weinig vrienden.', 'Hij geeft alles af en rent weg.', 'Zijn vrienden stonden om de hoek.', 'Een patrouille zag het gebeuren.'],
            ['Zakenman', 6, 0.8 / 6.9, 4, 150, null, 25, 25, 'Net uit de bank, aktetas in de hand.', 'De aktetas zat vol biljetten.', 'Hij stapt net op tijd in een taxi.', 'Zijn chauffeur drukt je tegen de grond.'],
            ['Vervallen woning', 10, 0.8 / 10, 4, 260, null, 25, 25, 'Niemand woont er, zegt men. Er ligt wel nog iets.', 'Onder de vloer zit een oude spaarpot.', 'Iemand heeft het huis al leeggehaald.', 'Een buur zag je zaklamp.'],
            ['Appartement', 11, 0.8 / 11, 4, 400, null, 25, 25, 'De bewoners zijn op reis, het slot is goedkoop.', 'Juwelen en geld, binnen in vijf minuten.', 'Het alarm gaat af en je vlucht.', 'De deur valt dicht en de politie staat beneden.'],
            ['Het casino', 35, 0.6 / 35, 5, 70000, null, 70, 70, 'Loop binnen als gast, loop buiten met de kluis.', 'De bewaking lacht nog als je al weg bent.', 'De kluis heeft een tijdslot.', 'Elke camera stond op jou gericht.'],
            ['De dealer', 45, 0.7 / 35, 5, 80000, null, 90, 90, 'Een dealer belt zelden de politie. Meestal.', 'Hij legt alles op tafel.', 'Hij was gewapend en jij niet.', 'Hij was een informant.'],
            ['De bookmaker', 50, 0.7 / 35, 5, 90000, null, 100, 100, 'Net na de grote wedstrijd is zijn lade vol.', 'De hele inzet van de avond is van jou.', 'Hij had net alles uitbetaald.', 'Zijn klanten waren agenten.'],
        ]],
        ['Drugshandel', 'pill', [
            ['Pillen', 8, 0.8 / 8, 4, 200, null, 25, 25, 'Een kleine partij, snel door te verkopen aan de disco.', 'Je bent los voor middernacht.', 'De uitsmijter stuurt je weg.', 'Je koper had een penning.'],
            ['Wiet', 20, 0.8 / 8, 4, 500, null, 25, 25, 'Een zak van de zolder van een kennis.', 'Vaste klanten, vaste prijs.', 'De zolder is leeggehaald.', 'De geur verraadt je.'],
            ['LSD', 40, 0.8 / 8, 4, 1000, null, 25, 25, 'Kleine vierkantjes, grote winst.', 'Het hele festival kent je naam.', 'Je verliest je map in de modder.', 'Een drugshond gaat voor je zitten.'],
            ['Een container vol', 90, 0.7 / 35.9, 50, 1000000, null, 180, 180, 'Haal een container uit de haven voor de douane hem opent.', 'De container rijdt de poort uit.', 'De verkeerde container: vol bananen.', 'De douane wachtte op je.'],
        ]],
        ['Autodiefstal', 'car', [
            ['GS-R Turbo', 20, 0.8 / 20, 4, 0, 'GS-R Turbo', 40, 40, 'Snel, klein en overal geparkeerd.', 'Motor aan, lichten uit, weg.', 'De eigenaar komt net terug.', 'Het alarm hoorde de hele straat.'],
            ['F-150', 25, 0.7 / 25, 4, 0, 'F-150', 50, 50, 'Een pick-up die goed doorverkoopt.', 'Je rijdt hem recht naar de garage.', 'De sleutel brak in het slot.', 'Er zat een zender in.'],
            ['Hummer', 28, 0.7 / 28, 4, 0, 'Hummer', 56, 56, 'Opvallend, dus doe het snel.', 'Wie stopt er nu een Hummer?', 'Hij past niet door de poort.', 'Een helikopter volgt je al drie straten.'],
        ]],
        ['Huurmoord', 'crosshair', [
            ['De industrieel', 15, 0.8 / 15, 4, 2000, null, 35, 35, 'Een opdracht aan het busstation, een doelwit in een villa.', 'Het geld zit in je brievenbus als je thuiskomt.', 'Verkeerde man. De opdrachtgever betaalt niet.', 'Er stond een wagen te wachten.'],
            ['De cokebaron', 25, 0.7 / 25, 4, 25000, null, 50, 50, 'Hij heeft vijanden, jij hebt een prijs.', 'Een schot. Klus geklaard.', 'Hij droeg een vest.', 'Zijn lijfwachten waren agenten.'],
            ['De miljonair', 75, 0.7 / 35.9, 16, 140000, null, 150, 150, 'Zijn erfgenamen willen niet langer wachten.', 'De familie is je dankbaar.', 'Hij zat op zijn jacht.', 'De erfgenaam heeft gepraat.'],
            ['Huurling', 150, 0.7 / 35.9, 100, 4000000, null, 300, 300, 'Een opdracht waarover niemand ooit spreekt.', 'Niemand weet dat je er was.', 'Het doelwit kwam niet opdagen.', 'Dit was een val.'],
        ]],
        ['Brandstichting', 'flame', [
            ['Een huis', 30, 0.7 / 30, 5, 50000, null, 60, 60, 'De eigenaar wil het verzekeringsgeld en deelt met jou.', 'Binnen twee minuten staat alles in lichterlaaie.', 'De lucifers zijn nat.', 'Je ruikt nog naar benzine.'],
            ['Een brug', 85, 0.7 / 35.9, 25, 100000, null, 190, 190, 'Wie de brug controleert, controleert de wijk.', 'De hele wijk is van jou.', 'Beton brandt niet.', 'De brandweer haalt je van de pijler.'],
            ['Een hotel', 100, 0.7 / 35.9, 75, 200000, null, 200, 200, 'De concurrent van je baas loopt te goed.', 'Vanaf morgen is er maar één hotel.', 'De sprinklers deden hun werk.', 'De portier herkent je.'],
            ['Een magazijn', 200, 0.7 / 35.9, 125, 250000, null, 400, 400, 'Vol bewijs dat nooit gevonden mag worden.', 'Alleen as blijft over.', 'De wind stond verkeerd.', 'Iemand heeft je kenteken genoteerd.'],
        ]],
        ['Cybercrime', 'bug', [
            ['Simpel virus', 9, 0.8 / 10, 4, 400, null, 25, 25, 'Een diskette, een pc en twee minuten alleen.', 'Zijn scherm gaat op zwart.', 'Zijn virusscanner is nieuw.', 'De FBI volgde elk toetsaanslag.'],
            ['Polymorf virus', 9, 0.8 / 10, 4, 600, null, 30, 25, 'Verandert van vorm bij elke pc.', 'Niemand herkent het.', 'Het vernietigt zichzelf.', 'De FBI herkende het wel.'],
            ['Tunnelvirus', 9, 0.8 / 10, 4, 700, null, 33, 25, 'Kruipt onder de beveiliging door.', 'Je zit in het netwerk.', 'De tunnel loopt dood.', 'De FBI zat aan de andere kant.'],
            ['Bootvirus', 9, 0.8 / 10, 4, 800, null, 35, 25, 'Start nog voor de computer zelf start.', 'Betalen of niet meer opstarten.', 'De diskette is kapot.', 'Je liet je vingerafdruk achter.'],
            ['Macrovirus', 9, 0.8 / 10, 4, 900, null, 40, 25, 'Verstopt in een onschuldige factuur.', 'De boekhouding opent alles.', 'De factuur belandt in de spam.', 'De boekhouder belde de FBI.'],
            ['ActiveX-virus', 9, 0.8 / 10, 4, 950, null, 45, 25, 'Een klik op een website is genoeg.', 'Duizend klikken op een dag.', 'De site ligt plat.', 'De FBI had de site gekocht.'],
        ]],
    ],
];

return static function () use ($world): void {
    foreach ($world['cities'] as $city) {
        Db::run('INSERT INTO cities (name, description, min_level, travel_minutes) VALUES (?, ?, ?, ?)', $city);
    }
    foreach ($world['houses'] as $house) {
        Db::run('INSERT INTO houses (name, price, will_max) VALUES (?, ?, ?)', $house);
    }
    foreach ($world['crimes'] as $i => [$name, $icon, $crimes]) {
        $group = Db::insert('INSERT INTO crime_groups (name, icon, sort_order) VALUES (?, ?, ?)', [$name, $icon, $i + 1]);
        foreach ($crimes as $crime) {
            Db::run('INSERT INTO crimes (group_id, name, brave_cost, will_factor, level_divisor, cash_reward, loot, jail_minutes, crime_xp, description, success_text, fail_text, jail_text) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [$group, ...$crime]);
        }
    }
};
