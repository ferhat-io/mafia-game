<?php

/**
 * Beheer: rechten, spelers, straffen, spelinhoud, instellingen en logboek.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

use App\Core\{Config, Db};
use App\Game\Admin\{Catalog, Credit, Field, GameSettings, LogBook, PlayerEdit, Refusal, Rights};
use App\Game\{Company, Gang, GangMembers, Inventory, Item, Player, Role};

// Voor de testhulp, want die stopt het script bij fouten.
register_shutdown_function(static function (): void {
    Db::run("DELETE FROM gangs WHERE name LIKE 'Beheerproef%'");
    Db::run("DELETE FROM users WHERE username LIKE 'BeheerT%'");
    Db::run("DELETE FROM staff_logs WHERE staff_name LIKE 'BeheerT%'");
    Db::run("DELETE FROM staff_notes WHERE author_name LIKE 'BeheerT%'");
    foreach (['items', 'crimes', 'crime_groups', 'item_types', 'shops', 'cities', 'houses', 'courses', 'jobs', 'company_types', 'tent_fighters', 'ladders', 'forum_boards', 'gang_crimes'] as $table) {
        Db::run("DELETE FROM {$table} WHERE name LIKE 'Beheerproef%'");
    }
    Db::run("DELETE FROM announcements WHERE title LIKE 'Beheerproef%'");
    Db::run("DELETE FROM polls WHERE question LIKE 'Beheerproef%'");
    Db::run("DELETE FROM player_reports WHERE body LIKE 'Beheerproef%'");
    Db::run("DELETE FROM contact_messages WHERE subject LIKE 'Beheerproef%'");
    Db::run("DELETE FROM settings WHERE name = 'gemeenschap.contact_per_hour'");
});

require __DIR__ . '/lib.php';

/** Verstuurt een formulier van een pagina, met het kaartje dat maar een keer geldt. */
function send(Client $client, string $page, string $path, array $data): Client
{
    preg_match('/name="once" value="([^"]+)"/', $client->get($page)->html, $m);

    return $client->post($path, $data + ['once' => $m[1] ?? '']);
}

/** Aantal acties van de crew in het logboek. */
function logged(string $like = '%'): int
{
    return (int) Db::value("SELECT COUNT(*) FROM staff_logs WHERE staff_name LIKE 'BeheerT%' AND message LIKE ?", [$like]);
}

function says(Client $client, string $text, string $label): void
{
    check($label, str_contains($client->flash(), $text), $client->flash());
}

$admin = player('BeheerTBaas', [], Role::Admin);
$chef = player('BeheerTChef', [], Role::Admin);
$secretary = player('BeheerTSecr', ['cash' => 1000], Role::Secretary);
$helper = player('BeheerTHulp', [], Role::Assistant);
$member = player('BeheerTLid', ['cash' => 1000]);
$target = player('BeheerTDoel', ['cash' => 1000, 'crystals' => 10]);
$dossier = "/beheer/speler/{$target->id}";

// Elk pad van het beheer, uit het routebestand.
preg_match_all("/router->(get|post)\('(\/beheer[^']*)'/", (string) file_get_contents(ROOT . '/app/routes/beheer.php'), $routes, PREG_SET_ORDER);
$paths = ['get' => [], 'post' => []];
foreach ($routes as [, $method, $path]) {
    $paths[$method][] = strtr($path, [
        '/inhoud/{soort}/{id}' => '/inhoud/voorwerpen/1', '/inhoud/{soort}' => '/inhoud/voorwerpen', '/logboek/{soort}' => '/logboek/gevechten',
        '{deel}' => 'straat', '{id}' => (string) $target->id,
    ]);
}
check('alle paden gevonden', count($paths['get']) > 20 && count($paths['post']) > 25);

// Een gewone speler en een gast raken nergens binnen.
$guest = new Client();
foreach ($paths['get'] as $path) {
    check("lid krijgt 404 op {$path}", $member->get($path)->status === 404, (string) $member->status);
}
foreach ($paths['post'] as $path) {
    $member->post($path, ['cash' => '500', 'reason' => 'zomaar', 'role' => 'admin', 'kind' => 'federaal', 'hours' => '24', 'typed' => 'BeheerTDoel']);
    check("lid krijgt 404 bij POST {$path}", $member->status === 404, (string) $member->status);
}
check('gast moet inloggen', !str_contains($guest->get('/beheer')->html, 'Nog te'));
check('zonder sleutel geweigerd', str_contains($admin->post("{$dossier}/rol", ['role' => 'assistant'], false)->flash(), 'verlopen'));
check('lid ziet geen beheer in het menu', !str_contains($member->get('/')->html, 'href="/beheer"'));

// Wat een assistent en een secretaris niet mogen, ook niet met een zelfgemaakt formulier.
$closed = [
    'assistent' => [$helper, [
        "{$dossier}/geld", "{$dossier}/voorwerp", "{$dossier}/stand", "{$dossier}/rol", "{$dossier}/vip", "{$dossier}/naam", "{$dossier}/naam/vrijgeven", "{$dossier}/email", "{$dossier}/verwijderen", "{$dossier}/uitloggen",
        '/beheer/spelers/nieuw', '/beheer/iedereen/crediteren', '/beheer/iedereen/bericht', '/beheer/inhoud/voorwerpen/nieuw', '/beheer/inhoud/misdaden/1', '/beheer/inhoud/misdaden/1/verwijderen',
        '/beheer/bende/1/kas', '/beheer/bende/1/gegevens', '/beheer/bende/1/opheffen', '/beheer/oorlog/1/stoppen', '/beheer/bedrijf/1/kas', '/beheer/bedrijf/1/gegevens', '/beheer/bedrijf/1/sluiten',
        '/beheer/instellingen/straat', '/beheer/taken', '/aankondigingen', '/krant/artikel', '/polls',
    ], ['/beheer/iedereen', '/beheer/nieuws', '/beheer/inhoud', '/beheer/inhoud/voorwerpen/1', '/beheer/bendes', '/beheer/bedrijven', '/beheer/instellingen', '/beheer/instellingen/straat', '/beheer/taken', '/beheer/logboek/post', '/beheer/logboek/crew', "{$dossier}/crediteren", "{$dossier}/aanpassen", '/beheer/spelers/nieuw']],
    'secretaris' => [$secretary, [
        "{$dossier}/stand", "{$dossier}/rol", "{$dossier}/vip", "{$dossier}/naam", "{$dossier}/email", "{$dossier}/verwijderen", "{$dossier}/uitloggen", '/beheer/spelers/nieuw', '/beheer/iedereen/crediteren', '/beheer/iedereen/bericht',
        '/beheer/inhoud/voorwerpen/nieuw', '/beheer/inhoud/misdaden/1', '/beheer/inhoud/misdaden/1/verwijderen', '/beheer/bende/1/opheffen', '/beheer/bedrijf/1/sluiten', '/beheer/instellingen/straat', '/beheer/taken',
    ], ['/beheer/iedereen', '/beheer/inhoud', '/beheer/instellingen', '/beheer/taken', '/beheer/logboek/post', '/beheer/logboek/crew', "{$dossier}/aanpassen"]],
];
$before = Db::row('SELECT (SELECT COUNT(*) FROM items) AS items, (SELECT COUNT(*) FROM crimes) AS crimes, (SELECT COUNT(*) FROM users) AS users, (SELECT COUNT(*) FROM settings) AS settings, (SELECT COUNT(*) FROM announcements) AS news, (SELECT COUNT(*) FROM polls) AS polls');
foreach ($closed as $role => [$client, $posts, $gets]) {
    foreach ($posts as $path) {
        $client->post($path, ['cash' => '500', 'crystals' => '5', 'reason' => 'zelfgemaakt', 'role' => 'admin', 'days' => '30', 'name' => 'Beheerproef x', 'title' => 'Beheerproef', 'body' => 'Beheerproef tekst', 'question' => 'Beheerproef?', 'options' => "a\nb", 'email' => 'x@example.test', 'typed' => 'BeheerTDoel', 'item' => '1', 'quantity' => '1', 'group' => 'alle', 'accept' => '1']);
        says($client, 'Dat mag alleen', "{$role} geweigerd bij {$path}");
    }
    foreach ($gets as $path) {
        says($client->get($path), 'Dat mag alleen', "{$role} kan {$path} niet openen");
    }
}
check('niets veranderd door de weigeringen', $before === Db::row('SELECT (SELECT COUNT(*) FROM items) AS items, (SELECT COUNT(*) FROM crimes) AS crimes, (SELECT COUNT(*) FROM users) AS users, (SELECT COUNT(*) FROM settings) AS settings, (SELECT COUNT(*) FROM announcements) AS news, (SELECT COUNT(*) FROM polls) AS polls'));
check('doelwit onveranderd', (int) $target->stat('cash') === 1000 && Db::value('SELECT role FROM users WHERE id = ?', [$target->id]) === 'member');
check('weigering laat geen spoor', logged() === 0, (string) logged());

