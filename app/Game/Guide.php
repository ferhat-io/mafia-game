<?php

/**
 * De handleiding: onderwerpen per groep, met de getallen uit de instellingen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

final class Guide
{
    /** @return array<string, list<array>> groep => onderwerpen */
    public static function groups(): array
    {
        $groups = [];
        foreach (self::topics() as $slug => $topic) {
            $groups[$topic['group']][] = ['slug' => $slug] + $topic;
        }

        return $groups;
    }

    public static function find(string $slug): ?array
    {
        $topic = self::topics()[$slug] ?? null;

        return $topic === null ? null : ['slug' => $slug] + $topic;
    }

    /** Volgende onderwerp, om verder te lezen. */
    public static function after(string $slug): ?array
    {
        $slugs = array_keys(self::topics());
        $next = $slugs[(int) array_search($slug, $slugs, true) + 1] ?? null;

        return $next === null ? null : self::find($next);
    }

    /** @return list<array> Onderwerpen waar alle zoekwoorden in staan, met een stukje tekst. */
    public static function search(string $query): array
    {
        $words = preg_split('/\s+/', mb_strtolower(trim($query)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $found = [];
        foreach (self::topics() as $slug => $topic) {
            $text = Markup::plain(implode(' ', array_map(static fn (string $h, string $t): string => "{$h}. {$t}", array_keys($topic['parts']), $topic['parts'])), 100000);
            $title = mb_strtolower($topic['title']);
            $haystack = "{$title} " . mb_strtolower("{$topic['summary']} {$text}");
            $score = 0;
            foreach ($words as $word) {
                if (!str_contains($haystack, $word)) {
                    continue 2;
                }
                $score += (str_contains($title, $word) ? 50 : 0) + substr_count($haystack, $word);
            }
            $found[] = ['slug' => $slug, 'score' => $score, 'snippet' => self::snippet($text, $words[0] ?? '')] + $topic;
        }
        usort($found, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        return $found;
    }

    /** Stukje tekst rond het zoekwoord, zonder halve woorden. */
    private static function snippet(string $text, string $word): string
    {
        $at = (int) mb_stripos($text, $word);
        if ($at > 60) {
            $text = '...' . preg_replace('/^\S*\s/u', '', mb_substr($text, $at - 60));
        }

        return Markup::plain($text, 170);
    }

    /** @return array<string, array{group: string, title: string, icon: string, summary: string, link: ?array, parts: array<string, string>}> */
    private static function topics(): array
    {
        static $topics = null;

        return $topics ??= [...self::start(), ...self::street(), ...self::money(), ...self::together()];
    }

    private static function topic(string $group, string $title, string $icon, string $summary, ?array $link, array $parts): array
    {
        return ['group' => $group, 'title' => $title, 'icon' => $icon, 'summary' => $summary, 'link' => $link, 'parts' => $parts];
    }

    /** Twee getallen als "10 tot 30". */
    private static function range(string $key, array $default): string
    {
        return implode(' tot ', array_map(num(...), config($key, $default)));
    }

    private static function percent(float $part): string
    {
        return num($part * 100) . '%';
    }

    private static function start(): array
    {
        $group = 'Beginnen';
        $minutes = num(config('regen.seconds') / 60);
        $hours = (int) config('straat.fight.newbie_hours', 24);
        $bank = cash(config('werk.bank.price', 20000));
        $slow = config('regen.normal');
        $fast = config('regen.vip');
        $refill = num(config('voorwerpen.temple.refill', 12));

        return [
            'je-eerste-dag' => self::topic($group, 'Je eerste dag', 'footprints', 'Wat je het best eerst doet als je net aankomt.', ['Naar de misdaden', '/misdaden'], [
                'Zo begin je' => <<<TEXT
                    Je komt aan met honderd dollar op zak. Dit werkt het best:

                    - Doe [b]misdaden[/b] tot je lef op is. Begin met klussen waar je slaagkans hoog is.
                    - Train daarna in de [b]sportschool[/b] met al je energie.
                    - Zoek een [b]baan[/b]. Je loon komt vanzelf, ook als je niet speelt.
                    - Kom over {$minutes} minuten terug. Je energie en je lef vullen zich vanzelf weer.
                    TEXT,
                'Waarom eerst de misdaden' => <<<'TEXT'
                    Je slaagkans hangt af van je wil, en trainen verlaagt je wil. Doe dus eerst je klussen en ga daarna pas naar de sportschool.
                    TEXT,
                'De eerste uren ben je veilig' => <<<TEXT
                    Een nieuwe speler is {$hours} uur beschermd. Niemand kan je dan aanvallen. Val je zelf iemand aan, dan is die bescherming meteen weg.
                    TEXT,
                'Waar je voor spaart' => <<<TEXT
                    - Een [b]betere woning[/b], want dan kan je wil hoger worden. Dat helpt bij alles wat je doet.
                    - Een [b]rekening bij de bank[/b] van {$bank}. Geld op je rekening kan niemand van je stelen.
                    - Een [b]wapen[/b] en iets om je te beschermen, voor je gaat vechten.
                    TEXT,
            ]),
            'energie-lef-wil-en-leven' => self::topic($group, 'Energie, lef, wil en leven', 'zap', 'De vier balken bovenaan en hoe je ze weer vult.', ['Naar de kristaltempel', '/kristaltempel'], [
                'Waar ze voor dienen' => <<<'TEXT'
                    - [b]Energie[/b] gebruik je om te trainen, te vechten en gevangenen te bevrijden.
                    - [b]Lef[/b] heb je nodig voor misdaden. Een grotere klus vraagt meer lef.
                    - [b]Wil[/b] bepaalt hoeveel een training oplevert en hoe groot je slaagkans is bij een misdaad.
                    - [b]Leven[/b] verlies je in een gevecht. Staat het op nul, dan lig je in het ziekenhuis.
                    TEXT,
                'Vanzelf herstellen' => 'Elke ' . $minutes . " minuten krijg je een deel terug, ook als je niet speelt.\n\n"
                    . '- Energie: ' . self::percent($slow['energy']) . ', met VIP ' . self::percent($fast['energy']) . "\n"
                    . '- Lef: ' . self::percent($slow['brave']) . ', met VIP ' . self::percent($fast['brave']) . "\n"
                    . '- Leven: ' . self::percent($slow['health']) . ', met VIP ' . self::percent($fast['health']) . "\n"
                    . '- Wil: ' . num($slow['will']) . ' punten, met VIP ' . num($fast['will']) . ' punten',
                'Sneller vullen' => <<<TEXT
                    - Eten uit de winkel geeft energie.
                    - Een verband of een EHBO-kist geeft leven.
                    - In de kristaltempel vul je al je energie bij voor {$refill} kristallen.
                    - Een Wildrank vult je wil helemaal bij.
                    TEXT,
                'Een hoger maximum' => <<<'TEXT'
                    Bij elk level stijgen je energie en je lef met 2 en je leven met 50. Je wil stijgt alleen met een betere woning.
                    TEXT,
            ]),
            'misdaden' => self::topic($group, 'Misdaden', 'skull', 'Je eerste inkomen: snel geld, met de cel als risico.', ['Naar de misdaden', '/misdaden'], [
                'Hoe het werkt' => <<<'TEXT'
                    Kies een klus. Je ziet vooraf hoeveel lef ze kost, wat de buit is en hoe groot je kans is. Daarna zijn er drie mogelijkheden:

                    - Het lukt. Je krijgt de buit en ervaring.
                    - Het mislukt, maar je komt weg. Je bent alleen je lef kwijt.
                    - Je wordt gepakt. Dan zit je een tijd in de cel.
                    TEXT,
                'Je slaagkans verhogen' => <<<'TEXT'
                    Je kans stijgt met je wil en je level. Doe je klussen dus met een volle balk wil, en koop een betere woning zodat die balk langer wordt.
                    TEXT,
                'Voorwerpen als buit' => <<<'TEXT'
                    Bij sommige klussen krijg je geen geld, maar een voorwerp, zoals een gestolen wagen. Die verkoop je in je inventaris of op de marktplaats.
                    TEXT,
            ]),
            'sportschool' => self::topic($group, 'Sportschool en eigenschappen', 'dumbbell', 'Sterker worden, en waar elke eigenschap voor dient.', ['Naar de sportschool', '/sportschool'], [
                'Trainen' => <<<'TEXT'
                    Elke set kost 1 energie en een beetje wil. Hoe meer wil je hebt, hoe meer je per set wint. In de cel train je aan halve kracht, in het ziekenhuis en op reis kan je niet trainen.
                    TEXT,
                'Wat je in de sportschool traint' => <<<'TEXT'
                    - [b]Kracht[/b]: je klappen komen harder aan.
                    - [b]Snelheid[/b]: je raakt vaker, je wordt minder vaak geraakt en je slaat vaker als eerste.
                    - [b]Verdediging[/b]: je verliest minder leven per klap.
                    - [b]Werkkracht[/b]: nodig voor betere banen.
                    TEXT,
                'Wat je ergens anders leert' => <<<'TEXT'
                    - [b]IQ[/b] krijg je op school en in de kristaltempel. Je hebt het nodig voor banen.
                    - [b]Roofkunst[/b] krijg je op school en in de kristaltempel. Daarmee overval je bedrijven.
                    TEXT,
            ]),
            'levels' => self::topic($group, 'Ervaring en levels', 'star', 'Hoe je stijgt en wat je ermee wint.', ['Naar de toplijst', '/toplijst'], [
                'Ervaring verdienen' => <<<'TEXT'
                    Je krijgt ervaring voor gelukte misdaden, gewonnen gevechten en je werk. De gouden ring rond je foto toont hoe ver je staat. Is de ring vol, dan ga je een level omhoog.
                    TEXT,
                'Wat een level oplevert' => <<<'TEXT'
                    - 2 extra energie, 2 extra lef en 50 extra leven.
                    - Een betere slaagkans bij misdaden.
                    - Nieuwe steden om naartoe te reizen.
                    - Een hogere inzet in het casino.
                    TEXT,
                'Let op' => <<<'TEXT'
                    Een hoger level heeft ook een prijs. Je borg, je dokter en je lijfwacht worden duurder, want die rekenen per level.
                    TEXT,
            ]),
        ];
    }

    private static function street(): array
    {
        $group = 'De straat';
        $f = static fn (string $key, mixed $default): mixed => config("straat.{$key}", $default);
        $turns = num($f('street.turns', 25));
        $part = self::percent((float) $f('fight.energy_part', 0.5));
        $target = self::percent((float) $f('fight.target_health', 0.5));
        $own = self::percent((float) $f('fight.own_health', 0.1));
        $repeat = num($f('fight.repeat_minutes', 60));
        $finish = num($f('fight.finish_minutes', 10));
        $second = self::percent((float) $f('fight.second_weapon', 0.25));
        $lost = self::range('straat.fight.lost_minutes', [5, 15]);
        $guard = self::range('straat.fight.guard_minutes', [10, 30]);
        $mug = self::range('straat.fight.mug_percent', [2, 6]);
        $mugBed = self::range('straat.fight.mug_minutes', [20, 40]);
        $beatBed = self::range('straat.fight.beat_minutes', [50, 100]);
        $leaveBed = self::range('straat.fight.leave_minutes', [10, 20]);
        $start = num($f('ladder.start_score', 100));
        $points = self::range('straat.ladder.points', [12, 24]);
        $winners = num($f('ladder.winners', 10));
        $hit = cash($f('hit.per_level', 10000));
        $secret = cash($f('hit.anonymous', 50000));
        $hitBed = self::range('straat.hit.minutes', [70, 160]);
        $hitRest = num($f('hit.rest_hours', 12));
        $fireEnergy = num($f('arson.energy', 10));
        $fireCash = cash($f('arson.per_level', 200));
        $fireWill = self::percent(1 - (float) $f('arson.will_part', 0.5));
        $guardCash = cash($f('bodyguard.cash_per_level', 10000));
        $guardGems = num($f('bodyguard.crystals', 10));
        $bail = cash($f('jail.bail_per_level', 2000));
        $bust = num($f('jail.bust_energy', 10));
        $doctor = cash($f('hospital.doctor_per_minute', 50));

        return [
            'achterbuurt' => self::topic($group, 'Achterbuurt', 'search', 'Zoek in de steegjes naar geld en spullen.', ['Naar de achterbuurt', '/straat'], [
                'Zoeken' => <<<TEXT
                    Je mag {$turns} keer per dag zoeken. Elke dag krijg je nieuwe beurten, oude beurten spaar je niet op. Zoeken kost verder niets.
                    TEXT,
                'Kies je plek' => <<<'TEXT'
                    Er zijn een paar plekken om te zoeken. Waar weinig te rapen valt, is het veilig. Waar het echte geld ligt, loop je meer kans op de cel of het ziekenhuis. Bij elke plek zie je vooraf wat je te wachten staat.
                    TEXT,
            ]),
            'aanvallen' => self::topic($group, 'Aanvallen', 'swords', 'Vechten met andere spelers en wat je eraan verdient.', ['Naar de doelwitten', '/aanvallen'], [
                'Wanneer je kan aanvallen' => <<<TEXT
                    - Jullie zijn in dezelfde stad, en geen van beiden zit vast.
                    - Je hebt minstens {$part} van je volle energie. Zoveel kost een gevecht ook.
                    - Je hebt zelf nog {$own} van je leven, en je doelwit nog {$target}.
                    - Je viel dezelfde speler de laatste {$repeat} minuten niet aan.

                    Leden van je eigen bende en nieuwe spelers kan je niet aanvallen.
                    TEXT,
                'Wie er wint' => <<<TEXT
                    Een gevecht wordt in een keer uitgerekend. Je [b]kracht[/b] en je wapen bepalen hoe hard je slaat, de [b]verdediging[/b] en het pantser van de ander hoeveel daarvan aankomt. Met [b]snelheid[/b] raak je vaker. Een tweede wapen telt voor {$second} mee.

                    Bij elk doelwit staat een inschatting: zwakker, even sterk of sterker dan jij.
                    TEXT,
                'Na je overwinning' => <<<TEXT
                    Je kiest binnen {$finish} minuten wat er met de verliezer gebeurt:

                    - [b]Beroven[/b]: je neemt {$mug}% van het geld dat hij op zak heeft. Hij ligt {$mugBed} minuten in het ziekenhuis.
                    - [b]In elkaar slaan[/b]: geen buit, maar hij ligt {$beatBed} minuten in het ziekenhuis.
                    - [b]Achterlaten[/b]: jij krijgt ervaring en hij ligt {$leaveBed} minuten in het ziekenhuis.
                    TEXT,
                'Als je verliest' => <<<TEXT
                    Dan lig je {$lost} minuten in het ziekenhuis. Heeft je doelwit een lijfwacht, dan kom je niet eens aan vechten toe en lig je er {$guard} minuten.
                    TEXT,
            ]),
            'vechttent-en-vechtladder' => self::topic($group, 'Vechttent en vechtladder', 'tent', 'Vechten voor prijzengeld en een plaats in de ranglijst.', ['Naar de vechttent', '/vechttent'], [
                'Vechttent' => <<<'TEXT'
                    In de tent staan vechters van zwak naar sterk. De eerste keer dat je er een verslaat, krijg je prijzengeld. Verlies je, dan lig je even in het ziekenhuis.
                    TEXT,
                'Vechtladder' => <<<TEXT
                    Schrijf je in voor de ladder van jouw level. Je begint met {$start} punten. Versla je iemand uit dezelfde ladder, dan pak je {$points} punten van hem af. Elke maandag krijgen de beste {$winners} geld en kristallen, en begint alles opnieuw.
                    TEXT,
            ]),
            'huurmoord-brand-en-lijfwacht' => self::topic($group, 'Huurmoord, brand en lijfwacht', 'crosshair', 'Iemand raken zonder zelf te vechten, en jezelf beschermen.', ['Naar de huurmoordenaar', '/huurmoordenaar'], [
                'Huurmoordenaar' => <<<TEXT
                    Een huurmoordenaar kost {$hit} per level van je doelwit en stuurt hem {$hitBed} minuten naar het ziekenhuis. Wil je dat hij niet weet wie betaalde, dan komt er {$secret} bij. Na een huurmoord blijft iemand {$hitRest} uur met rust.
                    TEXT,
                'Brandstichting' => <<<TEXT
                    Een huis in brand steken kost {$fireEnergy} energie en {$fireCash} per level van de bewoner. Lukt het, dan verliest hij {$fireWill} van zijn wil. Mislukt het, dan zit je in de cel of lig je zelf met brandwonden in het ziekenhuis.
                    TEXT,
                'Lijfwacht' => <<<TEXT
                    Een lijfwacht houdt elke aanval en elke huurmoord tegen. Hij kost {$guardCash} per level of {$guardGems} kristallen, telkens per uur.
                    TEXT,
            ]),
            'gevangenis' => self::topic($group, 'Gevangenis', 'lock', 'Vastzitten, vrijkomen en vrienden bevrijden.', ['Naar de gevangenis', '/gevangenis'], [
                'Je zit vast' => <<<'TEXT'
                    Bovenaan zie je hoelang nog. In de cel kan je geen misdaden plegen en niet vechten. Je kan wel trainen, aan halve kracht, en met anderen praten.
                    TEXT,
                'Iemand vrij krijgen' => <<<TEXT
                    - [b]Borg betalen[/b] kost {$bail} per level van de gevangene en lukt altijd.
                    - [b]Bevrijden[/b] kost {$bust} energie. Je kans stijgt als je al veel misdaden deed en daalt als de gevangene een hoog level heeft. Word je gepakt, dan zit je er zelf.
                    TEXT,
            ]),
            'ziekenhuis' => self::topic($group, 'Ziekenhuis', 'cross', 'Wat er gebeurt als je gewond bent.', ['Naar het ziekenhuis', '/ziekenhuis'], [
                'Je bent gewond' => <<<'TEXT'
                    Zolang je in het ziekenhuis ligt, kan je bijna niets doen. Het voordeel: niemand kan je aanvallen.
                    TEXT,
                'Sneller naar buiten' => <<<TEXT
                    - De dokter kost {$doctor} per minuut die je nog moet liggen, maal je level.
                    - Een verband of een EHBO-kist maakt je verblijf korter.
                    TEXT,
            ]),
        ];
    }

    private static function money(): array
    {
        $group = 'Geld';
        $w = static fn (string $key, mixed $default): mixed => config("werk.{$key}", $default);
        $bank = cash($w('bank.price', 20000));
        $bankFee = self::percent((float) $w('bank.fee', 0.02));
        $bankMax = cash($w('bank.fee_max', 10000));
        $bankRate = self::percent((float) $w('bank.interest', 0.02));
        $cyber = cash($w('cyber.price', 10000000));
        $cyberFee = self::percent((float) $w('cyber.fee', 0.15));
        $cyberMax = cash($w('cyber.fee_max', 1500000));
        $cyberRate = self::percent((float) $w('cyber.interest', 0.07));
        $companyLevel = num($w('company.min_level', 5));
        $resale = self::percent((float) $w('house_resale', 1.0));
        $plane = cash($w('travel.plane.price', 24000));
        $train = cash($w('travel.train.price', 15000));
        $car = cash($w('travel.car.price', 3000));
        $refill = num(config('voorwerpen.temple.refill', 12));
        $iq = num(config('voorwerpen.temple.iq', 5));
        $gemCash = cash(config('voorwerpen.temple.cash', 200));
        $rob = num(config('voorwerpen.temple.rob', 200));
        $box = cash(config('casino.box.price', 1000));
        $boxDay = num(config('casino.box.per_day', 5));

        return [
            'bank' => self::topic($group, 'Bank en cyberbank', 'landmark', 'Je geld veilig bewaren en rente krijgen.', ['Naar de bank', '/bank'], [
                'Waarom een rekening' => <<<'TEXT'
                    Geld op zak kan een andere speler van je stelen. Geld op de bank niet. En elke nacht krijg je rente.
                    TEXT,
                'De bank' => <<<TEXT
                    Een rekening kost eenmalig {$bank}. Storten kost {$bankFee}, met een maximum van {$bankMax}. Geld opnemen is gratis. Je krijgt {$bankRate} rente per nacht.
                    TEXT,
                'De cyberbank' => <<<TEXT
                    Voor wie echt rijk is. Een rekening kost {$cyber} en storten kost {$cyberFee}, tot hoogstens {$cyberMax}. Daar staat {$cyberRate} rente per nacht tegenover.
                    TEXT,
            ]),
            'baan' => self::topic($group, 'Baan', 'briefcase', 'Elke dag loon, ook als je niet speelt.', ['Naar je baan', '/baan'], [
                'Werken' => <<<'TEXT'
                    Kies een baan waar je goed genoeg voor bent. Elke dag krijg je loon en ervaring, zonder dat je iets moet doen.
                    TEXT,
                'Promotie' => <<<'TEXT'
                    Elke baan heeft verschillende functies. Voor een betere functie heb je meer werkkracht, IQ of kracht nodig. Haal je dat, vraag dan zelf om promotie.
                    TEXT,
            ]),
            'school' => self::topic($group, 'School', 'graduation-cap', 'Opleidingen die je eigenschappen verhogen.', ['Naar de school', '/school'], [
                'Een opleiding volgen' => <<<'TEXT'
                    Je betaalt een keer en wacht dan een of meer dagen op je diploma. Intussen speel je gewoon verder. Je volgt een opleiding tegelijk en elke opleiding maar een keer.
                    TEXT,
                'Wat je eraan hebt' => <<<'TEXT'
                    Met een diploma stijgen je eigenschappen, zoals IQ, kracht of roofkunst. Bij elke opleiding staat wat je precies wint.
                    TEXT,
            ]),
            'bedrijf' => self::topic($group, 'Bedrijf', 'building-2', 'Je eigen zaak of werken bij iemand anders.', ['Naar je bedrijf', '/bedrijf'], [
                'Een bedrijf oprichten' => <<<TEXT
                    Vanaf level {$companyLevel} kan je een bedrijf oprichten. Elke nacht komen er klanten langs en brengen ze geld in de kas. Hoe beter de naam van je bedrijf en hoe meer actieve mensen, hoe meer klanten.
                    TEXT,
                'Werken in een bedrijf' => <<<'TEXT'
                    Je krijgt loon van de directeur, je eigenschappen stijgen en je verdient bedrijfspunten. Met die punten koop je voordelen.
                    TEXT,
                'Overvallen' => <<<'TEXT'
                    Een bedrijf kan overvallen worden. Is de roofkunst van de dief hoger dan de beveiliging, dan is hij weg met een deel van de kas. Anders wacht de cel. Als directeur koop je dus beter wat extra beveiliging.
                    TEXT,
            ]),
            'woning' => self::topic($group, 'Woning', 'key-round', 'Een beter huis geeft je meer wil.', ['Naar het vastgoed', '/vastgoed'], [
                'Waarom verhuizen' => <<<'TEXT'
                    Je woning bepaalt hoe hoog je wil kan worden. Met meer wil lukken misdaden vaker en win je meer in de sportschool. Daarom is een huis bijna altijd je beste aankoop.
                    TEXT,
                'Kopen en verkopen' => <<<TEXT
                    Je huidige huis ruil je in: je krijgt er {$resale} van de prijs voor terug en betaalt alleen het verschil.
                    TEXT,
            ]),
            'winkels-en-markt' => self::topic($group, 'Winkels en marktplaats', 'store', 'Kopen, verkopen en je eigen winkel openen.', ['Naar de winkels', '/winkels'], [
                'Winkels' => <<<'TEXT'
                    In elke stad zijn er andere winkels. Je koopt er eten, medicijnen, wapens en bescherming. Wat je niet meer nodig hebt, verkoop je in je inventaris.
                    TEXT,
                'Wapens en bescherming' => <<<'TEXT'
                    Een wapen helpt pas als je het vastneemt. Dat doe je in je inventaris. Je draagt twee wapens en een pantser tegelijk.
                    TEXT,
                'Handelen met spelers' => <<<'TEXT'
                    Op de marktplaats zet je spullen te koop voor geld of kristallen. Je kan ook je eigen winkel openen bij de spelerswinkels.
                    TEXT,
            ]),
            'kristallen' => self::topic($group, 'Kristallen', 'gem', 'Zeldzaam, en overal bruikbaar.', ['Naar de kristaltempel', '/kristaltempel'], [
                'Hoe je eraan komt' => <<<'TEXT'
                    Je vindt ze in de achterbuurt, in geluksdozen en bij de vechtladder. Je kan ze ook kopen van andere spelers op de kristalmarkt, of krijgen bij een VIP-pakket.
                    TEXT,
                'Wat je ermee doet' => <<<TEXT
                    In de kristaltempel ruil je ze in:

                    - {$refill} kristallen vullen al je energie.
                    - 1 kristal wordt {$iq} IQ.
                    - 1 kristal wordt {$gemCash}.
                    - {$rob} kristallen worden 1 roofkunst.

                    Verkopen aan een speler brengt vaak meer op dan inruilen voor geld.
                    TEXT,
            ]),
            'casino' => self::topic($group, 'Casino', 'dices', 'Gokken met geld dat je kan missen.', ['Naar het casino', '/casino'], [
                'De spellen' => <<<TEXT
                    Je vindt er gokkasten, roulette, blackjack en de geluksdoos. Een doos kost {$box} en je opent er hoogstens {$boxDay} per dag.
                    TEXT,
                'Hoeveel je mag inzetten' => <<<'TEXT'
                    De hoogste inzet hangt af van je level. Op lange termijn wint het huis altijd. Speel dus met wat je kan missen.
                    TEXT,
            ]),
            'reizen' => self::topic($group, 'Reizen', 'plane', 'Andere steden, andere winkels en andere doelwitten.', ['Naar het reisbureau', '/reisbureau'], [
                'Zo reis je' => <<<TEXT
                    Kies een stad waar je level hoog genoeg voor is, en hoe je gaat:

                    - Vliegtuig: {$plane}, het snelst.
                    - Trein: {$train}, duurt langer.
                    - Wagen: {$car}, het traagst.

                    Onderweg kan je niets doen. Niemand kan je dan ook aanvallen.
                    TEXT,
            ]),
        ];
    }

    private static function together(): array
    {
        $group = 'Samen';
        $gang = cash(config('bendes.price', 5000));
        $hours = num(config('bendes.crime_hours', 24));
        $respect = num(config('bendes.respect_start', 100));
        $perWin = num(config('bendes.respect_per_win', 2));
        $adPrice = cash(config('gemeenschap.ad_price'));
        $adDays = num(config('gemeenschap.ad_days'));
        $energy = self::percent(config('regen.vip.energy'));
        $brave = self::percent(config('regen.vip.brave'));

        return [
            'bendes' => self::topic($group, 'Bendes', 'users', 'Samen sta je sterker dan alleen.', ['Naar de bendes', '/bendes'], [
                'Lid worden' => <<<'TEXT'
                    Zoek een bende uit en solliciteer met een korte uitleg over jezelf. De leiding beslist. Je kan maar in een bende tegelijk zitten.
                    TEXT,
                'Zelf een bende beginnen' => <<<TEXT
                    Een bende oprichten kost {$gang}. Je bent dan de baas en kiest wie er bij mag. Later koop je plaats bij voor meer leden.
                    TEXT,
                'Kas en wapenkamer' => <<<'TEXT'
                    Elk lid kan geld en kristallen in de kas leggen. De leiding verdeelt ze en leent wapens uit de wapenkamer uit.
                    TEXT,
                'Bendemisdaden' => <<<TEXT
                    Met genoeg leden bereidt je bende samen een grote klus voor. Na {$hours} uur hoor je of het gelukt is. De buit gaat naar de kas.
                    TEXT,
                'Oorlog en respect' => <<<TEXT
                    Elke bende begint met {$respect} respect. In een oorlog neemt elk gewonnen gevecht {$perWin} respect af van de vijand. Een bende zonder respect bestaat niet meer. Wil je dat niet meemaken, dan kan de leiding zich overgeven.
                    TEXT,
            ]),
            'post-en-contacten' => self::topic($group, 'Post en contacten', 'mail', 'Berichten, meldingen, vrienden en je zwarte lijst.', ['Naar je postvak', '/postvak'], [
                'Postvak' => <<<'TEXT'
                    Hier lees je berichten van andere spelers. Een bericht sturen doe je vanaf het profiel van een speler of in je postvak zelf.
                    TEXT,
                'Gebeurtenissen' => <<<'TEXT'
                    Alles wat jou overkomt staat bij Gebeurtenissen: wie je aanviel, wie je geld stuurde en wie je uit de cel haalde. Het rode bolletje toont hoeveel er nieuw zijn.
                    TEXT,
                'Vrienden en vijanden' => <<<'TEXT'
                    Zet spelers bij je contacten of je vrienden, dan vind je ze snel terug. Valt iemand je lastig, zet hem dan op je zwarte lijst.
                    TEXT,
            ]),
            'forum-en-krant' => self::topic($group, 'Forum en krant', 'messages-square', 'Praten, adverteren en je tekst opmaken.', ['Naar het forum', '/forum'], [
                'Het forum' => <<<'TEXT'
                    Op elk bord open je een onderwerp of antwoord je op een ander. Je eigen berichten kan je altijd aanpassen. Schrijft iemand iets wat niet kan, druk dan op Meld.
                    TEXT,
                'Tekst opmaken' => <<<'TEXT'
                    Boven het tekstvak staan knoppen voor vet, cursief, een citaat, een link en een lijst. Selecteer een stuk tekst en druk op een knop. Smileys uit je toetsenbord werken gewoon.
                    TEXT,
                'De krant' => <<<TEXT
                    In de krant lees je het nieuws van de stad. Voor {$adPrice} staat je eigen advertentie er {$adDays} dagen in.
                    TEXT,
            ]),
            'vip' => self::topic($group, 'VIP', 'crown', 'Sneller herstellen voor wie het spel steunt.', ['Naar VIP', '/vip'], [
                'Wat je krijgt' => <<<TEXT
                    Met VIP herstel je sneller: {$energy} energie en {$brave} lef per keer. Bij de meeste pakketten krijg je ook geld, kristallen of IQ. VIP kopen hoeft niet, je kan het hele spel gratis spelen.
                    TEXT,
            ]),
            'veilig-spelen' => self::topic($group, 'Veilig spelen', 'shield-check', 'Je account beschermen en iemand melden.', ['Lees de spelregels', '/regels'], [
                'Je wachtwoord' => <<<'TEXT'
                    Gebruik een wachtwoord dat je nergens anders gebruikt. De crew vraagt er nooit naar. Krijg je toch zo'n bericht, meld het dan.
                    TEXT,
                'Wees voorzichtig met geld' => <<<'TEXT'
                    Geld dat je opstuurt, krijg je niet vanzelf terug. Handel met mensen die je niet kent liever via de marktplaats.
                    TEXT,
                'Iemand melden' => <<<'TEXT'
                    Breekt een speler de regels, ga dan naar het [b]Meldpunt[/b]. De speler krijgt niet te zien wie hem meldde. Zit je met een andere vraag, gebruik dan het contactformulier.
                    TEXT,
            ]),
        ];
    }
}
