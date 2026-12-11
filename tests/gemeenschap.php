<?php

/**
 * Gemeenschap: forum, krant, polls, aankondigingen, stemmen, hulp, contact en meldpunt.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

require __DIR__ . '/lib.php';

use App\Core\Db;
use App\Game\{Announcement, Guide, Markup, Role};

/** Ruimt alles op wat deze test maakte. */
function sweep(): void
{
    Db::run("DELETE FROM forum_topics WHERE author_name LIKE 'Gemeen%'");
    Db::run("DELETE FROM forum_posts WHERE author_name LIKE 'Gemeen%'");
    Db::run("DELETE FROM news_articles WHERE title LIKE 'Gemeentest%'");
    Db::run("DELETE FROM polls WHERE question LIKE 'Gemeentest%'");
    Db::run("DELETE FROM announcements WHERE title LIKE 'Gemeentest%'");
    Db::run("DELETE FROM contact_messages WHERE email LIKE '%@gemeentest.example'");
    Db::run("DELETE FROM player_reports WHERE body LIKE 'Gemeentest%'");
    Db::run("DELETE FROM settings WHERE name = 'gemeenschap.vote_sites'");
}
sweep();
register_shutdown_function(sweep(...));

/** Doet alsof het laatste forumbericht van deze speler al even geleden is. */
function rewind_posts(Client $c): void
{
    Db::run('UPDATE forum_posts SET created_at = created_at - INTERVAL 5 MINUTE WHERE user_id = ?', [$c->id]);
}

function topic_of(Client $c): int
{
    return (int) Db::value('SELECT MAX(id) FROM forum_topics WHERE user_id = ?', [$c->id]);
}

function post_of(Client $c): int
{
    return (int) Db::value('SELECT MAX(id) FROM forum_posts WHERE user_id = ?', [$c->id]);
}

/* Opmaak */

/** Is dit veilige, netjes gesloten HTML met alleen toegelaten tags? */
function safe(string $text): bool
{
    $xml = simplexml_load_string('<r>' . str_replace('<br>', '<br/>', Markup::html($text)) . '</r>', options: LIBXML_NOERROR | LIBXML_NOWARNING);
    if ($xml === false) {
        return false;
    }
    foreach ($xml->xpath('//*') as $node) {
        if (!in_array($node->getName(), ['r', 'p', 'br', 'strong', 'em', 'a', 'ul', 'li', 'blockquote'], true)) {
            return false;
        }
        foreach ($node->attributes() as $name => $value) {
            $fine = match ($name) {
                'href' => preg_match('#^https?://#i', (string) $value) === 1,
                'class' => preg_match('/^[a-z0-9 :_-]+$/', (string) $value) === 1,
                'target', 'rel' => true,
                default => false,
            };
            if (!$fine) {
                return false;
            }
        }
    }

    return true;
}