// Wat ze wel mogen.
foreach (['/beheer', '/beheer/meldingen', '/beheer/contact', '/beheer/spelers', $dossier, "{$dossier}/straffen", "{$dossier}/geschiedenis", '/beheer/ip?ip=127.0.0.1', '/beheer/logboek/overdrachten', '/beheer/logboek/aanmeldingen'] as $path) {
    check("assistent opent {$path}", $helper->get($path)->status === 200 && $helper->flash() === '', $helper->flash());
}
foreach (['/beheer/nieuws', '/beheer/bendes', '/beheer/bedrijven', "{$dossier}/crediteren"] as $path) {
    check("secretaris opent {$path}", $secretary->get($path)->status === 200 && $secretary->flash() === '', $secretary->flash());
}
foreach (['/beheer/taken', '/beheer/spelers?naam=BeheerT&toon=crew', '/beheer/spelers/nieuw', "{$dossier}/aanpassen", '/beheer/iedereen', '/beheer/instellingen', '/beheer/inhoud'] as $path) {
    check("beheerder opent {$path}", $admin->get($path)->status === 200 && $admin->flash() === '', $admin->flash());
}
foreach (array_keys(config('beheer.settings')) as $part) {
    check("instellingen {$part}", $admin->get("/beheer/instellingen/{$part}")->status === 200);
}
foreach (array_keys(LogBook::all()) as $key) {
    check("logboek {$key}", $admin->get("/beheer/logboek/{$key}?dagen=0&naam=Beheer")->status === 200);
}
foreach (array_merge(...array_values(Catalog::groups())) as $sheet) {
    $row = array_first(array_first($sheet->groups()));
    foreach (["/beheer/inhoud/{$sheet->key}", "/beheer/inhoud/{$sheet->key}/nieuw", "/beheer/inhoud/{$sheet->key}/{$row['id']}"] as $path) {
        check("inhoud {$path}", $admin->get($path)->status === 200 && $admin->flash() === '', $admin->flash());
    }
}
check('geheimen staan nergens', !str_contains($admin->get('/beheer/instellingen/spel')->html, 'mafia_game_php'));

// Gelijke of hogere rol.
$baas = "/beheer/speler/{$admin->id}";
says(send($secretary, "{$dossier}/crediteren", "/beheer/speler/{$secretary->id}/geld", ['cash' => '500', 'reason' => 'voor mezelf']), 'Bij jezelf', 'secretaris geeft zichzelf niets');
says(send($secretary, "{$dossier}/crediteren", "{$baas}/geld", ['cash' => '500', 'reason' => 'voor de baas', 'way' => 'take']), 'hogere rol', 'secretaris neemt niets af van een beheerder');
says($helper->post("/beheer/speler/{$secretary->id}/straffen", ['kind' => 'federaal', 'hours' => '24', 'reason' => 'ruzie']), 'hogere rol', 'assistent straft geen secretaris');
says($helper->post("/beheer/speler/{$helper->id}/straffen", ['kind' => 'cel', 'hours' => '1', 'reason' => 'test']), 'Jezelf straffen', 'jezelf straffen kan niet');
says($admin->post("/beheer/speler/{$chef->id}/rol", ['role' => 'member']), 'hogere rol', 'beheerder degradeert geen andere beheerder');
says($admin->post("/beheer/speler/{$chef->id}/verwijderen", ['typed' => 'BeheerTChef']), 'hogere rol', 'beheerder verwijdert geen andere beheerder');
check('gelijke rollen bleven staan', Db::value("SELECT COUNT(*) FROM users WHERE username IN ('BeheerTBaas', 'BeheerTChef') AND role = 'admin'") == 2 && $secretary->stat('fed_jail_until') === null);

// De laatste beheerder: in een transactie die teruggedraaid wordt.
foreach (['degraderen' => static fn (Player $p) => PlayerEdit::role($p, $p->id, 'member'), 'verwijderen' => static fn (Player $p) => PlayerEdit::remove($p, $p->id, $p->name)] as $label => $fn) {
    $message = '';
    try {
        Db::transaction(static function () use ($admin, $fn): void {
            Db::run("UPDATE users SET role = 'member' WHERE role = 'admin' AND id <> ?", [$admin->id]);
            $fn(Player::load($admin->id));
            throw new RuntimeException('niet geweigerd');
        });
    } catch (RuntimeException $e) {
        $message = $e->getMessage();
    }
    check("laatste beheerder kan zich niet {$label}", str_contains($message, 'laatste beheerder'), $message);
}

