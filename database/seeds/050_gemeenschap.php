<?php

/**
 * Borden, eerste onderwerpen, krant, poll en aankondiging.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

use App\Core\Db;

return static function (): void {
    $crew = 'De crew';

    // slug => [naam, uitleg, icoon, wie leest, wie een onderwerp opent]
    $boards = [
        'nieuws' => ['Nieuws', 'Wat er verandert in het spel. Alleen de crew opent hier een onderwerp, reageren mag iedereen.', 'megaphone', 'member', 'staff'],
        'algemeen' => ['Algemeen', 'Praten over alles wat er in de stad gebeurt.', 'messages-square', 'member', 'member'],
        'handel' => ['Handel', 'Wapens, kristallen en voorwerpen kopen en verkopen.', 'hand-coins', 'member', 'member'],
        'bendes' => ['Bendes', 'Leden zoeken, bondgenoten vinden en oorlog verklaren.', 'users', 'member', 'member'],
        'vragen' => ['Vragen', 'Iets niet duidelijk? Een andere speler weet het vast.', 'circle-question-mark', 'member', 'member'],
        'crew' => ['Achterkamer', 'Overleg van de crew. Spelers zien dit bord niet.', 'shield-check', 'staff', 'staff'],
    ];
    $ids = [];
    $order = 0;
    foreach ($boards as $slug => [$name, $description, $icon, $read, $topic]) {
        $ids[$slug] = Db::insert(
            'INSERT INTO forum_boards (slug, name, description, icon, read_role, topic_role, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$slug, $name, $description, $icon, $read, $topic, $order += 10],
        );
    }

    // bord => [titel, eerste bericht]
    $topics = [
        'nieuws' => ['Welkom op het forum', "Het forum is open. Hier lees je het nieuws, zoek je een bende en doe je zaken met andere spelers.\n\n[b]Een paar afspraken:[/b]\n- Blijf beleefd, ook tegen iemand die je net in het ziekenhuis sloeg.\n- Maak geen reclame voor andere spellen.\n- Zie je iets wat niet kan? Druk op Melden onder het bericht.\n\nVeel plezier en tot in de stad."],
        'handel' => ['Zo handel je veilig', "Geld dat je opstuurt, krijg je niet vanzelf terug. Let dus op:\n\n- Gebruik de marktplaats of de kristalmarkt. Daar krijg je altijd wat je betaalt.\n- Betaal nooit vooraf aan iemand die je niet kent.\n- Geef nooit je wachtwoord. Ook niet aan iemand die zegt dat hij van de crew is.\n\nWie anderen oplicht, vliegt in de federale gevangenis."],
        'bendes' => ['Zoek je een bende of leden?', "Zet hier wie je bent of wie je zoekt.\n\n[b]Zoek je een bende?[/b] Schrijf je level, wanneer je speelt en wat je goed kan.\n[b]Zoek je leden?[/b] Schrijf de naam van je bende, wat je verwacht en wat je te bieden hebt."],
        'vragen' => ['Nieuw in de stad? Begin hier', "Je staat met honderd dollar op straat. Dit doe je het best eerst:\n\n- Doe kleine misdaden tot je lef op is.\n- Train in de sportschool met al je energie.\n- Zoek een baan, dan krijg je elk uur loon.\n- Spaar voor een betere woning. Meer wil is beter trainen.\n\nMeer uitleg vind je bij [b]Hulp[/b] in het menu. Heb je dan nog een vraag, open hier een onderwerp."],
    ];
    foreach ($topics as $slug => [$title, $body]) {
        $topicId = Db::insert(
            'INSERT INTO forum_topics (board_id, author_name, title, is_pinned, created_at, last_post_at) VALUES (?, ?, ?, 1, NOW(), NOW())',
            [$ids[$slug], $crew, $title],
        );
        Db::run('INSERT INTO forum_posts (topic_id, author_name, body, created_at) VALUES (?, ?, ?, NOW())', [$topicId, $crew, $body]);
    }

    // [titel, tekst, foto], van oud naar nieuw
    $articles = [
        ['Waarom geld niet in je broekzak hoort', "Wie met een volle broekzak over straat loopt, loopt er vaak met een lege weer af. Een overvaller neemt mee wat hij vindt, en dat is bijna altijd contant geld.\n\nEen rekening bij de bank kost een keer wat, maar daarna blijft je geld van jou. En je krijgt er elke dag rente bij. De directeur van de bank lacht. Wij weten nog niet waarom.", ''],
        ['Politie heeft meer cellen dan agenten', "De gevangenis puilt uit. Elke nacht worden er nieuwe gezichten binnengebracht, meestal voor kleine diefstallen die fout liepen.\n\n\"We pakken alleen de domme,\" zegt een agent die zijn naam liever niet in de krant ziet. \"De slimme hebben een vriend met geld voor de borg.\"", 'cel'],
        ['Het syndicaat is terug', "Na jaren van stilte branden er weer lichten in de achterkamers van de stad. Getuigen zagen wagens zonder nummerplaat, mannen met dure schoenen en koffers die niemand open durfde te doen.\n\nDe burgemeester zegt dat er niets aan de hand is. Zijn chauffeur zegt niets, want die is sinds dinsdag spoorloos.\n\nEen ding is zeker: wie nu in de stad aankomt, kan nog kiezen aan welke kant hij staat. Over een maand kiest de stad voor hem.", 'stad'],
    ];
    foreach ($articles as $i => [$title, $body, $image]) {
        Db::run('INSERT INTO news_articles (title, body, image, created_at) VALUES (?, ?, ?, NOW() - INTERVAL ? HOUR)', [$title, $body, $image, (2 - $i) * 24]);
    }

    $pollId = Db::insert('INSERT INTO polls (question, created_at) VALUES (?, NOW())', ['Hoe verdien jij het liefst je geld?']);
    foreach (['Met misdaden', 'Met een eerlijke baan', 'Met mijn bende', 'In het casino', 'Uit de zakken van anderen'] as $i => $label) {
        Db::run('INSERT INTO poll_options (poll_id, label, sort_order) VALUES (?, ?, ?)', [$pollId, $label, $i]);
    }

    Db::run(
        'INSERT INTO announcements (title, body, created_at) VALUES (?, ?, NOW())',
        ['Welkom in de stad', "Fijn dat je er bent. Hier lees je alles wat de crew te vertellen heeft: nieuwe onderdelen, acties en onderhoud.\n\nEen bericht van ons herken je altijd: het staat op deze pagina. We vragen nooit om je wachtwoord."],
    );
};