foreach ([
    '<script>alert(1)</script>', '<img src=x onerror=alert(1)>', '[link=javascript:alert(1)]klik[/link]', '[url=JaVaScRiPt:alert(1)]x[/url]',
    '[link=data:text/html;base64,PHNjcmlwdD4=]x[/link]', '[link=https://a.be" onclick="alert(1)]x[/link]', "[link=https://a.be' onmouseover='alert(1)]x[/link]",
    'https://a.be/"><script>alert(1)</script>', '[link=https://a.be][link=https://b.be]x[/link][/link]', '[b][i]x[/b][/i]', '[citaat=<b>]x[/citaat]',
    '[citaat="onclick=alert(1)]x[/citaat]', '[link=https://a.be]<img src=x onerror=alert(1)>[/link]', str_repeat('[citaat]', 200) . 'x', str_repeat('[/citaat]', 200),
    "- [b]een\n- twee[/b]", "a\x00b[link=java\x00script:alert(1)]x[/link]", '[link=//evil.be]x[/link]', '[link=https://a.be]https://b.be[/link]',
    str_repeat('[b]', 500) . 'x' . str_repeat('[/i]', 500), '[link=https://&lt;script&gt;]x[/link]', "\xff\xfe<script>", '[link=vbscript:x]x[/link]',
] as $attack) {
    check('opmaak veilig: ' . substr($attack, 0, 40), safe(Markup::clean($attack, 5000)));
}
$bits = ['[b]', '[/b]', '[i]', '[/i]', '[citaat]', '[citaat=Vito]', '[/citaat]', '[link=https://a.be]', '[link=javascript:x]', '[/link]', 'https://b.be?a=1&b="2"', '<script>', '"', "'", '>', "\n", "\n\n", '- ', 'tekst ', '&lt;', '&', ']', '['];
mt_srand(7);
$bad = null;
for ($i = 0; $i < 3000 && $bad === null; $i++) {
    $text = implode('', array_map(static fn (): string => $bits[mt_rand(0, count($bits) - 1)], range(1, mt_rand(1, 25))));
    $bad = safe($text) ? null : $text;
}
check('opmaak blijft veilig bij 3000 willekeurige teksten', $bad === null, (string) $bad);
check('vet en cursief', Markup::html('[b]vet[/b] en [i]schuin[/i]') === '<p><strong>vet</strong> en <em>schuin</em></p>');
check('link met https werkt', str_contains(Markup::html('[link=https://steirk.be]site[/link]'), '<a href="https://steirk.be" target="_blank" rel="nofollow noopener ugc">site</a>'));
check('los adres wordt een link, zonder de punt', str_contains(Markup::html('Zie https://steirk.be.'), '>https://steirk.be</a>.'));
check('javascript wordt geen link', !str_contains(Markup::html('[link=javascript:alert(1)]x[/link]'), '<a'));
check('lijst', Markup::html("- een\n- twee") === '<ul class="list-disc space-y-1 pl-5"><li>een</li><li>twee</li></ul>');
check('citaat met naam', str_contains(Markup::html('[citaat=Don_Vito]hallo[/citaat]'), 'Don_Vito schreef:</p><p>hallo</p></blockquote>'));
check('platte tekst zonder opmaak', Markup::plain('[citaat=A]oud[/citaat] [b]nieuw[/b]') === 'nieuw');
check('citeren neemt geen citaat mee', Markup::quote('Vito', '[citaat=X]oud[/citaat] nieuw') === "[citaat=Vito]nieuw[/citaat]\n");
check('onzichtbare tekens weg', Markup::clean("a\u{202E}b\x07c", 100) === 'abc');

/* Pagina's */

$a = player('GemeenEen', ['cash' => 25000]);
$b = player('GemeenTwee');
$crew = player('GemeenCrew', [], Role::Secretary);
$guest = new Client();

foreach (['/forum', '/forum/bord/algemeen', '/forum/bord/algemeen/nieuw', '/krant', '/krant/adverteren', '/polls', '/polls/afgelopen', '/aankondigingen', '/stemmen', '/hulp', '/regels', '/verhaal', '/contact', '/meldpunt'] as $path) {
    check("{$path} laadt", $a->get($path)->status === 200 && $a->path === $path, "{$a->status} {$a->path}");
}
foreach (['/hulp', '/regels', '/verhaal', '/contact', '/hulp/misdaden'] as $path) {
    check("gast ziet {$path}", $guest->get($path)->status === 200 && $guest->path === $path);
}
foreach (['/forum', '/krant', '/polls', '/aankondigingen', '/stemmen', '/meldpunt'] as $path) {
    check("gast ziet {$path} niet", $guest->get($path)->path !== $path);
}
$a->set(['jail_until' => date('Y-m-d H:i:s', time() + 600), 'jail_reason' => 'Test']);
check('forum lezen kan in de cel', $a->get('/forum')->path === '/forum');
$a->set(['jail_until' => null]);

/* Forum */

check('speler ziet de achterkamer niet', !str_contains($a->get('/forum')->text(), 'Achterkamer'));
check('crew ziet de achterkamer', str_contains($crew->get('/forum')->text(), 'Achterkamer'));
check('speler komt niet in de achterkamer', $a->get('/forum/bord/crew')->path === '/forum');
check('onbekend bord', $a->get('/forum/bord/bestaat-niet')->path === '/forum' && $a->status === 200);
check('speler opent geen nieuws', str_contains($a->post('/forum/bord/nieuws', ['title' => 'Vals nieuws', 'body' => 'Hallo iedereen'])->flash(), 'Alleen de crew') && topic_of($a) === 0);