// Geven en afnemen.
$count = logged();
$give = "{$dossier}/crediteren";
says(send($secretary, $give, "{$dossier}/geld", ['way' => 'give', 'cash' => '5.000', 'crystals' => '3', 'reason' => 'gewonnen wedstrijd']), 'kreeg $5.000 en 3 kristallen', 'geld geven');
check('geld en kristallen erbij', (int) $target->stat('cash') === 6000 && (int) $target->stat('crystals') === 13);
check('speler kreeg een melding met de reden', Db::value('SELECT COUNT(*) FROM player_events WHERE user_id = ? AND message LIKE ?', [$target->id, '%gewonnen wedstrijd%']) == 1);
says($secretary->post("{$dossier}/geld", ['way' => 'give', 'cash' => '5000', 'reason' => 'dubbel geklikt', 'once' => 'oud']), 'al verstuurd', 'dubbel versturen geweigerd');
says(send($secretary, $give, "{$dossier}/geld", ['way' => 'take', 'cash' => '1000', 'reason' => 'te veel gekregen']), 'Je nam $1.000 af', 'geld afnemen');
says(send($secretary, $give, "{$dossier}/geld", ['way' => 'take', 'cash' => '999999', 'reason' => 'te veel']), 'heeft maar', 'meer afnemen dan er is');
says(send($secretary, $give, "{$dossier}/geld", ['way' => 'give', 'cash' => '-500', 'reason' => 'negatief']), 'Vul een bedrag', 'negatief bedrag geweigerd');
says(send($secretary, $give, "{$dossier}/geld", ['way' => 'give', 'cash' => '500', 'reason' => '']), 'reden', 'zonder reden geweigerd');
says(send($secretary, $give, "{$dossier}/geld", ['way' => 'give', 'cash' => '9000000000000', 'reason' => 'heel veel']), 'te veel', 'te groot bedrag geweigerd');
check('eindstand klopt', (int) $target->stat('cash') === 5000);
$food = array_find(Item::all(), static fn (Item $i): bool => $i->name === 'Hamburger');
says(send($secretary, $give, "{$dossier}/voorwerp", ['way' => 'give', 'item' => (string) $food->id, 'quantity' => '4', 'reason' => 'honger']), '4 x Hamburger', 'voorwerp geven');
says(send($secretary, $give, "{$dossier}/voorwerp", ['way' => 'take', 'item' => (string) $food->id, 'quantity' => '9', 'reason' => 'te veel']), 'zoveel Hamburger niet', 'meer voorwerpen afnemen dan er zijn');
says(send($secretary, $give, "{$dossier}/voorwerp", ['way' => 'take', 'item' => (string) $food->id, 'quantity' => '1', 'reason' => 'terug']), 'Je nam Hamburger af', 'voorwerp afnemen');
check('voorwerpen kloppen', Inventory::quantity($target->id, $food->id) === 3);
check('elke gift staat in het logboek', logged() === $count + 4, (string) (logged() - $count));

// Aan iedereen geven, zonder het echt te bewaren.
$boss = Player::load($admin->id);
try {
    Db::transaction(static function () use ($boss, $target): void {
        $cash = (int) $target->stat('cash');
        check('iedereen kreeg het', str_contains(Credit::everyone($boss, 'alle', 250, 2, 'feestdag'), 'spelers kregen'));
        check('ook het doelwit', (int) $target->stat('cash') === $cash + 250 && (int) $target->stat('crystals') === 15);
        check('bericht aan iedereen', str_contains(Credit::message($boss, 'alle', true, 'Onderhoud', 'Vannacht ligt het spel even stil.'), 'Verstuurd naar'));
        check('in het postvak', Db::value('SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND subject = ?', [$target->id, 'Onderhoud']) == 1);
        check('in het logboek', logged('%Vannacht%') === 1 && logged('%alle spelers%') === 2);
        throw new RuntimeException('terugdraaien');
    });
} catch (RuntimeException) {
}
says(send($admin, '/beheer/iedereen', '/beheer/iedereen/crediteren', ['group' => 'niemand', 'cash' => '5', 'reason' => 'fout']), 'voor wie', 'onbekende groep geweigerd');
says(send($admin, '/beheer/iedereen', '/beheer/iedereen/bericht', ['to' => 'alle', 'way' => 'event', 'body' => '']), '3 tot 240', 'leeg bericht geweigerd');

// Straffen.
$punish = static fn (Client $c, string $kind, string $hours, string $reason = 'spam op het forum'): Client => $c->post("{$dossier}/straffen", ['kind' => $kind, 'hours' => $hours, 'reason' => $reason]);
says($punish($helper, 'post', '24'), 'postverbod, 1 dag', 'assistent geeft postverbod');
says($punish($helper, 'forum', '72'), 'forumverbod, 3 dagen', 'assistent geeft forumverbod');
says($punish($helper, 'cel', '1'), 'celstraf', 'assistent geeft celstraf');
says($punish($helper, 'blokkade', '24'), 'alleen een beheerder', 'assistent blokkeert niet');
says($punish($helper, 'post', '5'), 'hoe lang', 'onbekende duur geweigerd');
says($punish($helper, 'post', '0'), 'alleen bij een spelverbod', 'voor altijd alleen bij spelverbod');
says($punish($helper, 'post', '24', ''), 'Schrijf waarom', 'straf zonder reden geweigerd');
says($punish($helper, 'zweep', '24'), 'Kies een straf', 'onbekende straf geweigerd');
$post = $target->post('/postvak/nieuw', ['to' => 'BeheerTLid', 'aan' => 'BeheerTLid', 'subject' => 'dag', 'body' => 'hallo daar']);
check('postverbod werkt', Db::value('SELECT COUNT(*) FROM messages WHERE sender_id = ?', [$target->id]) == 0, $post->flash());
check('straf staat in het dossier', str_contains($helper->get("{$dossier}/straffen")->text(), 'Postverbod') && str_contains($helper->get($dossier)->text(), 'Postverbod, forumverbod'));
says($helper->post("{$dossier}/opheffen", ['kind' => 'post']), 'opgeheven', 'assistent heft postverbod op');
says($helper->post("{$dossier}/opheffen", ['kind' => 'post']), 'heeft die straf niet', 'twee keer opheffen kan niet');
$helper->post("{$dossier}/opheffen", ['kind' => 'forum']);
$helper->post("{$dossier}/opheffen", ['kind' => 'cel']);
check('alles opgeheven', $target->stat('mail_ban_until') === null && $target->stat('forum_ban_until') === null && $target->stat('jail_until') === null);
says($punish($helper, 'federaal', '168'), 'federale gevangenis, 7 dagen', 'assistent geeft federale gevangenis');
check('speler zit vast', str_contains($target->get('/stad')->text(), 'federale gevangenis'));
$helper->post("{$dossier}/opheffen", ['kind' => 'federaal']);
check('speler is vrij', str_contains($target->get('/stad')->html, 'Uitloggen') && !str_contains($target->text(), 'Je zit in de federale'));
$banned = player('BeheerTBan');
says($admin->post("/beheer/speler/{$banned->id}/straffen", ['kind' => 'blokkade', 'hours' => '0', 'reason' => 'valsspelen']), 'spelverbod, voor altijd', 'beheerder blokkeert');
check('geblokkeerde speler ligt eruit', !str_contains($banned->get('/stad')->html, 'action="/uitloggen"') && str_contains($banned->flash(), 'geblokkeerd'), $banned->flash());
$admin->post("/beheer/speler/{$banned->id}/opheffen", ['kind' => 'blokkade']);
check('blokkering opgeheven', Db::value('SELECT banned_until FROM users WHERE id = ?', [$banned->id]) === null);
sleep(1);
says($admin->post("{$dossier}/uitloggen"), 'overal uitgelogd', 'beheerder logt uit');
check('speler is uitgelogd', !str_contains($target->get('/stad')->html, 'action="/uitloggen"'), $target->flash());
check('aanmelding bewaard', Db::value('SELECT COUNT(*) FROM logins WHERE user_id = ?', [$target->id]) >= 1);

