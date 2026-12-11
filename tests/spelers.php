<?php

/**
 * Spelers: profiel, post, contacten, lijsten, instellingen, uitnodigen en herstel van het wachtwoord.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

require __DIR__ . '/lib.php';

use App\Core\{Cron, Db, Mailer};
use App\Game\{Avatar, ContactKind, Contacts, Mailbox, PlainText, Player, Role};

$log = ROOT . '/storage/logs/mail.log';
$size = is_file($log) ? filesize($log) : 0;
$soon = date('Y-m-d H:i:s', time() + 3600);
foreach (['SpelersNieuw', 'SpelersTweede', 'SpelersAnders', 'SpelersZelfdeIp'] as $name) {
    Db::run('DELETE FROM users WHERE username = ?', [$name]);
}
$a = player('SpelersEen', ['cash' => 50000, 'crystals' => 3]);
$b = player('SpelersTwee', ['cash' => 1200, 'level' => 7]);
$c = player('SpelersCrew', [], Role::Assistant);
$profileA = '/profiel/SpelersEen';
$profileB = '/profiel/SpelersTwee';

// Elke pagina laadt.
foreach ([
    '/profiel', $profileA, $profileB, '/profiel/spelerstwee', '/instellingen', '/instellingen/account', '/instellingen/gedempt',
    '/postvak', '/postvak/verzonden', '/postvak/nieuw', '/postvak/nieuw?aan=SpelersTwee', '/postvak/gesprek/SpelersTwee', '/postvak/download/ontvangen',
    '/gebeurtenissen', '/contacten', '/contacten/vrienden', '/contacten/zwarte-lijst', '/spelers', '/spelers?naam=Spelers&van=1&tot=9&geld=1.000&stad=1&online=1&sorteer=geld',
    '/spelers?naam=%25', '/spelers?naam[]=x&p=x', '/online', '/crew', '/toplijst', '/toplijst/geld', '/toplijst/kristallen', '/toplijst/gevechten', '/toplijst/totaal',
    '/toplijst/kracht', '/toplijst/snelheid', '/toplijst/verdediging', '/toplijst/werkkracht', '/toplijst/iq', '/toplijst/bendes', '/toplijst?wie=vip', '/toplijst/geld?wie=gewoon',
    '/toplijst/onzin', '/statistieken', '/uitnodigen',
] as $path) {
    check("{$path} laadt", $a->get($path)->status === 200, (string) $a->status);
}
$guest = new Client();
check('wachtwoord vergeten laadt', $guest->get('/wachtwoord-vergeten')->status === 200);
check('gast ziet geen profiel', !str_contains($guest->get($profileA)->text(), 'dossier'));

// Profiel.
check('eigen profiel zonder knoppen', !str_contains($a->get($profileA)->text(), 'Aanvallen Bericht'));
check('onbekende speler geeft 404', $a->get('/profiel/BestaatNietHoor')->status === 404);
check('vreemde naam geeft 404', $a->get('/profiel/%3Cscript%3E')->status === 404 && !str_contains($a->html, '<script>'));
check('profiel toont geld', str_contains($b->get($profileA)->text(), '$50.000'));
$a->set(['hospital_until' => $soon, 'hospital_reason' => 'Gevallen']);
check('profiel toont ziekenhuis', str_contains($b->get($profileA)->text(), 'Ligt in het ziekenhuis: gevallen'));
$a->set(['hospital_until' => null]);

// Beoordelen: een oordeel per speler.
$a->post("{$profileB}/beoordelen", ['oordeel' => 'goed']);
$a->post("{$profileB}/beoordelen", ['oordeel' => 'goed']);
$votes = static fn (): array => Db::row('SELECT COUNT(*) AS n, SUM(score) AS s FROM player_ratings WHERE user_id = ?', [$b->id]);
check('een oordeel per speler', (int) $votes()['n'] === 1 && (int) $votes()['s'] === 1);
$a->post("{$profileB}/beoordelen", ['oordeel' => 'slecht']);
check('oordeel veranderen', (int) $votes()['n'] === 1 && (int) $votes()['s'] === -1);
$a->post("{$profileB}/beoordelen", ['oordeel' => 'onzin']);
check('onzinnig oordeel telt niet', (int) $votes()['s'] === -1);
check('jezelf beoordelen kan niet', str_contains($a->post("{$profileA}/beoordelen", ['oordeel' => 'goed'])->flash(), 'jezelf'));
check('zonder sleutel geen oordeel', str_contains($a->post("{$profileB}/beoordelen", ['oordeel' => 'goed'], false)->flash(), 'verlopen'));

// Prikbord.
$a->post("{$profileB}/prikbord", ['reactie' => "Hallo <script>alert(1)</script>\nhttps://voorbeeld.be/x?a=1&b=2."]);
$b->get($profileB);
check('reactie staat er veilig', !str_contains($b->html, '<script>alert') && str_contains($b->html, '&lt;script&gt;'));
check('link is klikbaar en veilig', str_contains($b->html, 'href="https://voorbeeld.be/x?a=1&amp;b=2" target="_blank" rel="noopener'));
check('eigenaar krijgt gebeurtenis', Db::value("SELECT 1 FROM player_events WHERE user_id = ? AND message LIKE 'SpelersEen schreef%'", [$b->id]) !== null);
check('te snel na elkaar geweigerd', str_contains($a->post("{$profileB}/prikbord", ['reactie' => 'Nog eens'])->flash(), 'Rustig aan'));
check('lege reactie geweigerd', str_contains($b->post("{$profileB}/prikbord", ['reactie' => '   '])->flash(), 'Schrijf eerst'));
check('te lange reactie geweigerd', str_contains($b->post("{$profileB}/prikbord", ['reactie' => str_repeat('a', 501)])->flash(), 'te lang'));
$commentId = (int) Db::value('SELECT id FROM profile_comments WHERE user_id = ?', [$b->id]);
$d = player('SpelersVier');
check('vreemde haalt reactie niet weg', str_contains($d->post("/prikbord/{$commentId}/verwijderen")->flash(), 'niet weghalen') && Db::value('SELECT 1 FROM profile_comments WHERE id = ?', [$commentId]) !== null);
$b->post("/prikbord/{$commentId}/verwijderen");
check('eigenaar haalt reactie weg', Db::value('SELECT 1 FROM profile_comments WHERE id = ?', [$commentId]) === null);
Db::run('INSERT INTO profile_comments (user_id, author_id, message, created_at) VALUES (?, ?, ?, NOW() - INTERVAL 1 HOUR)', [$b->id, $a->id, 'x']);
$c->post('/prikbord/' . Db::value('SELECT MAX(id) FROM profile_comments') . '/verwijderen');
check('crew haalt reactie weg', Db::value('SELECT COUNT(*) FROM profile_comments WHERE user_id = ?', [$b->id]) === 0);

// Post versturen en lezen.
$a->post('/postvak/nieuw', ['aan' => 'spelerstwee', 'onderwerp' => "Hoi\r\ndaar", 'bericht' => "Eerste regel\n<b>vet</b> javascript:alert(1) http://x.be/\"onclick=1"]);
check('bericht verstuurd', Mailbox::unread($b->id) === 1 && str_contains($a->text(), 'Eerste regel'), $a->flash());
check('badge in het menu', preg_match('#/postvak"[^>]*>.*?<span class="stip[^>]*>1</span>#s', $b->get('/')->html) === 1);
check('postvak toont nieuw', str_contains($b->get('/postvak')->text(), '1 nieuw'));
$b->get('/postvak/gesprek/SpelersEen');
check('bericht veilig getoond', !str_contains($b->html, '<b>vet</b>') && str_contains($b->html, '&lt;b&gt;vet') && !str_contains($b->html, 'href="javascript') && !preg_match('/<a [^>]*onclick/', $b->html));
check('regeleinde blijft', str_contains($b->html, "Eerste regel<br />"));
check('openen zet op gelezen', Mailbox::unread($b->id) === 0);
check('dubbel verstuurd telt niet', (static function () use ($a, $b): bool {
    $a->post('/postvak/nieuw', ['aan' => 'SpelersTwee', 'bericht' => 'Dubbel']);
    $a->post('/postvak/nieuw', ['aan' => 'SpelersTwee', 'bericht' => 'Dubbel']);

    return (int) Db::value("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND body = 'Dubbel'", [$b->id]) === 1;
})());
check('onbekende ontvanger', str_contains($a->post('/postvak/nieuw', ['aan' => 'NiemandHier', 'bericht' => 'x'])->flash(), 'geen speler'));
check('invoer blijft staan', str_contains($a->html, 'NiemandHier'));
check('niet aan jezelf', str_contains($a->post('/postvak/nieuw', ['aan' => 'SpelersEen', 'bericht' => 'x'])->flash(), 'jezelf'));
check('leeg bericht', str_contains($a->post('/postvak/nieuw', ['aan' => 'SpelersTwee', 'bericht' => " \n "])->flash(), 'Schrijf eerst'));
check('te lang bericht', str_contains($a->post('/postvak/nieuw', ['aan' => 'SpelersTwee', 'bericht' => str_repeat('x', 5001)])->flash(), 'te lang'));
$a->set(['mail_ban_until' => $soon]);
check('mailverbod', str_contains($a->post('/postvak/nieuw', ['aan' => 'SpelersTwee', 'bericht' => 'Mag niet'])->flash(), 'geen post sturen tot'));
$a->set(['mail_ban_until' => date('Y-m-d H:i:s', time() - 60)]);
$a->post('/postvak/nieuw', ['aan' => 'SpelersTwee', 'bericht' => 'Verbod voorbij']);
check('verlopen mailverbod telt niet', Db::value("SELECT 1 FROM messages WHERE body = 'Verbod voorbij' AND sender_id = ?", [$a->id]) !== null);
$a->set(['mail_ban_until' => null, 'jail_until' => $soon]);
check('post lezen kan in de cel', $a->get('/postvak')->status === 200 && str_contains($a->text(), 'Postvak'));
$a->set(['jail_until' => null]);

// Zwarte lijst en dempen.
$b->post('/contacten/toevoegen', ['lijst' => 'friend', 'naam' => 'SpelersEen']);
check('vriend toegevoegd', Contacts::has($b->id, $a->id, ContactKind::Friend));
$b->post('/contacten/toevoegen', ['lijst' => 'blocked', 'naam' => 'SpelersEen', 'notitie' => 'Rat']);
check('zwarte lijst haalt vriend weg', Contacts::has($b->id, $a->id, ContactKind::Blocked) && !Contacts::has($b->id, $a->id, ContactKind::Friend));
check('zwarte lijst houdt post tegen', str_contains($a->post('/postvak/nieuw', ['aan' => 'SpelersTwee', 'bericht' => 'Hee'])->flash(), 'wil geen post'));
check('zwarte lijst houdt prikbord tegen', str_contains($a->post("{$profileB}/prikbord", ['reactie' => 'Hee'])->flash(), 'wil geen reacties'));
check('profiel toont de reden', str_contains($a->get($profileB)->text(), 'wil geen post van jou'));
check('zelf mailen kan dan ook niet', str_contains($b->post('/postvak/nieuw', ['aan' => 'SpelersEen', 'bericht' => 'Hee'])->flash(), 'op je zwarte lijst'));
$b->post('/contacten/toevoegen', ['lijst' => 'blocked', 'naam' => 'SpelersCrew']);
$c->post('/postvak/nieuw', ['aan' => 'SpelersTwee', 'bericht' => 'Van de crew']);
check('crew geraakt altijd door', Db::value("SELECT 1 FROM messages WHERE body = 'Van de crew' AND receiver_id = ?", [$b->id]) !== null);
$b->post('/contacten/verwijderen', ['lijst' => 'blocked', 'naam' => 'SpelersEen']);
check('van de zwarte lijst', !Contacts::has($b->id, $a->id, ContactKind::Blocked));
Mailbox::markRead($b->id);
$b->post('/contacten/toevoegen', ['lijst' => 'muted', 'naam' => 'SpelersEen']);
$a->post('/postvak/nieuw', ['aan' => 'SpelersTwee', 'bericht' => 'Stil']);
check('gedempte post komt aan zonder melding', Mailbox::unread($b->id) === 0 && str_contains($b->get('/postvak/gesprek/SpelersEen')->text(), 'Stil'));
check('gedempt staat bij instellingen', str_contains($b->get('/instellingen/gedempt')->text(), 'SpelersEen'));
$b->post('/contacten/verwijderen', ['lijst' => 'muted', 'naam' => 'SpelersEen']);

// Contacten.
$a->post('/contacten/toevoegen', ['lijst' => 'contact', 'naam' => 'SpelersTwee', 'notitie' => '<i>hoi</i>']);
check('contact met notitie', str_contains($a->get('/contacten')->html, '&lt;i&gt;hoi') && !str_contains($a->html, '<i>hoi'));
check('twee keer toevoegen', str_contains($a->post('/contacten/toevoegen', ['lijst' => 'contact', 'naam' => 'SpelersTwee'])->flash(), 'staat al'));
check('jezelf toevoegen', str_contains($a->post('/contacten/toevoegen', ['lijst' => 'contact', 'naam' => 'SpelersEen'])->flash(), 'weinig zin'));
check('onbekende toevoegen', str_contains($a->post('/contacten/toevoegen', ['lijst' => 'contact', 'naam' => 'Nobody99'])->flash(), 'geen speler'));
check('onbekende lijst', $a->post('/contacten/toevoegen', ['lijst' => 'onzin', 'naam' => 'SpelersTwee'])->status === 200);
$a->post('/contacten/notitie', ['lijst' => 'contact', 'naam' => 'SpelersTwee', 'notitie' => 'Nieuw']);
check('notitie aangepast', str_contains($a->get('/contacten')->text(), 'Nieuw'));
$a->post('/contacten/verwijderen', ['lijst' => 'contact', 'naam' => 'SpelersTwee', 'terug' => 'profiel']);
check('contact weg', Contacts::count($a->id, ContactKind::Contact) === 0);

// Post wissen en melden, per kant.
Db::run('DELETE FROM messages WHERE sender_id IN (?, ?)', [$a->id, $b->id]);
$one = Mailbox::send($a->id, $b->id, '', 'Een');
$two = Mailbox::send($a->id, $b->id, '', 'Twee');
$d->post("/postvak/bericht/{$one}/wissen");
$d->post("/postvak/bericht/{$one}/melden", ['reden' => 'x']);
check('vreemde wist of meldt niets', (int) Db::value('SELECT sender_deleted + receiver_deleted FROM messages WHERE id = ?', [$one]) === 0 && Db::value('SELECT 1 FROM message_reports WHERE message_id = ?', [$one]) === null);
$a->post("/postvak/bericht/{$two}/melden", ['reden' => 'x']);
check('eigen bericht melden kan niet', Db::value('SELECT 1 FROM message_reports WHERE message_id = ?', [$two]) === null);
$b->post("/postvak/bericht/{$one}/melden", ['reden' => 'Scheldt', 'met' => 'SpelersEen']);
check('melding met kopie', preg_match('/Reden: Scheldt\s+Een$/', (string) Db::value('SELECT body FROM player_reports WHERE reporter_id = ? AND reported_id = ?', [$b->id, $a->id])) === 1);
check('twee keer melden', str_contains($b->post("/postvak/bericht/{$one}/melden")->flash(), 'al gemeld'));
$b->post("/postvak/bericht/{$one}/wissen", ['met' => 'SpelersEen']);
Db::run('DELETE FROM player_reports WHERE reporter_id = ?', [$b->id]);
check('weg bij de ontvanger', !str_contains($b->get('/postvak/gesprek/SpelersEen')->text(), 'Een Wissen') && str_contains($a->get('/postvak/verzonden')->text(), 'Een'));
$a->post("/postvak/bericht/{$one}/wissen");
check('helemaal weg als beide wissen', Db::value('SELECT 1 FROM messages WHERE id = ?', [$one]) === null);
$b->post('/postvak/gelezen');
check('alles gelezen', Mailbox::unread($b->id) === 0);
check('download bevat het bericht', str_contains($b->get('/postvak/download/ontvangen')->html, 'Twee') && !str_contains($b->html, '<'));
$b->post('/postvak/gesprek/SpelersEen/wissen');
check('gesprek gewist aan een kant', Mailbox::talkTotal($b->id, $a->id) === 0 && Mailbox::talkTotal($a->id, $b->id) === 1);
Mailbox::send($a->id, $b->id, '', 'Drie');
$b->post('/postvak/wissen/ontvangen');
check('inbox leeg', Mailbox::senders($b->id) === 0);
$a->post('/postvak/wissen/verzonden');
check('verzonden leeg', Mailbox::sentTotal($a->id) === 0 && Db::value('SELECT COUNT(*) FROM messages WHERE sender_id = ?', [$a->id]) === 0);
foreach (range(1, 9) as $i) {
    $a->post('/postvak/nieuw', ['aan' => 'SpelersTwee', 'bericht' => "Spam {$i}"]);
}
check('spam geremd', str_contains($a->flash(), 'te snel') && Mailbox::sentTotal($a->id) === 8, $a->flash());

// Gebeurtenissen.
Player::event($a->id, 'bell', 'SpelersTwee <b>viel</b> je aan.');
Player::event($b->id, 'bell', 'Van een ander.');
check('gebeurtenissen als nieuw', preg_match('#/gebeurtenissen"[^>]*>.*?<span class="stip#s', $a->get('/stad')->html) === 1);
$a->get('/gebeurtenissen');
check('gebeurtenis veilig, met link naar de speler', str_contains($a->html, 'href="/profiel/SpelersTwee"') && !str_contains($a->html, '<b>viel'));
check('gelezen na openen', (int) Db::value('SELECT COUNT(*) FROM player_events WHERE user_id = ? AND read_at IS NULL', [$a->id]) === 0);
$eventB = (int) Db::value('SELECT MAX(id) FROM player_events WHERE user_id = ?', [$b->id]);
$a->post("/gebeurtenissen/{$eventB}/wissen");
check('andermans gebeurtenis blijft', Db::value('SELECT 1 FROM player_events WHERE id = ?', [$eventB]) !== null);
$a->post('/gebeurtenissen/wissen');
check('alles gewist', (int) Db::value('SELECT COUNT(*) FROM player_events WHERE user_id = ?', [$a->id]) === 0);

// Zoeken.
check('zoeken op naam', str_contains($a->get('/spelers?naam=elersTwe')->html, 'SpelersTwee') && str_contains($a->text(), '1 speler gevonden'));
check('zoeken op level', !str_contains($a->get('/spelers?naam=Spelers&van=5')->html, '/profiel/SpelersVier') && str_contains($a->html, '/profiel/SpelersTwee'));
check('zoeken op geld', str_contains($a->get('/spelers?naam=Spelers&geld=40.000')->text(), '1 speler gevonden'));
check('procent is geen joker', str_contains($a->get('/spelers?naam=Spel%25Twee')->text(), '0 spelers'));
$a->post('/spelers/bewaren', ['naam' => 'SpelersTwee', 'van' => '5']);
check('bewaarde zoekopdracht', str_contains($a->get('/spelers')->text(), '1 speler gevonden met je bewaarde'));
$a->post('/spelers/vergeten');
check('zoekopdracht gewist', !str_contains($a->get('/spelers')->text(), 'bewaarde zoekopdracht'));
check('online toont de speler', str_contains($a->get('/online')->html, '/profiel/SpelersTwee'));
check('crew staat in de lijst', str_contains($a->get('/crew')->text(), 'SpelersCrew') && !str_contains($a->text(), 'SpelersVier'));
$b->set(['cash' => 900000000]);
check('rijkste bovenaan', preg_match('#<ol>.*?/profiel/([^"]+)"#s', $a->get('/toplijst/geld')->html, $m) === 1 && $m[1] === 'SpelersTwee', $m[1] ?? '');
check('eigenschappen blijven geheim', !str_contains($a->get('/toplijst/kracht')->html, '46,2'));

// Foto opladen.
$dir = sys_get_temp_dir();
$big = imagecreatetruecolor(600, 300);
imagefill($big, 0, 0, imagecolorallocate($big, 200, 30, 30));
imagepng($big, "{$dir}/spelers-foto.png");
file_put_contents("{$dir}/spelers-nep.jpg", '<?php echo "hack";');
file_put_contents("{$dir}/spelers-gif.gif", base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'));
$upload = static function (Client $who, string $file): Client {
    preg_match('/name="_token" value="([^"]+)"/', $who->get('/instellingen')->html, $m);

    return $who->post('/instellingen/foto', ['_token' => $m[1], 'foto' => new CURLFile($file, 'image/jpeg', '../../shell.php')], false);
};
$upload($a, "{$dir}/spelers-foto.png");
$avatar = (string) Db::value('SELECT avatar FROM users WHERE id = ?', [$a->id]);
$path = PUBLIC_ROOT . "/uploads/avatars/{$avatar}";
check('foto opgeladen als webp van 256', preg_match('/^[a-f0-9]{32}\.webp$/', $avatar) === 1 && is_file($path) && getimagesize($path)[0] === 256 && getimagesize($path)['mime'] === 'image/webp', $a->flash());
check('nep-foto geweigerd', str_contains($upload($a, "{$dir}/spelers-nep.jpg")->flash(), 'geen foto'));
check('gif geweigerd', str_contains($upload($a, "{$dir}/spelers-gif.gif")->flash(), 'geen foto'));
check('zonder foto', str_contains($a->post('/instellingen/foto')->flash(), 'Kies eerst'));
$upload($a, "{$dir}/spelers-foto.png");
check('oude foto is gewist', !is_file($path));
check('foto zonder sleutel geweigerd', str_contains($a->post('/instellingen/foto', ['foto' => new CURLFile("{$dir}/spelers-foto.png")], false)->flash(), 'verlopen'));
$a->post('/instellingen/foto/wissen');
check('foto weg', Db::value('SELECT avatar FROM users WHERE id = ?', [$a->id]) === null);
array_map(unlink(...), glob("{$dir}/spelers-*"));

// Instellingen.
$a->post('/instellingen/bio', ['bio' => "Baas van\n<img src=x onerror=alert(1)>"]);
check('tekst op het profiel, veilig', str_contains($b->get($profileA)->html, 'Baas van<br />') && !str_contains($b->html, '<img src=x'));
check('te lange tekst', str_contains($a->post('/instellingen/bio', ['bio' => str_repeat('x', 501)])->flash(), 'te lang'));
$a->post('/instellingen/personage', ['personage' => 'female']);
check('personage veranderd', Db::value('SELECT gender FROM users WHERE id = ?', [$a->id]) === 'female');

Db::run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash('OudWachtwoord1', PASSWORD_DEFAULT), $a->id]);
// Een ander wachtwoord logt uit, dus opnieuw inloggen.
$a->get('/');
$a->post('/inloggen', ['username' => $a->name, 'password' => 'OudWachtwoord1']);
$hash = static fn (): string => Db::value('SELECT password_hash FROM users WHERE id = ?', [$a->id]);
check('fout huidig wachtwoord', str_contains($a->post('/instellingen/wachtwoord', ['wachtwoord' => 'mis', 'nieuw' => 'NieuwWacht2', 'herhaal' => 'NieuwWacht2'])->flash(), 'klopt niet'));
check('te kort wachtwoord', str_contains($a->post('/instellingen/wachtwoord', ['wachtwoord' => 'OudWachtwoord1', 'nieuw' => 'kort', 'herhaal' => 'kort'])->flash(), 'minstens 8'));
check('ongelijke wachtwoorden', str_contains($a->post('/instellingen/wachtwoord', ['wachtwoord' => 'OudWachtwoord1', 'nieuw' => 'NieuwWacht2', 'herhaal' => 'Anders123'])->flash(), 'niet gelijk'));
check('nog niets veranderd', password_verify('OudWachtwoord1', $hash()));
$a->post('/instellingen/wachtwoord', ['wachtwoord' => 'OudWachtwoord1', 'nieuw' => 'NieuwWacht2', 'herhaal' => 'NieuwWacht2']);
check('wachtwoord veranderd', password_verify('NieuwWacht2', $hash()), $a->flash());
check('e-mail zonder wachtwoord', str_contains($a->post('/instellingen/email', ['email' => 'ander@example.test', 'wachtwoord' => 'x'])->flash(), 'klopt niet'));
check('e-mail van een ander', str_contains($a->post('/instellingen/email', ['email' => 'spelerstwee@example.test', 'wachtwoord' => 'NieuwWacht2'])->flash(), 'al een account'));
$a->post('/instellingen/email', ['email' => 'Nieuw.Spelers@example.test', 'wachtwoord' => 'NieuwWacht2']);
check('e-mail veranderd', Db::value('SELECT email FROM users WHERE id = ?', [$a->id]) === 'nieuw.spelers@example.test', $a->flash());
check('naam van een ander', str_contains($a->post('/instellingen/naam', ['naam' => 'spelerstwee', 'wachtwoord' => 'NieuwWacht2'])->flash(), 'bezet'));
check('foute naam', str_contains($a->post('/instellingen/naam', ['naam' => '<b>x</b>', 'wachtwoord' => 'NieuwWacht2'])->flash(), '4 tot 20'));
$a->post('/instellingen/naam', ['naam' => 'SpelersAnders', 'wachtwoord' => 'NieuwWacht2']);
check('naam veranderd', Db::value('SELECT username FROM users WHERE id = ?', [$a->id]) === 'SpelersAnders', $a->flash());
check('oud profiel stuurt door', str_contains($b->get($profileA)->text(), 'SpelersAnders'));
check('meteen nog eens kan niet', str_contains($a->post('/instellingen/naam', ['naam' => 'SpelersEen', 'wachtwoord' => 'NieuwWacht2'])->flash(), 'pas opnieuw'));
check('oude naam blijft bezet', str_contains((new Client())->post('/account-maken', ['new_username' => 'SpelersEen', 'new_email' => 'kaper@example.test', 'new_password' => 'Geheim1234'])->flash(), 'bezet'));

// Uitnodigen.
Db::run("UPDATE users SET last_ip = '10.9.8.7', register_ip = '10.9.8.7' WHERE id = ?", [$b->id]);
Db::run("DELETE FROM referrals WHERE user_ip IN ('127.0.0.1', '::1')");
$before = (int) $b->stat('crystals');
$new = new Client();
$new->get('/?vriend=SpelersTwee');
check('gast ziet wie hem uitnodigt', str_contains($new->flash(), 'SpelersTwee'), $new->flash());
$new->post('/account-maken', ['new_username' => 'SpelersNieuw', 'new_email' => 'spelersnieuw@example.test', 'new_password' => 'Geheim1234', 'new_gender' => 'male']);
check('uitnodiger krijgt kristallen', (int) $b->stat('crystals') === $before + 2, $new->flash());
$newId = (int) Db::value("SELECT id FROM users WHERE username = 'SpelersNieuw'");
$GLOBALS['__test']['players'][] = $newId;
check('uitnodiging bewaard', (int) Db::value('SELECT inviter_id FROM referrals WHERE user_id = ?', [$newId]) === $b->id);
$again = new Client();
$again->get('/?vriend=SpelersTwee');
$again->post('/account-maken', ['new_username' => 'SpelersTweede', 'new_email' => 'spelerstweede@example.test', 'new_password' => 'Geheim1234', 'new_gender' => 'male']);
$GLOBALS['__test']['players'][] = (int) Db::value("SELECT id FROM users WHERE username = 'SpelersTweede'");
check('tweede account vanaf hetzelfde adres levert niets op', (int) $b->stat('crystals') === $before + 2);
Db::run('DELETE FROM referrals WHERE inviter_id = ?', [$b->id]);
$b->get('/uitnodigen');
$same = new Client();
$same->get('/?vriend=SpelersTwee');
$same->post('/account-maken', ['new_username' => 'SpelersZelfdeIp', 'new_email' => 'spelerszelfde@example.test', 'new_password' => 'Geheim1234', 'new_gender' => 'male']);
$GLOBALS['__test']['players'][] = (int) Db::value("SELECT id FROM users WHERE username = 'SpelersZelfdeIp'");
check('zelfde internetadres levert niets op', (int) $b->stat('crystals') === $before + 2);
check('uitnodigen toont de nieuwe speler', str_contains($b->get('/uitnodigen')->text(), 'SpelersZelfdeIp'));

// Wachtwoord vergeten.
Db::run("DELETE FROM password_resets WHERE ip IN ('127.0.0.1', '::1')");
clearstatcache();
$start = is_file($log) ? filesize($log) : 0;
$mails = static function () use ($log, $start): string {
    clearstatcache();
    usleep(200000);

    return is_file($log) ? (string) file_get_contents($log, offset: $start) : '';
};
$g = new Client();
$known = $g->post('/wachtwoord-vergeten', ['email' => 'spelerstwee@example.test'])->flash();
$unknown = $g->post('/wachtwoord-vergeten', ['email' => 'niemand@example.test'])->flash();
check('zelfde antwoord voor bekend en onbekend adres', $known === $unknown && $known !== '', $known);
$text = $mails();
check('een mail, alleen naar het bekende adres', substr_count($text, 'Aan: ') === 1 && str_contains($text, 'Aan: spelerstwee@example.test'));
preg_match('#/wachtwoord-herstellen/([a-f0-9]{64})#', $text, $m);
$token = $m[1] ?? 'x';
check('sleutel staat gehasht in de databank', Db::value('SELECT 1 FROM password_resets WHERE token_hash = ?', [hash('sha256', $token)]) !== null && Db::value('SELECT 1 FROM password_resets WHERE token_hash = ?', [$token]) === null);
check('link openen toont het formulier', str_contains($g->get("/wachtwoord-herstellen/{$token}")->text(), 'SpelersTwee'));
check('link openen verbruikt niets', str_contains($g->get("/wachtwoord-herstellen/{$token}")->text(), 'SpelersTwee'));
check('kort wachtwoord geweigerd', str_contains($g->post("/wachtwoord-herstellen/{$token}", ['nieuw' => 'kort', 'herhaal' => 'kort'])->flash(), 'minstens 8'));
$g->post("/wachtwoord-herstellen/{$token}", ['nieuw' => 'HersteldWacht3', 'herhaal' => 'HersteldWacht3']);
check('wachtwoord hersteld', password_verify('HersteldWacht3', Db::value('SELECT password_hash FROM users WHERE id = ?', [$b->id])), $g->flash());
check('link werkt maar een keer', str_contains($g->get("/wachtwoord-herstellen/{$token}")->text(), 'werkt niet meer'));
$g->post("/wachtwoord-herstellen/{$token}", ['nieuw' => 'Kaping12345', 'herhaal' => 'Kaping12345']);
check('gebruikte link verandert niets', password_verify('HersteldWacht3', Db::value('SELECT password_hash FROM users WHERE id = ?', [$b->id])));
check('onzin-sleutel', str_contains($g->get('/wachtwoord-herstellen/onzin')->text(), 'werkt niet meer'));
$g->post('/wachtwoord-vergeten', ['email' => 'spelerstwee@example.test']);
preg_match_all('#/wachtwoord-herstellen/([a-f0-9]{64})#', $mails(), $m);
Db::run('UPDATE password_resets SET expires_at = NOW() - INTERVAL 1 MINUTE WHERE user_id = ?', [$b->id]);
check('verlopen link werkt niet', str_contains($g->get('/wachtwoord-herstellen/' . end($m[1]))->text(), 'werkt niet meer'));
foreach (range(1, 5) as $i) {
    $g->post('/wachtwoord-vergeten', ['email' => "gok{$i}@example.test"]);
}
check('te veel aanvragen geremd', str_contains($g->flash(), 'Te veel'));
check('fout adres', str_contains((new Client())->post('/wachtwoord-vergeten', ['email' => 'geen-mail'])->flash(), 'klopt niet'));
Db::run("DELETE FROM password_resets WHERE ip IN ('127.0.0.1', '::1')");

// Kleine bouwstenen.
check('stuurtekens weg', PlainText::clean("a\u{202E}b\0c\r\n\n\n\nd") === "abc\n\nd");
check('leesteken hoort niet bij de link', str_contains(PlainText::html('Zie https://x.be/a.'), '>https://x.be/a</a>.'));
check('mailkop niet te vervalsen', Mailer::send("a@example.test\r\nBcc: b@example.test", "Kop\nBcc: x", 'proef') && !str_contains(substr($mails(), -200), "\nBcc"));

// Het logboek van de mails blijft zoals het was.
file_put_contents($log, $size > 0 ? (string) file_get_contents($log, length: $size) : '');