$a->post('/forum/bord/algemeen', ['title' => 'Gemeentest', 'body' => '']);
check('leeg bericht geweigerd', str_contains($a->flash(), 'Schrijf eerst') && topic_of($a) === 0);
check('titel blijft staan na een fout', str_contains($a->html, 'value="Gemeentest"'));
$a->post('/forum/bord/algemeen', ['title' => 'Gemeentest <b>x</b>', 'body' => 'Dag [b]allemaal[/b] <script>alert(1)</script>']);
$topic = topic_of($a);
check('onderwerp geopend', $topic > 0 && $a->path === "/forum/onderwerp/{$topic}#bericht-" . post_of($a), $a->path);
check('opmaak getoond, script niet', str_contains($a->html, '<strong>allemaal</strong>') && !str_contains($a->html, '<script>alert'));
check('titel is geëscapet', !str_contains($a->html, '<b>x</b>'));
$a->post('/forum/bord/algemeen', ['title' => 'Gemeentest dubbel', 'body' => 'Nog eens']);
check('twee keer vlak na elkaar geweigerd', str_contains($a->flash(), 'Rustig aan') && topic_of($a) === $topic);
check('zonder sleutel geweigerd', str_contains($b->post("/forum/onderwerp/{$topic}", ['body' => 'Hallo daar'], false)->flash(), 'verlopen'));

$b->post("/forum/onderwerp/{$topic}", ['body' => 'Dag [i]terug[/i]']);
$reply = post_of($b);
check('antwoord geplaatst', $reply > 0 && str_contains($b->html, '<em>terug</em>'), $b->flash());
check('starter krijgt een bericht', (int) Db::value("SELECT COUNT(*) FROM player_events WHERE user_id = ? AND message LIKE 'GemeenTwee antwoordde%'", [$a->id]) === 1);
$first = post_of($a);
check('citeren vult het veld', str_contains($b->get("/forum/onderwerp/{$topic}?citeer={$first}")->html, '[citaat=GemeenEen]Dag [b]allemaal[/b]'));
check('springen naar een bericht', str_contains($b->get("/forum/bericht/{$reply}")->path, "/forum/onderwerp/{$topic}"));

$b->post("/forum/bericht/{$first}/bewerken", ['title' => 'Gekaapt', 'body' => 'Gekaapt door mij']);
check('andermans bericht niet te bewerken', Db::value('SELECT title FROM forum_topics WHERE id = ?', [$topic]) !== 'Gekaapt' && !str_contains((string) Db::value('SELECT body FROM forum_posts WHERE id = ?', [$first]), 'Gekaapt'));
check('bewerkformulier van een ander dicht', !str_contains($b->get("/forum/bericht/{$first}/bewerken")->path, 'bewerken'));
$b->post("/forum/bericht/{$first}/wissen");
check('andermans bericht niet te wissen', Db::value('SELECT 1 FROM forum_posts WHERE id = ?', [$first]) !== null);
$a->post("/forum/bericht/{$first}/bewerken", ['title' => 'Gemeentest nieuw', 'body' => 'Aangepaste tekst']);
check('eigen bericht bewerken', Db::value('SELECT title FROM forum_topics WHERE id = ?', [$topic]) === 'Gemeentest nieuw' && str_contains($a->text(), 'aangepast door GemeenEen'));
$a->post("/forum/bericht/{$first}/wissen");
check('onderwerp met antwoorden blijft staan', str_contains($a->flash(), 'Vraag de crew') && topic_of($a) === $topic);