// Zelfde IP-adres; het verzonnen adres raakt niemand anders.
Db::run("UPDATE users SET register_ip = '203.0.113.9' WHERE id IN (?, ?, ?)", [$target->id, $member->id, $chef->id]);
check('zelfde adres in het dossier', str_contains($helper->get($dossier)->text(), 'Ook gebruikt door'));
$helper->post('/beheer/ip', ['ip' => '203.0.113.9', 'hours' => '24', 'reason' => 'dubbele accounts']);
check('iedereen van het adres gestraft, behalve wie hoger staat', $target->stat('fed_jail_until') !== null && $member->stat('fed_jail_until') !== null && $chef->stat('fed_jail_until') === null, $helper->flash());
Db::run('UPDATE players SET fed_jail_until = NULL WHERE user_id IN (?, ?)', [$target->id, $member->id]);

// Speler aanpassen.
$html = $admin->get("{$dossier}/aanpassen")->html;
preg_match_all('/name="(was_)?(\w+)" value="([^"]*)"/', $html, $m, PREG_SET_ORDER);
$stats = [];
foreach ($m as [, $was, $name, $value]) {
    $stats[$was . $name] = html_entity_decode($value);
}
Db::run('UPDATE players SET cash = cash + 77 WHERE user_id = ?', [$target->id]);
says($admin->post("{$dossier}/stand", ['level' => '9', 'was_level' => '1', 'strength' => '55,5', 'was_strength' => '10', 'cash' => '5.000', 'was_cash' => '5.000']), 'level: 1 werd 9', 'stand aanpassen');
check('alleen wat veranderde', (int) $target->stat('level') === 9 && (float) $target->stat('strength') === 55.5 && (int) $target->stat('cash') === 5077, (string) $target->stat('cash'));
check('het formulier onthoudt wat er stond', ($stats['was_level'] ?? '') === '1' && isset($stats['was_cash']));
says($admin->post("{$dossier}/stand", ['energy' => '900', 'was_energy' => '12']), 'niet hoger', 'energie boven het maximum geweigerd');
says($admin->post("{$dossier}/stand", ['level' => '-5', 'was_level' => '9']), 'kies een waarde', 'negatief level geweigerd');
says($admin->post("{$dossier}/stand", ['cityId' => '999', 'was_cityId' => '1']), 'Maak een keuze', 'onbekende stad geweigerd');
says($admin->post("{$dossier}/stand", ['houseId' => '3', 'was_houseId' => '1']), 'huis', 'ander huis');
check('huis past de wil aan', (int) $target->stat('will_max') === (int) Db::value('SELECT will_max FROM houses WHERE id = 3'));
says($admin->post("{$dossier}/vip", ['days' => '30']), '30 dagen VIP', 'VIP geven');
says($admin->post("{$dossier}/vip", ['stop' => '1']), 'geen VIP meer', 'VIP stopzetten');
says($admin->post("{$dossier}/rol", ['role' => 'npc']), 'Kies een rol', 'figurant maken kan niet');
says($admin->post("{$dossier}/rol", ['role' => 'assistant']), 'nu assistent', 'rol geven');
says($admin->post("{$dossier}/rol", ['role' => 'member']), 'nu lid', 'rol afnemen');
says($admin->post("{$dossier}/naam", ['name' => 'BeheerTBaas']), 'al bezet', 'bezette naam geweigerd');
says($admin->post("{$dossier}/naam", ['name' => 'BeheerTNieuw']), 'heet nu BeheerTNieuw', 'naam veranderen');
says($admin->post("{$dossier}/naam/vrijgeven"), 'BeheerTDoel', 'naam vrijgeven');
check('oude naam is vrij', Db::value('SELECT COUNT(*) FROM name_changes WHERE user_id = ?', [$target->id]) == 0);
says($admin->post("{$dossier}/email", ['email' => 'geen adres']), 'klopt niet', 'fout e-mailadres geweigerd');
says($admin->post("{$dossier}/email", ['email' => 'beheerdoel2@example.test']), 'is veranderd', 'e-mailadres veranderen');
says($admin->post('/beheer/spelers/nieuw', ['name' => 'BeheerTVers', 'email' => 'beheervers@example.test', 'password' => bin2hex(random_bytes(6)), 'gender' => 'female']), 'is gemaakt', 'nieuw account');
check('aanpassingen staan in het logboek', logged('%paste BeheerTDoel aan%') === 2 && logged('%veranderde de rol%') === 2 && logged('%in BeheerTNieuw%') === 1 && logged('%VIP%') === 2 && logged('%e-mailadres%') === 1 && logged('%account BeheerTVers%') === 1);

// Notities.
$helper->post("{$dossier}/notitie", ['body' => 'Let op deze speler <script>']);
check('notitie in het dossier', str_contains($helper->get($dossier)->html, 'Let op deze speler &lt;script&gt;'));
$note = (int) Db::value("SELECT id FROM staff_notes WHERE author_name = 'BeheerTHulp'");
says($secretary->post("/beheer/notities/{$note}/wissen"), 'Alleen wie', 'andermans notitie wissen kan niet');
says($helper->post("/beheer/notities/{$note}/wissen"), 'gewist', 'eigen notitie wissen');
says($helper->post('/beheer/notities', ['body' => 'Vrijdag vergadering']), 'bewaard', 'notitieblok');
check('notitieblok op de voorpagina', str_contains($admin->get('/beheer')->text(), 'Vrijdag vergadering'));

// Meldingen en contact.
$report = Db::insert('INSERT INTO player_reports (reporter_id, reported_id, body, created_at) VALUES (?, ?, ?, NOW())', [$member->id, $target->id, 'Beheerproef melding']);
$upward = Db::insert('INSERT INTO player_reports (reporter_id, reported_id, body, created_at) VALUES (?, ?, ?, NOW())', [$member->id, $admin->id, 'Beheerproef melding over de baas']);
$contact = Db::insert("INSERT INTO contact_messages (name, email, subject, body, ip, created_at) VALUES ('Jan', 'jan@example.test', 'Beheerproef vraag', 'Hoe werkt dit?', '203.0.113.9', NOW())");
check('meldingen in de lijst', str_contains($helper->get('/beheer/meldingen')->text(), 'Beheerproef melding'));
says($helper->post("/beheer/meldingen/{$report}", ['status' => 'handled']), 'opgelost', 'melding oplossen');
says($helper->post("/beheer/meldingen/{$report}", ['status' => 'weg']), 'Kies wat', 'onbekende status geweigerd');
says($helper->post("/beheer/meldingen/{$upward}", ['status' => 'rejected']), 'hoger staat', 'melding over een beheerder is niet voor een assistent');
says($admin->post("/beheer/meldingen/{$upward}", ['status' => 'rejected']), 'geen overtreding', 'beheerder handelt ze wel af');
says($helper->post("/beheer/contact/{$contact}", ['status' => 'handled']), 'afgehandeld', 'contactbericht afhandelen');
check('afgehandeld in de databank', Db::value('SELECT handled_by FROM player_reports WHERE id = ?', [$report]) == $helper->id && Db::value('SELECT status FROM contact_messages WHERE id = ?', [$contact]) === 'handled');
check('afgehandelde meldingen te zien', str_contains($helper->get('/beheer/meldingen?toon=klaar')->text(), 'Beheerproef melding'));

// Nieuws en forum: vanaf secretaris, met logboek.
says($secretary->post('/aankondigingen', ['title' => 'Beheerproef nieuws', 'body' => 'Dit is een proef.']), 'staat online', 'secretaris kondigt aan');
$news = (int) Db::value("SELECT id FROM announcements WHERE title = 'Beheerproef nieuws'");
says($secretary->post("/aankondigingen/{$news}/wissen"), 'gewist', 'secretaris wist een aankondiging');
says($secretary->post('/polls', ['question' => 'Beheerproef poll?', 'options' => "ja\nnee"]), 'online', 'secretaris start een poll');
$poll = (int) Db::value("SELECT id FROM polls WHERE question = 'Beheerproef poll?'");
says($secretary->post("/polls/{$poll}/sluiten"), 'gesloten', 'secretaris sluit een poll');
check('nieuws staat in het logboek', logged('%aankondiging%') === 2 && logged('%poll%') === 2);

// Spelinhoud: toevoegen, wijzigen, weigeren en verwijderen.
$add = static function (string $key, array $data) use ($admin): int {
    $admin->post("/beheer/inhoud/{$key}/nieuw", $data);
    check("{$key} toegevoegd", str_contains($admin->flash(), 'staat in het spel'), $admin->flash());
    $sheet = Catalog::find($key);
    foreach ($sheet->groups($data['name']) as $rows) {
        return (int) $rows[0]['id'];
    }

    return 0;
};
$text = ['description' => 'Een proef van het beheer.', 'icon' => 'star'];
$type = $add('soorten', ['name' => 'Beheerproef soort', 'icon' => 'star']);
$item = $add('voorwerpen', ['name' => 'Beheerproef mes', 'type_id' => (string) $type, 'buy_price' => '1.500', 'sell_price' => '700', 'is_buyable' => '1', 'weapon_power' => '12', 'armor_power' => '0', 'effect_0_stat' => 'energy', 'effect_0_amount' => '25', 'effect_0_unit' => 'percent', 'effect_1_stat' => 'strength', 'effect_1_amount' => '-3', 'effect_1_unit' => 'fixed'] + $text);
$made = Item::find($item);
check('voorwerp met werking', $made->buyPrice === 1500 && $made->weaponPower === 12 && count($made->effects) === 2 && $made->power() === '+25% energie, -3 kracht, 12 aanval', $made->power());
$admin->post("/beheer/inhoud/voorwerpen/{$item}", ['name' => 'Beheerproef mes', 'type_id' => (string) $type, 'buy_price' => '500', 'sell_price' => '900', 'is_buyable' => '1', 'weapon_power' => '12', 'armor_power' => '0'] + $text);
says($admin, 'gratis geld', 'verkopen boven de koopprijs geweigerd');
says($admin->post('/beheer/inhoud/voorwerpen/nieuw', ['kept' => '1', 'name' => 'Beheerproef mes', 'type_id' => (string) $type, 'buy_price' => '5', 'sell_price' => '0', 'weapon_power' => '0', 'armor_power' => '0'] + $text), 'al iets met de naam', 'dubbele naam geweigerd');
check('invoer blijft staan na een fout', str_contains($admin->html, 'value="Beheerproef mes"'));
says($admin->post('/beheer/inhoud/voorwerpen/nieuw', ['name' => 'Beheerproef y', 'type_id' => '9999', 'buy_price' => '5', 'sell_price' => '0', 'weapon_power' => '0', 'armor_power' => '0'] + $text), 'Maak een keuze', 'onbekende soort geweigerd');
says($admin->post('/beheer/inhoud/voorwerpen/nieuw', ['name' => 'Beheerproef y', 'type_id' => (string) $type, 'buy_price' => '-5', 'sell_price' => '0', 'weapon_power' => '0', 'armor_power' => '0'] + $text), 'kies een waarde', 'negatieve prijs geweigerd');
says($admin->post("/beheer/inhoud/soorten/{$type}", ['name' => 'Beheerproef soort', 'icon' => 'bestaat-niet']), 'Kies een icoon', 'onbekend icoon geweigerd');
says($admin->post("/beheer/inhoud/soorten/{$type}/verwijderen"), '1 voorwerp hoort bij deze soort', 'soort met voorwerpen blijft');
$city = $add('steden', ['name' => 'Beheerproef stad', 'min_level' => '90', 'travel_minutes' => '5'] + $text);
$shop = $add('winkels', ['name' => 'Beheerproef winkel', 'city_id' => (string) $city, 'sort_order' => '1', "stock_{$item}" => '1', 'stock_1' => '1'] + $text);
check('aanbod van de winkel', Db::value('SELECT COUNT(*) FROM shop_items WHERE shop_id = ?', [$shop]) == 2);
says($admin->post("/beheer/inhoud/winkels/{$shop}", ['name' => 'Beheerproef winkel', 'city_id' => (string) $city, 'sort_order' => '1', "stock_{$item}" => '1'] + $text), 'is bewaard', 'aanbod wijzigen');
says($admin->post("/beheer/inhoud/steden/{$city}/verwijderen"), '1 winkel staat daar nog', 'stad met winkel blijft');
says($admin->post('/beheer/inhoud/steden/1/verwijderen'), 'Hier begint elke nieuwe speler', 'beginstad blijft');
says($admin->post('/beheer/inhoud/huizen/1/verwijderen'), 'Hier begint elke nieuwe speler', 'beginhuis blijft');
$house = $add('huizen', ['name' => 'Beheerproef huis', 'price' => '1', 'will_max' => '123456']);
says($admin->post("/beheer/inhoud/huizen/{$house}", ['name' => 'Beheerproef huis', 'price' => '1', 'will_max' => '100']), 'laagste wil', 'huis onder het beginhuis geweigerd');
$target->set(['house_id' => $house, 'will' => 500, 'will_max' => 123456]);
says($admin->post("/beheer/inhoud/huizen/{$house}/verwijderen"), '1 speler woont er', 'bewoond huis blijft');
$admin->post("/beheer/inhoud/huizen/{$house}", ['name' => 'Beheerproef huis', 'price' => '1', 'will_max' => '400']);
check('bewoners krijgen de nieuwe wil', (int) $target->stat('will_max') === 400 && (int) $target->stat('will') === 400);
$target->set(['house_id' => 1, 'will' => 100, 'will_max' => 100]);
$group = $add('misdaadgroepen', ['name' => 'Beheerproef groep', 'sort_order' => '99', 'icon' => 'bomb']);
$crimeData = ['name' => 'Beheerproef kraak', 'group_id' => (string) $group, 'will_factor' => '0,8', 'level_divisor' => '4', 'brave_cost' => '2', 'cash_reward' => '100', 'loot_item_id' => (string) $item, 'crime_xp' => '5', 'jail_minutes' => '3', 'success_text' => 'Gelukt.', 'fail_text' => 'Mislukt.', 'jail_text' => 'Opgepakt.'] + $text;
$crime = $add('misdaden', $crimeData);
check('misdaad met buit', Db::row('SELECT loot, loot_item_id, will_factor FROM crimes WHERE id = ?', [$crime]) == ['loot' => 'Beheerproef mes', 'loot_item_id' => $item, 'will_factor' => '0.80000']);
check('voorbeeldkans in beeld', str_contains($admin->get("/beheer/inhoud/misdaden/{$crime}")->text(), '80%'));
says($admin->post("/beheer/inhoud/misdaden/{$crime}", ['level_divisor' => '0'] + $crimeData), 'kies een waarde', 'delen door nul geweigerd');
says($admin->post("/beheer/inhoud/voorwerpen/{$item}/verwijderen"), 'misdaad heeft het als buit', 'voorwerp als buit blijft');
Inventory::add($target->id, $item);
$admin->get("/beheer/inhoud/voorwerpen/{$item}");
check('reden staat op de pagina', str_contains($admin->text(), '1 speler heeft het') && str_contains($admin->text(), 'Er hangt nog iets aan vast'));
check('een spelersvoorwerp blijft', !str_contains($admin->post("/beheer/inhoud/voorwerpen/{$item}/verwijderen", ['accept' => '1'])->flash(), 'is verwijderd') && Item::find($item) !== null);
check('weggaan met eigen voorwerp', Inventory::remove($target->id, $item));
Db::run("INSERT INTO crime_attempts (user_id, crime_id, outcome, cash, created_at) VALUES (?, ?, 'success', 100, NOW())", [$target->id, $crime]);
says($admin->post("/beheer/inhoud/misdaden/{$crime}/verwijderen"), '1 poging verdwijnt', 'misdaad met pogingen vraagt eerst');
says($admin->post("/beheer/inhoud/misdaadgroepen/{$group}/verwijderen"), '1 misdaad staat in deze groep', 'groep met misdaden blijft');
says($admin->post("/beheer/inhoud/misdaden/{$crime}/verwijderen", ['accept' => '1']), 'is verwijderd', 'misdaad verwijderen na aanvinken');
says($admin->post("/beheer/inhoud/misdaadgroepen/{$group}/verwijderen"), 'is verwijderd', 'lege groep verwijderen');
says($admin->post("/beheer/inhoud/winkels/{$shop}/verwijderen", ['accept' => '1']), 'is verwijderd', 'winkel verwijderen');
says($admin->post("/beheer/inhoud/voorwerpen/{$item}/verwijderen"), 'is verwijderd', 'los voorwerp verwijderen');
says($admin->post("/beheer/inhoud/soorten/{$type}/verwijderen"), 'is verwijderd', 'lege soort verwijderen');
says($admin->post("/beheer/inhoud/steden/{$city}/verwijderen"), 'is verwijderd', 'lege stad verwijderen');
says($admin->post("/beheer/inhoud/huizen/{$house}/verwijderen"), 'is verwijderd', 'leeg huis verwijderen');
$fixed = (int) Db::value("SELECT id FROM items WHERE name = 'Hamburger'");
$row = Db::row('SELECT * FROM items WHERE id = ?', [$fixed]);
says($admin->post("/beheer/inhoud/voorwerpen/{$fixed}", ['name' => 'Beheerproef burger', 'type_id' => (string) $row['type_id'], 'description' => $row['description'], 'buy_price' => (string) $row['buy_price'], 'sell_price' => (string) $row['sell_price'], 'is_buyable' => '1', 'weapon_power' => '0', 'armor_power' => '0']), 'kan je niet veranderen', 'naam uit de achterbuurt blijft');
check('echte inhoud onveranderd', Db::row('SELECT * FROM items WHERE id = ?', [$fixed]) === $row);