// Vastzetten, sluiten en verplaatsen is voor de crew.
check('speler mag niet modereren', $b->post("/forum/onderwerp/{$topic}/beheer", ['action' => 'delete'])->status === 404 && topic_of($a) === $topic);
$crew->post("/forum/onderwerp/{$topic}/beheer", ['action' => 'pin']);
check('crew zet vast', (int) Db::value('SELECT is_pinned FROM forum_topics WHERE id = ?', [$topic]) === 1);
$crew->post("/forum/onderwerp/{$topic}/beheer", ['action' => 'lock']);
rewind_posts($b);
check('gesloten onderwerp: geen antwoord', str_contains($b->post("/forum/onderwerp/{$topic}", ['body' => 'Nog een antwoord'])->flash(), 'gesloten') && post_of($b) === $reply);
check('gesloten onderwerp: niet bewerken', !str_contains($a->get("/forum/bericht/{$first}/bewerken")->path, 'bewerken'));
$crew->post("/forum/onderwerp/{$topic}/beheer", ['action' => 'lock']);
$crew->post("/forum/onderwerp/{$topic}/beheer", ['action' => 'move', 'board' => 'crew']);
check('crew verplaatst', str_contains($crew->flash(), 'Achterkamer'), $crew->flash());
check('speler leest niets uit de achterkamer', $a->get("/forum/onderwerp/{$topic}")->path === '/forum' && $a->get("/forum/bericht/{$first}")->path === '/forum');
check('speler schrijft niets in de achterkamer', $b->post("/forum/onderwerp/{$topic}", ['body' => 'Stiekem'])->path === '/forum' && post_of($b) === $reply);
$crew->post("/forum/onderwerp/{$topic}/beheer", ['action' => 'move', 'board' => 'algemeen']);

// Spreekverbod.
$b->set(['forum_ban_until' => date('Y-m-d H:i:s', time() + 86400)]);
check('met een verbod wel lezen', str_contains($b->get("/forum/onderwerp/{$topic}")->text(), 'Je mag niet schrijven op het forum tot'));
check('met een verbod niet antwoorden', str_contains($b->post("/forum/onderwerp/{$topic}", ['body' => 'Toch iets'])->flash(), 'niet schrijven') && post_of($b) === $reply);
check('met een verbod geen onderwerp', str_contains($b->post('/forum/bord/algemeen', ['title' => 'Toch iets', 'body' => 'Toch iets'])->flash(), 'niet schrijven') && topic_of($b) === 0);
$b->post("/forum/bericht/{$reply}/bewerken", ['body' => 'Verboden tekst']);
check('met een verbod niet bewerken', !str_contains((string) Db::value('SELECT body FROM forum_posts WHERE id = ?', [$reply]), 'Verboden'));
$b->set(['forum_ban_until' => date('Y-m-d H:i:s', time() - 60)]);
$b->post("/forum/bericht/{$reply}/wissen");
check('eigen antwoord wissen', Db::value('SELECT 1 FROM forum_posts WHERE id = ?', [$reply]) === null, $b->flash());
for ($i = 0; $i < 16; $i++) {
    Db::run('INSERT INTO forum_posts (topic_id, user_id, author_name, body, created_at) VALUES (?, ?, ?, ?, NOW() - INTERVAL 1 HOUR)', [$topic, $b->id, $b->name, "Bericht {$i}"]);
}
check('bericht op de tweede pagina', str_contains($a->get('/forum/bericht/' . post_of($b))->path, '?p=2'), $a->path);
$crew->post("/forum/onderwerp/{$topic}/beheer", ['action' => 'delete']);
check('crew wist het onderwerp', topic_of($a) === 0 && post_of($b) === 0);

/* Krant */

$b->set(['cash' => 9999]);
check('te weinig geld voor een advertentie', str_contains($b->get('/krant/adverteren')->text(), 'Nog $1 nodig'));
$b->post('/krant/adverteren', ['title' => 'Te koop', 'body' => 'Mijn eer, licht gebruikt']);
check('advertentie zonder geld geweigerd', (int) $b->stat('cash') === 9999 && str_contains($b->flash(), 'niet geplaatst'));
$a->set(['cash' => 35000]);
$a->post('/krant/adverteren', ['title' => 'Te koop <i>', 'body' => 'Een <script>alert(1)</script> wagen']);
check('advertentie kost geld', (int) $a->stat('cash') === 25000, $a->flash());
check('advertentie staat in de krant', str_contains($b->get('/krant')->text(), 'Te koop <i>') && !str_contains($b->html, '<script>alert'));
$ad = (int) Db::value('SELECT MAX(id) FROM newspaper_ads WHERE user_id = ?', [$a->id]);
$b->post("/krant/advertentie/{$ad}/wissen");
check('andermans advertentie blijft staan', Db::value('SELECT 1 FROM newspaper_ads WHERE id = ?', [$ad]) !== null);
$a->post('/krant/adverteren', ['title' => 'Tweede', 'body' => 'Nog een advertentie']);
$a->post('/krant/adverteren', ['title' => 'Derde', 'body' => 'Nog een advertentie']);
check('hoogstens twee advertenties', (int) $a->stat('cash') === 15000 && (int) Db::value('SELECT COUNT(*) FROM newspaper_ads WHERE user_id = ?', [$a->id]) === 2);
$a->post("/krant/advertentie/{$ad}/wissen");
check('eigen advertentie weghalen', Db::value('SELECT 1 FROM newspaper_ads WHERE id = ?', [$ad]) === null && (int) $a->stat('cash') === 15000);
Db::run('UPDATE newspaper_ads SET expires_at = NOW() - INTERVAL 1 MINUTE WHERE user_id = ?', [$a->id]);
check('oude advertentie verdwijnt', !str_contains($a->get('/krant')->text(), 'Tweede'));
check('speler schrijft geen artikel', $a->post('/krant/artikel', ['title' => 'Gemeentest vals', 'body' => 'Dit mag niet lukken'])->status === 404);
$crew->post('/krant/artikel', ['title' => 'Gemeentest artikel', 'body' => "Groot nieuws\n\nEcht waar", 'image' => '../../geheim']);
$article = (int) Db::value("SELECT MAX(id) FROM news_articles WHERE title LIKE 'Gemeentest%'");
check('crew schrijft een artikel', $article > 0 && Db::value('SELECT image FROM news_articles WHERE id = ?', [$article]) === '');
check('artikel is te lezen', str_contains($a->get("/krant/artikel/{$article}")->text(), 'Groot nieuws'));
check('onbekend artikel', $a->get('/krant/artikel/99999999')->path === '/krant');
$crew->post("/krant/artikel/{$article}/wissen");
check('crew wist een artikel', Db::value('SELECT 1 FROM news_articles WHERE id = ?', [$article]) === null);

/* Polls */

check('speler maakt geen poll', $a->post('/polls', ['question' => 'Gemeentest vals?', 'options' => "a\nb"])->status === 404);
check('poll met een antwoord geweigerd', str_contains($crew->post('/polls', ['question' => 'Gemeentest een?', 'options' => "a\na\n"])->flash(), 'twee antwoorden'));
$crew->post('/polls', ['question' => 'Gemeentest kleur?', 'options' => "Rood\nZwart\n\nWit", 'hidden' => '1']);
$poll = (int) Db::value("SELECT MAX(id) FROM polls WHERE question = 'Gemeentest kleur?'");
$options = array_column(Db::all('SELECT id FROM poll_options WHERE poll_id = ? ORDER BY sort_order', [$poll]), 'id');
$other = (int) Db::value('SELECT MIN(id) FROM poll_options WHERE poll_id <> ?', [$poll]);
check('poll met drie antwoorden', count($options) === 3);
check('antwoord uit een andere poll geweigerd', str_contains($a->post("/polls/{$poll}", ['option' => $other])->flash(), 'Kies eerst'));
$a->post("/polls/{$poll}", ['option' => $options[0]]);
check('stem geteld', str_contains($a->flash(), 'geteld') && (int) Db::value('SELECT COUNT(*) FROM poll_votes WHERE poll_id = ?', [$poll]) === 1);
check('geheime uitslag blijft geheim', str_contains($a->text(), 'De uitslag zie je als de poll sluit'));
$a->post("/polls/{$poll}", ['option' => $options[1]]);
check('maar een stem per speler', str_contains($a->flash(), 'al gestemd') && (int) Db::value('SELECT COUNT(*) FROM poll_votes WHERE poll_id = ?', [$poll]) === 1);
check('speler sluit geen poll', $a->post("/polls/{$poll}/sluiten")->status === 404);
$crew->post("/polls/{$poll}/sluiten");
check('gesloten poll: niet meer stemmen', str_contains($b->post("/polls/{$poll}", ['option' => $options[0]])->flash(), 'afgelopen'));
check('uitslag bij de afgelopen polls', str_contains($b->get('/polls/afgelopen')->text(), 'Gemeentest kleur? Rood') && str_contains($b->text(), '100%'));