$job = $add('banen', ['name' => 'Beheerproef baan', 'boss' => 'de proefbaas', 'sort_order' => '99'] + $text);
$rank = $add('baanrangen', ['name' => 'Beheerproef rang', 'job_id' => (string) $job, 'wage' => '500', 'strength_min' => '0', 'labour_min' => '0', 'iq_min' => '0', 'strength_gain' => '0', 'labour_gain' => '5', 'iq_gain' => '0']);
$target->set(['job_rank_id' => $rank]);
says($admin->post("/beheer/inhoud/banen/{$job}/verwijderen", ['accept' => '1']), '1 speler werkt hier', 'baan met werknemers blijft');
says($admin->post("/beheer/inhoud/baanrangen/{$rank}/verwijderen"), '1 speler heeft deze rang', 'rang met spelers blijft');
$target->set(['job_rank_id' => null]);
says($admin->post("/beheer/inhoud/banen/{$job}/verwijderen", ['accept' => '1']), 'is verwijderd', 'lege baan verwijderen');
$course = $add('opleidingen', ['name' => 'Beheerproef les', 'price' => '10', 'days' => '1', 'strength' => '5', 'agility' => '0', 'guard_skill' => '0', 'labour' => '0', 'iq' => '0', 'rob_skill' => '0'] + $text);
$target->set(['course_id' => $course]);
says($admin->post("/beheer/inhoud/opleidingen/{$course}/verwijderen"), '1 speler volgt ze nu', 'opleiding met leerlingen blijft');
$target->set(['course_id' => null]);
says($admin->post("/beheer/inhoud/opleidingen/{$course}/verwijderen"), 'is verwijderd', 'opleiding verwijderen');
$fighter = $add('vechttent', ['name' => 'Beheerproef bokser', 'level' => '3', 'reward' => '50', 'health' => '10', 'strength' => '1', 'agility' => '1', 'guard_skill' => '1', 'weapon_name' => 'lepel', 'weapon_power' => '1', 'armor_power' => '0'] + $text);
says($admin->post("/beheer/inhoud/vechttent/{$fighter}/verwijderen"), 'is verwijderd', 'tegenstander verwijderen');
says($admin->post('/beheer/inhoud/ladders/nieuw', ['name' => 'Beheerproef ladder', 'min_level' => '9', 'max_level' => '3', 'prize_cash' => '5', 'prize_crystals' => '1']), 'lager dan het laagste', 'omgekeerde ladder geweigerd');
$ladder = $add('ladders', ['name' => 'Beheerproef ladder', 'min_level' => '900', 'max_level' => '', 'prize_cash' => '5', 'prize_crystals' => '1']);
says($admin->post("/beheer/inhoud/ladders/{$ladder}/verwijderen"), 'is verwijderd', 'ladder verwijderen');
$board = $add('forumborden', ['name' => 'Beheerproef bord', 'read_role' => 'admin', 'topic_role' => 'admin', 'sort_order' => '99'] + $text);
check('bord kreeg een adres', Db::value('SELECT slug FROM forum_boards WHERE id = ?', [$board]) === 'beheerproef-bord');
says($admin->post("/beheer/inhoud/forumborden/{$board}/verwijderen"), 'is verwijderd', 'leeg bord verwijderen');
says($admin->post('/beheer/inhoud/forumborden/1/verwijderen'), 'nog op', 'bord met onderwerpen blijft');
$job = ['name' => 'Beheerproef klus', 'members_needed' => '3', 'success_chance' => '101', 'cash_min' => '10', 'cash_max' => '20', 'start_text' => 'Begin.', 'success_text' => 'Gelukt.', 'fail_text' => 'Mislukt.'] + $text;
says($admin->post('/beheer/inhoud/bendemisdaden/nieuw', $job), '1 tot 100%', 'kans boven honderd geweigerd');
$gangCrime = $add('bendemisdaden', ['success_chance' => '60'] + $job);
says($admin->post("/beheer/inhoud/bendemisdaden/{$gangCrime}/verwijderen"), 'is verwijderd', 'bendemisdaad verwijderen');
$kind = $add('bedrijfssoorten', ['name' => 'Beheerproef bedrijf', 'price' => '100', 'start_spots' => '4', 'growth' => '1'] + $text);
$first = (int) Db::value('SELECT id FROM company_ranks WHERE type_id = ?', [$kind]);
check('nieuwe bedrijfssoort heeft een rang', $first > 0);
says($admin->post("/beheer/inhoud/bedrijfsrangen/{$first}/verwijderen"), 'minstens een rang', 'laatste rang blijft');
says($admin->post('/beheer/inhoud/bestaat-niet/nieuw'), 'bestaat niet', 'onbekende soort inhoud');
check('inhoud staat in het logboek', logged('maakte %') === 16 && logged('verwijderde %') >= 12 && logged('wijzigde %aanbod aangepast%') === 1 && logged('%hoogste wil: 123.456 werd 400%') === 1, logged('maakte %') . ' en ' . logged('verwijderde %'));

// Bedrijf in het beheer.
$company = Db::insert('INSERT INTO companies (type_id, director_id, name, spots, cash, created_at) VALUES (?, ?, ?, 4, 500, NOW())', [$kind, $target->id, 'Beheerproef zaak']);
Db::run('INSERT INTO company_members (user_id, company_id, rank_id, wage, joined_at) VALUES (?, ?, ?, 500, NOW())', [$member->id, $company, $first]);
$page = "/beheer/bedrijf/{$company}";
check('bedrijf in de lijst', str_contains($secretary->get('/beheer/bedrijven')->text(), 'Beheerproef zaak') && $secretary->get($page)->status === 200);
says(send($secretary, $page, "{$page}/kas", ['way' => 'give', 'cash' => '1.000', 'reason' => 'goed bestuur']), 'kreeg $1.000', 'kas van een bedrijf aanvullen');
says(send($secretary, $page, "{$page}/kas", ['way' => 'take', 'cash' => '9.000', 'reason' => 'te veel']), 'zit maar $1.500', 'meer uit de kas dan erin zit');
says($secretary->post("{$page}/gegevens", ['name' => 'Beheerproef zaak', 'spots' => '8', 'security' => '3', 'rating' => '10', 'description' => 'Nieuw']), 'is aangepast', 'bedrijf aanpassen');
says($secretary->post("{$page}/gegevens", ['name' => 'Beheerproef zaak', 'spots' => '0', 'security' => '3', 'rating' => '10', 'description' => 'Nieuw']), 'kies een waarde', 'nul plaatsen geweigerd');
says($admin->post("/beheer/inhoud/bedrijfssoorten/{$kind}/verwijderen", ['accept' => '1']), '1 bedrijf is van deze soort', 'soort met bedrijven blijft');
says($admin->post("{$page}/sluiten", ['typed' => 'fout', 'reason' => 'proef']), 'juist over', 'sluiten met foute naam geweigerd');
$cash = (int) $target->stat('cash');
says($admin->post("{$page}/sluiten", ['typed' => 'Beheerproef zaak', 'reason' => 'proef is gedaan']), 'is gesloten', 'bedrijf sluiten');
check('directeur kreeg de kas', (int) $target->stat('cash') === $cash + 1500 && Company::find($company) === null, (string) $target->stat('cash'));
says($admin->post("/beheer/inhoud/bedrijfssoorten/{$kind}/verwijderen", ['accept' => '1']), 'is verwijderd', 'soort zonder bedrijven verwijderen');