/* Aankondigingen */

check('nieuwe speler heeft niets ongelezen', Announcement::unread($b->id) === 0);
check('speler kondigt niets aan', $a->post('/aankondigingen', ['title' => 'Gemeentest', 'body' => 'Dit mag niet'])->status === 404);
$crew->post('/aankondigingen', ['title' => 'Gemeentest feest', 'body' => 'Vanavond [b]dubbel[/b] loon']);
check('ongelezen teller gaat omhoog', Announcement::unread($b->id) === 1);
check('nieuw bericht is aangeduid', str_contains($b->get('/aankondigingen')->text(), 'Gemeentest feest Nieuw') && str_contains($b->html, '<strong>dubbel</strong>'));
check('na het lezen staat de teller op nul', Announcement::unread($b->id) === 0);
check('tweede keer niet meer nieuw', !str_contains($b->get('/aankondigingen')->text(), 'Gemeentest feest Nieuw'));
$crew->post('/aankondigingen/' . (int) Db::value("SELECT MAX(id) FROM announcements WHERE title LIKE 'Gemeentest%'") . '/wissen');
check('crew wist een aankondiging', Db::value("SELECT 1 FROM announcements WHERE title LIKE 'Gemeentest%'") === null);

/* Stemmen */

check('lege lijst', str_contains($a->get('/stemmen')->text(), 'geen stemsites'));
check('onbekende site', str_contains($a->post('/stemmen/bestaat-niet')->flash(), 'bestaat niet'));
Db::run('INSERT INTO settings (name, value, updated_at) VALUES (?, ?, NOW())', ['gemeenschap.vote_sites', json_encode([
    'top' => ['name' => 'Toplijst', 'url' => BASE . '/stemmen', 'reward' => ['cash' => 300, 'energy' => 20, 'crystals' => 1]],
    'fout' => ['name' => 'Fout', 'url' => 'javascript:alert(1)', 'reward' => ['cash' => 1]],
])]);
check('site met beloning', str_contains($a->get('/stemmen')->text(), '$300 en 20% energie en 1 kristal') && !str_contains($a->html, 'javascript:'));
$a->set(['cash' => 0, 'energy' => 5, 'energy_max' => 20, 'crystals' => 0, 'regen_at' => date('Y-m-d H:i:s')]);
$a->post('/stemmen/top');
check('beloning gekregen', (int) $a->stat('cash') === 300 && (int) $a->stat('energy') === 9 && (int) $a->stat('crystals') === 1, $a->flash());
$a->post('/stemmen/top');
check('een keer per dag', (int) $a->stat('cash') === 300 && str_contains($a->flash(), 'Morgen'));
Db::run("DELETE FROM settings WHERE name = 'gemeenschap.vote_sites'");

/* Hulp */

foreach (Guide::groups() as $topics) {
    foreach ($topics as $t) {
        check("hulp over {$t['slug']}", $guest->get("/hulp/{$t['slug']}")->status === 200 && str_contains($guest->html, e($t['title'])) && !preg_match('/\[\/?b\]|\{\$/', $guest->html));
    }
}
check('onbekend onderwerp', $guest->get('/hulp/bestaat-niet')->path === '/hulp');
check('zoeken vindt de bank', str_contains($guest->get('/hulp?zoek=rente')->text(), 'Bank en cyberbank'));
check('zoeken zonder resultaat', str_contains($guest->get('/hulp?zoek=xyzxyz')->text(), 'Niets gevonden'));
check('zoekwoord is geëscapet', !str_contains($guest->get('/hulp?zoek=' . rawurlencode('"><script>alert(1)</script>'))->html, '<script>alert'));
check('zoeken met rare tekens', $guest->get('/hulp?zoek=%FF%FE')->status === 200 && $guest->get('/hulp?zoek[]=a')->status === 200);