// Bende in het beheer.
Db::run('UPDATE players SET cash = 100000 WHERE user_id = ?', [$target->id]);
GangMembers::found(Player::load($target->id), 'Beheerproef bende', 'BPB', 'Een proef.');
$gang = (int) Db::value("SELECT id FROM gangs WHERE name = 'Beheerproef bende'");
Db::run('UPDATE players SET gang_id = ?, gang_joined_at = NOW() WHERE user_id = ?', [$gang, $member->id]);
Db::run("INSERT INTO gangs (name, tag, leader_id, created_at) VALUES ('Beheerproef rivaal', 'RIV', NULL, NOW())");
$rival = (int) Db::value("SELECT id FROM gangs WHERE name = 'Beheerproef rivaal'");
$war = Db::insert('INSERT INTO gang_wars (attacker_id, defender_id, started_at) VALUES (?, ?, NOW())', [$gang, $rival]);
$page = "/beheer/bende/{$gang}";
check('bende in de lijst', str_contains($secretary->get('/beheer/bendes?naam=Beheerproef')->text(), 'Beheerproef bende') && $secretary->get($page)->status === 200 && str_contains($secretary->text(), 'Beheerproef rivaal'));
says(send($secretary, $page, "{$page}/kas", ['way' => 'give', 'cash' => '2000', 'crystals' => '4', 'reason' => 'prijs']), 'kreeg $2.000 en 4 kristallen', 'kas van een bende aanvullen');
says(send($secretary, $page, "{$page}/kas", ['way' => 'take', 'cash' => '5000', 'reason' => 'te veel']), 'In de kas zit maar', 'meer dan in de kas geweigerd');
says($secretary->post("{$page}/gegevens", ['name' => 'Beheerproef rivaal', 'tag' => 'BPB', 'respect' => '100', 'capacity' => '5', 'description' => 'Een proef.', 'announcement' => '']), 'al een bende', 'bezette bendenaam geweigerd');
says($secretary->post("{$page}/gegevens", ['name' => 'Beheerproef bende', 'tag' => 'BPB', 'respect' => '100', 'capacity' => '1', 'description' => 'Een proef.', 'announcement' => '']), 'al 2 leden', 'te weinig plaatsen geweigerd');
says($secretary->post("{$page}/gegevens", ['name' => 'Beheerproef maffia', 'tag' => 'mfa', 'respect' => '150', 'capacity' => '6', 'description' => 'Nieuwe tekst.', 'announcement' => 'Dag allemaal']), 'is aangepast', 'bende aanpassen');
$now = Gang::find($gang);
check('bende kreeg alles', $now->name === 'Beheerproef maffia' && $now->tag === 'MFA' && $now->respect === 150 && $now->capacity === 6 && $now->announcement === 'Dag allemaal');
says($secretary->post("/beheer/oorlog/{$war}/stoppen", ['back' => (string) $gang]), 'is voorbij', 'oorlog stoppen');
says($admin->post("{$page}/opheffen", ['typed' => 'Beheerproef bende', 'reason' => 'proef']), 'juist over', 'opheffen met oude naam geweigerd');
$cash = (int) $member->stat('cash');
says($admin->post("{$page}/opheffen", ['typed' => 'Beheerproef maffia', 'reason' => 'proef is gedaan']), 'is opgeheven', 'bende opheffen');
check('leden delen de kas', (int) $member->stat('cash') === $cash + 1000 && $member->stat('gang_id') === null, (string) $member->stat('cash'));
check('groepen staan in het logboek', logged('%bende Beheerproef%') === 3 && logged('%bedrijf Beheerproef%') === 3 && logged('%stopte de oorlog%') === 1, logged('%bende Beheerproef%') . ' en ' . logged('%bedrijf Beheerproef%'));

// Instellingen.
$key = 'gemeenschap-contact_per_hour';
says($admin->post('/beheer/instellingen/gemeenschap', [$key => '4', 'db-pass' => 'x', 'werk-bank-price' => '1']), 'is bewaard', 'instelling bewaren');
check('alleen de toegelaten instelling', Db::all("SELECT name, value FROM settings WHERE name IN ('gemeenschap.contact_per_hour', 'db.pass', 'werk.bank.price')") === [['name' => 'gemeenschap.contact_per_hour', 'value' => '4']]);
check('standaard in beeld', str_contains($admin->get('/beheer/instellingen/gemeenschap')->text(), 'Standaard: 3'));
says($admin->post('/beheer/instellingen/gemeenschap', [$key => '9999']), 'kies een waarde', 'waarde buiten de grenzen geweigerd');
says($admin->post('/beheer/instellingen/gemeenschap', [$key => 'veel']), 'Vul een getal', 'tekst als getal geweigerd');
says($admin->post('/beheer/instellingen/straat', ['straat-fight-mug_percent-0' => '90']), 'laagste waarde', 'omgekeerde grenzen geweigerd');
says($admin->post('/beheer/instellingen/gemeenschap', ['reset' => 'db.pass']), 'bestaat niet', 'onbekende instelling herstellen geweigerd');
says($admin->post('/beheer/instellingen/gemeenschap', ['reset' => 'gemeenschap.contact_per_hour']), 'weer op 3', 'terug naar standaard');
says($admin->post('/beheer/instellingen/gemeenschap', [$key => '3']), 'niets veranderd', 'zelfde waarde bewaart niets');
check('instellingen staan in het logboek', logged('%instelling%') === 2);
foreach (array_keys(config('beheer.settings')) as $part) {
    foreach (array_merge(...array_values(GameSettings::fields($part))) as $field) {
        $value = GameSettings::standard($field->name);
        check("{$field->name} bestaat in de config", $value !== null);
        try {
            check("{$field->name} valt binnen zijn grenzen", $field->read($field->show($value)) !== null);
        } catch (Refusal $e) {
            check("{$field->name} valt binnen zijn grenzen", false, $e->getMessage());
        }
    }
}
$decimal = new Field('x', 'Kans', 'percent', 0, 100);
check('kommagetallen', $decimal->read('2,5') === 0.025 && $decimal->read('2.5') === 0.025 && $decimal->show(0.025) === '2,5');

// Taken.
says($admin->post('/beheer/taken', ['name' => 'beheer.opruimen']), 'is gedraaid', 'taak draaien');
says($admin->post('/beheer/taken', ['name' => 'bestaat niet']), 'bestaat niet', 'onbekende taak geweigerd');
Db::run("DELETE FROM cron_runs WHERE name = 'beheer.opruimen'");

// Post lezen laat een spoor na.
$admin->get('/beheer/logboek/post?naam=BeheerTLid');
check('post lezen staat in het logboek', logged('%las de post van BeheerTLid%') === 1);
check('het logboek van de crew toont alles', str_contains($admin->get('/beheer/logboek/crew?naam=BeheerTBaas')->text(), 'las de post van'));
check('filter op soort', !str_contains($admin->get('/beheer/logboek/crew?soort=straf')->text(), 'las de post van'));
check('logboek toont IP', str_contains($admin->get('/beheer/logboek/crew')->text(), 'IP 127.0.0.1'));

// Account verwijderen.
$vers = (int) Db::value("SELECT id FROM users WHERE username = 'BeheerTVers'");
says($admin->post("/beheer/speler/{$vers}/verwijderen", ['typed' => 'beheertvers']), 'juist over', 'verwijderen met foute naam geweigerd');
Db::run('UPDATE players SET cash = 100000 WHERE user_id IN (?, ?)', [$vers, $member->id]);
GangMembers::found(Player::load($vers), 'Beheerproef erfenis', 'ERF', '');
$gang = (int) Db::value("SELECT id FROM gangs WHERE name = 'Beheerproef erfenis'");
Db::run('UPDATE players SET gang_id = ?, gang_joined_at = NOW() WHERE user_id = ?', [$gang, $member->id]);
says($admin->post("/beheer/speler/{$vers}/verwijderen", ['typed' => 'BeheerTVers']), 'is verwijderd', 'account verwijderen');
check('account is weg', Db::value('SELECT COUNT(*) FROM users WHERE id = ?', [$vers]) == 0);
check('de bende heeft een nieuwe leider', (int) Db::value('SELECT leader_id FROM gangs WHERE id = ?', [$gang]) === $member->id);
check('verwijderen staat in het logboek', logged('%verwijderde het account BeheerTVers%') === 1);
check('logboek blijft na verwijderen', Db::value("SELECT COUNT(*) FROM staff_logs WHERE target_id IS NULL AND message LIKE '%account BeheerTVers aan%'") == 1);
says($admin->get('/beheer/speler/999999'), 'bestaat niet', 'onbekende speler');
says($admin->get('/beheer/inhoud/voorwerpen/999999'), 'bestaat niet meer', 'onbekend voorwerp');