/* Contact */

$form = ['name' => 'Jan', 'email' => 'jan@gemeentest.example', 'subject' => 'Een vraag', 'body' => 'Hoe werkt dit spel eigenlijk?'];
$count = static fn (): int => (int) Db::value("SELECT COUNT(*) FROM contact_messages WHERE email LIKE '%@gemeentest.example'");
$guest->post('/contact', ['website' => 'https://spam.example'] + $form);
check('robot krijgt een bedankje maar niets bewaard', str_contains($guest->flash(), 'verstuurd') && $count() === 0);
check('fout e-mailadres', str_contains($guest->post('/contact', ['email' => 'geen-adres'] + $form)->flash(), 'klopt niet') && str_contains($guest->html, 'Hoe werkt dit spel eigenlijk?'));
check('te kort bericht', str_contains($guest->post('/contact', ['body' => 'kort'] + $form)->flash(), 'minstens 10'));
$before = (int) Db::value("SELECT COUNT(*) FROM contact_messages WHERE ip = '127.0.0.1' AND created_at > NOW() - INTERVAL 1 HOUR");
$guest->post('/contact', $form);
check('bericht bewaard', $count() === 1, $guest->flash());
check('speler krijgt zijn adres ingevuld', str_contains($a->get('/contact')->html, 'value="gemeeneen@example.test"'));
$a->post('/contact', $form);
check('bericht van een speler bewaart wie het is', (int) Db::value("SELECT COUNT(*) FROM contact_messages WHERE user_id = ? AND email LIKE '%@gemeentest.example'", [$a->id]) === 1 || $before > 1);
for ($i = 0; $i < 3; $i++) {
    $guest->post('/contact', $form);
}
check('limiet per uur', str_contains($guest->flash(), 'over een uur') && $count() <= 3);

/* Meldpunt */

check('naam is ingevuld', str_contains($a->get('/meldpunt?naam=GemeenTwee')->html, 'value="GemeenTwee"'));
check('rare naam breekt niets', $a->get('/meldpunt?naam=%FF%22%3E%3Cscript%3E')->status === 200 && !str_contains($a->html, '"><script>'));
check('onbekende speler', str_contains($a->post('/meldpunt', ['name' => 'BestaatNiet99', 'body' => 'Gemeentest hij deed iets'])->flash(), 'bestaat niet'));
check('jezelf melden kan niet', str_contains($a->post('/meldpunt', ['name' => 'GemeenEen', 'body' => 'Gemeentest ik deed iets'])->flash(), 'Jezelf'));
rewind_posts($b);
$b->post('/forum/bord/algemeen', ['title' => 'Gemeentest scheld', 'body' => 'Iets lelijks']);
$ugly = post_of($b);
check('gemeld bericht getoond', str_contains($a->get("/meldpunt?naam=GemeenTwee&bericht={$ugly}")->text(), 'Iets lelijks'));
$a->post('/meldpunt', ['name' => 'GemeenTwee', 'body' => 'Gemeentest hij scheldt mij uit', 'post' => $ugly]);
$report = Db::row('SELECT * FROM player_reports WHERE reporter_id = ?', [$a->id]);
check('melding bewaard', $report !== null && (int) $report['reported_id'] === $b->id && (int) $report['post_id'] === $ugly && $report['status'] === 'open');
check('melding staat in je lijst', str_contains($a->get('/meldpunt')->text(), 'In behandeling'));
$a->post('/meldpunt', ['name' => 'GemeenTwee', 'body' => 'Gemeentest nog eens hetzelfde', 'post' => post_of($a)]);
check('bericht van een ander telt niet als bewijs', Db::value('SELECT post_id FROM player_reports WHERE reporter_id = ? ORDER BY id DESC LIMIT 1', [$a->id]) === null);
for ($i = 0; $i < 5; $i++) {
    $a->post('/meldpunt', ['name' => 'GemeenTwee', 'body' => "Gemeentest nummer {$i} van de reeks"]);
}
check('limiet op meldingen', (int) Db::value('SELECT COUNT(*) FROM player_reports WHERE reporter_id = ?', [$a->id]) === 5);
