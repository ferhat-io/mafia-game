<?php

/**
 * Bendes: oprichten, solliciteren, kas, wapenkamer, misdaad, oorlog en leiding.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

require __DIR__ . '/lib.php';

use App\Core\{Db, Hooks};
use App\Game\{Gang, GangCrime, GangMembers, Inventory};

Db::run("DELETE FROM gangs WHERE name LIKE 'Bendetest%'");
register_shutdown_function(static fn () => Db::run("DELETE FROM gangs WHERE name LIKE 'Bendetest%'"));

$gang = static fn (string $column, int $id): mixed => Db::value("SELECT {$column} FROM gangs WHERE id = ?", [$id]);
$events = static fn (Client $c): string => implode(' | ', array_column(Db::all('SELECT message FROM player_events WHERE user_id = ?', [$c->id]), 'message'));
$says = static fn (string $label, Client $c, string $needle) => check($label, str_contains($c->flash(), $needle), $c->flash());

$a = player('BendesEen', ['cash' => 4999]);
$b = player('BendesTwee', ['cash' => 20000, 'crystals' => 10]);
$c = player('BendesDrie', ['cash' => 50000]);
$d = player('BendesVier', ['cash' => 50000]);

// Zonder bende.
foreach (['/bende', '/bendes', '/bendes?zoek=xyz%25', '/bendes/oorlogen'] as $path) {
    check("{$path} laadt", $a->get($path)->status === 200);
}
foreach (['leden', 'kas', 'wapens', 'misdaad', 'oorlog', 'leiding'] as $tab) {
    check("/bende/{$tab} zonder bende stuurt door", str_contains($a->get("/bende/{$tab}")->flash(), 'niet in een bende'));
}
check('onbekende bende geeft 404', $a->get('/bende/999999')->status === 404);
check('rare bende geeft 404', $a->get('/bende/abc')->status === 404);

// Oprichten.
$new = ['name' => 'Bendetest Een', 'tag' => 'bte', 'description' => 'Wij <b>eerst</b>.'];
$says('te weinig geld', $a->post('/bende/oprichten', $new), 'kost $5.000');
check('niets betaald', (int) $a->stat('cash') === 4999 && $a->stat('gang_id') === null);
$a->set(['cash' => 9000]);
$says('rare naam', $a->post('/bende/oprichten', ['name' => '1<script>'] + $new), 'Kies een naam');
$says('te lang teken', $a->post('/bende/oprichten', ['tag' => 'ABCD'] + $new), 'hoogstens 3');
check('ingevulde naam blijft staan', str_contains($a->html, 'value="Bendetest Een"'));
$says('opgericht', $a->post('/bende/oprichten', $new), 'opgericht');
$one = (int) $a->stat('gang_id');
check('betaald', (int) $a->stat('cash') === 4000);
check('leider en respect', (int) $gang('leader_id', $one) === $a->id && (int) $gang('respect', $one) === 100 && (int) $gang('capacity', $one) === 5 && $gang('tag', $one) === 'BTE');
$says('geen tweede bende', $a->post('/bende/oprichten', ['name' => 'Bendetest Twee'] + $new), 'al in een bende');
$says('naam bestaat al', $b->post('/bende/oprichten', ['name' => 'bendetest  een'] + $new), 'al een bende');
foreach (['', '/leden', '/kas', '/wapens', '/misdaad', '/oorlog', '/leiding', "/{$one}"] as $tab) {
    check("/bende{$tab} laadt", $a->get("/bende{$tab}")->status === 200 && str_contains($a->text(), 'Bendetest Een'));
}
check('opmaak van spelers is veilig', !str_contains($a->get("/bende/{$one}")->html, '<b>eerst</b>'));

// Solliciteren.
check('profiel voor een buitenstaander', str_contains($b->get("/bende/{$one}")->html, "/bende/{$one}/solliciteren"));
$says('gesolliciteerd', $b->post("/bende/{$one}/solliciteren", ['motivation' => 'Ik ben <i>sterk</i>.']), 'ligt bij de leiding');
$says('dubbel solliciteren', $b->post("/bende/{$one}/solliciteren", []), 'al gesolliciteerd');
check('leider krijgt bericht', str_contains($events($a), 'BendesTwee heeft gesolliciteerd'));
check('overzicht telt sollicitaties', str_contains($a->get('/bende')->text(), '1 speler wil bij de bende'));
$app = (int) Db::value('SELECT id FROM gang_applications WHERE user_id = ?', [$b->id]);
$says('andermans sollicitatie intrekken', $c->post("/bende/sollicitatie/{$app}/intrekken"), 'bestaat niet meer');
$says('buitenstaander neemt niet aan', $c->post("/bende/leiding/sollicitatie/{$app}/aannemen"), 'niet in een bende');
$says('ingetrokken', $b->post("/bende/sollicitatie/{$app}/intrekken"), 'ingetrokken');
$b->post("/bende/{$one}/solliciteren", ['motivation' => 'Nog eens']);
$app = (int) Db::value('SELECT id FROM gang_applications WHERE user_id = ?', [$b->id]);
Db::run('UPDATE gangs SET capacity = 1 WHERE id = ?', [$one]);
$says('volle bende', $a->post("/bende/leiding/sollicitatie/{$app}/aannemen"), 'zit vol');
Db::run('UPDATE gangs SET capacity = 5 WHERE id = ?', [$one]);
$says('aangenomen', $a->post("/bende/leiding/sollicitatie/{$app}/aannemen"), 'nu lid');
check('lid is lid', (int) $b->stat('gang_id') === $one && $b->stat('gang_joined_at') !== null);
check('nieuw lid krijgt bericht', str_contains($events($b), 'aangenomen'));
$says('sollicitatie is op', $a->post("/bende/leiding/sollicitatie/{$app}/aannemen"), 'bestaat niet meer');
$says('lid kan niet nog eens solliciteren', $b->post("/bende/{$one}/solliciteren"), 'al in een bende');

// Tweede bende, en hoogstens drie sollicitaties.
$c->post('/bende/oprichten', ['name' => 'Bendetest Twee', 'tag' => '', 'description' => '']);
$two = (int) $c->stat('gang_id');
check('tweede bende', $two > 0 && $two !== $one, $c->flash());
$d->post("/bende/{$one}/solliciteren");
$d->post("/bende/{$two}/solliciteren");
foreach ([3, 4] as $n) {
    $extra = Db::insert('INSERT INTO gangs (name, created_at) VALUES (?, NOW())', ["Bendetest {$n}"]);
    $d->post("/bende/{$extra}/solliciteren");
}
$says('niet meer dan drie sollicitaties', $d, 'maar 3');
$app = (int) Db::value('SELECT id FROM gang_applications WHERE user_id = ? AND gang_id = ?', [$d->id, $two]);
$says('sollicitatie van een andere bende', $a->post("/bende/leiding/sollicitatie/{$app}/aannemen"), 'bestaat niet meer');
$says('geweigerd', $c->post("/bende/leiding/sollicitatie/{$app}/weigeren"), 'geweigerd');
check('weigering gemeld', str_contains($events($d), 'geweigerd'));
check('eigen sollicitaties staan op de pagina', str_contains($d->get('/bende')->text(), 'Jouw sollicitaties') && $d->get("/bende/{$one}")->status === 200);

// Kas.
$says('niets gestort', $b->post('/bende/kas/storten', ['cash' => '', 'crystals' => '']), 'Vul een bedrag');
$says('negatief gestort', $b->post('/bende/kas/storten', ['cash' => '-500', 'crystals' => '-3']), 'Vul een bedrag');
$says('te veel gestort', $b->post('/bende/kas/storten', ['cash' => '999999']), 'maar $20.000');
$says('te veel kristallen', $b->post('/bende/kas/storten', ['cash' => '100', 'crystals' => '11']), 'maar 10 kristallen');
check('mislukt storten kost niets', (int) $b->stat('cash') === 20000);
$says('gestort', $b->post('/bende/kas/storten', ['cash' => '15.000', 'crystals' => '4']), '$15.000 en 4 kristallen');
check('kas klopt', (int) $gang('cash', $one) === 15000 && (int) $gang('crystals', $one) === 4 && (int) $b->stat('cash') === 5000 && (int) $b->stat('crystals') === 6);
$says('lid betaalt niet uit', $b->post('/bende/kas/uitbetalen', ['member' => $b->id, 'cash' => 100]), 'recht niet');
$says('lid verdeelt niet', $b->post('/bende/kas/verdelen', ['cash' => 100]), 'recht niet');
$says('niet aan een vreemde', $a->post('/bende/kas/uitbetalen', ['member' => $c->id, 'cash' => 100]), 'lid van je bende');
$says('niet aan niemand', $a->post('/bende/kas/uitbetalen', ['member' => 'x', 'cash' => 100]), 'lid van je bende');
$says('niet meer dan de kas', $a->post('/bende/kas/uitbetalen', ['member' => $b->id, 'cash' => 15001]), 'meer dan er in de kas zit');
$says('uitbetaald', $a->post('/bende/kas/uitbetalen', ['member' => $b->id, 'cash' => 1000, 'crystals' => 1]), 'kreeg $1.000 en 1 kristal');
check('uitbetaling klopt', (int) $gang('cash', $one) === 14000 && (int) $b->stat('cash') === 6000 && (int) $b->stat('crystals') === 7);
$says('verdelen te veel', $a->post('/bende/kas/verdelen', ['cash' => 7001]), 'meer dan');
$says('verdeeld', $a->post('/bende/kas/verdelen', ['cash' => 2000]), 'Elk lid kreeg $2.000');
check('verdeling klopt', (int) $gang('cash', $one) === 10000 && (int) $a->stat('cash') === 6000 && (int) $b->stat('cash') === 8000);

// Rollen en rechten.
$says('lid geeft geen rollen', $b->post("/bende/leiding/lid/{$b->id}", ['role' => 'underboss']), 'alleen de leider');
$says('recht gegeven', $a->post("/bende/leiding/lid/{$b->id}", ['role' => 'member', 'rights' => ['vault', 'onzin', 'vault']]), '1 recht');
check('lid met recht betaalt uit', str_contains($b->post('/bende/kas/uitbetalen', ['member' => $b->id, 'cash' => 500])->flash(), 'Je nam $500'));
$says('ander recht nog niet', $b->post('/bende/misdaad', ['crime' => 1]), 'recht niet');
$says('rol voor een vreemde', $a->post("/bende/leiding/lid/{$c->id}", ['role' => 'underboss']), 'niet in je bende');
$says('onderbaas', $a->post("/bende/leiding/lid/{$b->id}", ['role' => 'underboss']), 'onderbaas');
check('onderbaas staat er', (int) $gang('underboss_id', $one) === $b->id && $b->get('/bende/leiding')->status === 200);
$says('onderbaas heft niet op', $b->post('/bende/leiding/opheffen'), 'alleen de leider');
$says('onderbaas draagt niet over', $b->post('/bende/leiding/overdragen', ['member' => $b->id]), 'alleen de leider');
$says('onderbaas niet te verwijderen', $a->post("/bende/leden/{$b->id}/verwijderen"), 'rol af');
$says('leider niet te verwijderen', $b->post("/bende/leden/{$a->id}/verwijderen"), 'leider kan je niet');
$says('vreemde niet te verwijderen', $a->post("/bende/leden/{$c->id}/verwijderen"), 'niet in je bende');
$says('leider kan niet weg', $a->post('/bende/verlaten'), 'Draag eerst');

// Teksten, naam, plaatsen en bericht.
$says('teksten', $b->post('/bende/leiding/teksten', ['announcement' => 'Vanavond om 8 uur.', 'description' => 'Omschrijving hier']), 'bewaard');
check('mededeling zichtbaar voor leden', str_contains($a->get('/bende')->text(), 'Vanavond om 8 uur.'));
check('mededeling niet openbaar', !str_contains($c->get("/bende/{$one}")->text(), 'Vanavond') && str_contains($c->text(), 'Omschrijving hier'));
$says('vreemde wijzigt niets', $d->post('/bende/leiding/teksten', ['announcement' => 'x']), 'niet in een bende');
$says('naam bezet', $a->post('/bende/leiding/naam', ['name' => 'Bendetest Twee', 'tag' => 'X']), 'al een bende');
$says('naam veranderd', $a->post('/bende/leiding/naam', ['name' => 'Bendetest Nieuw', 'tag' => 'new']), 'heet nu Bendetest Nieuw');
$says('nul plaatsen', $a->post('/bende/leiding/plaatsen', ['slots' => '-2']), 'Kies hoeveel');
$says('te dure plaatsen', $a->post('/bende/leiding/plaatsen', ['slots' => '5']), 'In de kas zit');
$says('te veel plaatsen', $a->post('/bende/leiding/plaatsen', ['slots' => '999999999']), 'hoogstens');
$says('plaats gekocht', $a->post('/bende/leiding/plaatsen', ['slots' => '1']), 'plaats voor 6');
check('plaats betaald uit de kas', (int) $gang('cash', $one) === 4500 && (int) $gang('capacity', $one) === 6);
$says('bericht aan iedereen', $a->post('/bende/leiding/bericht', ['message' => 'Kom naar de haven']), 'alle 2 leden');
check('bericht aangekomen', str_contains($events($b), 'Kom naar de haven'));
$says('leeg bericht', $a->post('/bende/leiding/bericht', ['message' => '  ']), 'Schrijf eerst');

// Prikbord.
$says('opgehangen', $b->post('/bende/prikbord', ['body' => "Hallo <script>alert(1)</script>\n[b]allemaal[/b]"]), 'prikbord');
check('prikbord veilig', !str_contains($a->get('/bende')->html, '<script>alert') && str_contains($a->text(), 'allemaal'));
$post = (int) Db::value('SELECT id FROM gang_posts WHERE user_id = ?', [$b->id]);
$says('vreemde wist niet', $c->post("/bende/prikbord/{$post}/wissen"), 'bestaat niet meer');
$says('eigen bericht aanpassen', $b->post("/bende/prikbord/{$post}", ['body' => 'Aangepast']), 'aangepast');
$a->post('/bende/prikbord', ['body' => 'Van de leider']);
$leader = (int) Db::value('SELECT id FROM gang_posts WHERE user_id = ?', [$a->id]);
$a->post("/bende/leiding/lid/{$b->id}", ['role' => 'member']);
$says('gewoon lid wist andermans bericht niet', $b->post("/bende/prikbord/{$leader}/wissen"), 'eigen berichten');
$says('leider wist alles', $a->post("/bende/prikbord/{$post}/wissen"), 'weg');
$b->set(['forum_ban_until' => date('Y-m-d H:i:s', time() + 3600)]);
$says('met een verbod niet schrijven', $b->post('/bende/prikbord', ['body' => 'Toch']), 'geen berichten');
$b->set(['forum_ban_until' => null]);

// Wapenkamer.
$katana = (int) Db::value("SELECT id FROM items WHERE name = 'Dolk'");
Inventory::add($a->id, $katana, 2);
$says('niet meer geven dan je hebt', $a->post('/bende/wapens/geven', ['item' => $katana, 'quantity' => 3]), 'heb je niet');
$says('onzin geven', $a->post('/bende/wapens/geven', ['item' => 0, 'quantity' => -1]), 'Kies wat');
$says('gegeven', $a->post('/bende/wapens/geven', ['item' => $katana, 'quantity' => 2]), 'wapenkamer');
check('wapenkamer laadt met voorraad', str_contains($a->get('/bende/wapens')->text(), '2 op voorraad'));
$says('lid leent niet uit', $b->post('/bende/wapens/uitlenen', ['item' => $katana, 'member' => $b->id]), 'recht niet');
$says('niet aan een vreemde lenen', $a->post('/bende/wapens/uitlenen', ['item' => $katana, 'member' => $c->id]), 'lid van je bende');
$says('geleend', $a->post('/bende/wapens/uitlenen', ['item' => $katana, 'member' => $b->id]), 'leent nu');
check('ligt in de inventaris', Inventory::quantity($b->id, $katana) === 1);
$says('geleend niet weggeven', $b->post('/bende/wapens/geven', ['item' => $katana, 'quantity' => 1]), 'Geef dat eerst terug');
check('wapens laden voor het lid', str_contains($b->get('/bende/wapens')->text(), 'Jij leent dit'));
$says('teruggegeven', $b->post('/bende/wapens/teruggeven', ['item' => $katana]), 'weer in de wapenkamer');
check('alles terug', Inventory::quantity($b->id, $katana) === 0 && (int) Db::value('SELECT quantity FROM gang_items WHERE gang_id = ? AND item_id = ?', [$one, $katana]) === 2);
$says('niets te geven', $b->post('/bende/wapens/teruggeven', ['item' => $katana]), 'leent geen');
// Gedragen wapen gaat ook terug.
$a->post('/bende/wapens/uitlenen', ['item' => $katana, 'member' => $b->id]);
Db::run('DELETE FROM inventory WHERE user_id = ? AND item_id = ?', [$b->id, $katana]);
$b->set(['weapon_id' => $katana]);
$says('lid neemt niet terug', $b->post('/bende/wapens/terugnemen', ['item' => $katana, 'member' => $b->id]), 'recht niet');
$says('teruggenomen van het lijf', $a->post('/bende/wapens/terugnemen', ['item' => $katana, 'member' => $b->id]), 'weer in de wapenkamer');
check('wapen is uit de hand', $b->stat('weapon_id') === null);
// Verloren voorwerp: vergoeden bij het vertrek.
$a->post('/bende/wapens/uitlenen', ['item' => $katana, 'member' => $b->id]);
Db::run('DELETE FROM inventory WHERE user_id = ? AND item_id = ?', [$b->id, $katana]);
$says('niets meer om terug te nemen', $a->post('/bende/wapens/terugnemen', ['item' => $katana, 'member' => $b->id]), 'niet meer');
$b->set(['cash' => 50]);
$says('vertrek zonder vergoeding', $b->post('/bende/verlaten'), 'Vergoeden kost $200');
$b->set(['cash' => 1000]);
$vault = (int) $gang('cash', $one);
$says('vertrek met vergoeding', $b->post('/bende/verlaten'), 'betaalde je $200');
check('vergoeding in de kas', (int) $b->stat('cash') === 800 && (int) $gang('cash', $one) === $vault + 200 && $b->stat('gang_id') === null);
check('lening is weg', (int) Db::value('SELECT COUNT(*) FROM gang_loans WHERE gang_id = ?', [$one]) === 0);

// Verwijderen met een geleend voorwerp.
$join = static function (Client $who, Client $leader, int $gangId): void {
    $who->post("/bende/{$gangId}/solliciteren");
    $leader->post('/bende/leiding/sollicitatie/' . Db::value('SELECT id FROM gang_applications WHERE user_id = ? AND gang_id = ?', [$who->id, $gangId]) . '/aannemen');
};
$join($b, $a, $one);
$a->post('/bende/wapens/uitlenen', ['item' => $katana, 'member' => $b->id]);
$says('verwijderd', $a->post("/bende/leden/{$b->id}/verwijderen"), 'niet meer in de bende');
check('geleend voorwerp terug', Inventory::quantity($b->id, $katana) === 0 && (int) Db::value('SELECT quantity FROM gang_items WHERE gang_id = ? AND item_id = ?', [$one, $katana]) === 1);
check('verwijderd lid krijgt bericht', str_contains($events($b), 'uit Bendetest Nieuw gezet'));
$says('weg is weg', $b->post('/bende/kas/storten', ['cash' => 1]), 'niet in een bende');

// Misdaad.
$crimes = GangCrime::all();
check('zeven misdaden, oplopend', count($crimes) === 7 && $crimes[0]->members < $crimes[6]->members && $crimes[0]->cashMax < $crimes[6]->cashMin);
$says('te weinig leden', $a->post('/bende/misdaad', ['crime' => $crimes[0]->id]), 'nog 1 lid nodig');
$says('onbekende misdaad', $a->post('/bende/misdaad', ['crime' => 9999]), 'Kies eerst');
$join($b, $a, $one);
$says('gestart', $a->post('/bende/misdaad', ['crime' => $crimes[0]->id]), 'Over 24 uur');
$says('niet dubbel', $a->post('/bende/misdaad', ['crime' => $crimes[0]->id]), 'al een klus');
check('leden weten het', str_contains($events($b), 'bereidt een misdaad voor') && str_contains($b->get('/bende/misdaad')->text(), 'Blijf met minstens 2 leden'));
$says('lid blaast niet af', $b->post('/bende/misdaad/afblazen'), 'recht niet');
$says('afgeblazen', $a->post('/bende/misdaad/afblazen'), 'gaat niet door');
$says('niets af te blazen', $a->post('/bende/misdaad/afblazen'), 'geen misdaad');
GangCrime::settle();
$done = ['success' => 0, 'failed' => 0];
for ($i = 0; $i < 12; $i++) {
    $before = (int) $gang('cash', $one);
    $a->post('/bende/misdaad', ['crime' => $crimes[0]->id]);
    if ($i === 0) {
        GangCrime::settle();
        check('niet te vroeg', Db::value("SELECT COUNT(*) FROM gang_jobs WHERE gang_id = ? AND outcome = 'busy'", [$one]) == 1);
    }
    Db::run("UPDATE gang_jobs SET ready_at = NOW() - INTERVAL 1 SECOND WHERE gang_id = ? AND outcome = 'busy'", [$one]);
    $i % 2 === 0 ? (require ROOT . '/app/cron/bendes.php')['bendes.misdaden'][1]() : $b->get('/bende/misdaad');
    $job = Db::row('SELECT * FROM gang_jobs WHERE gang_id = ? ORDER BY id DESC LIMIT 1', [$one]);
    $done[$job['outcome']]++;
    $gain = (int) $gang('cash', $one) - $before;
    check('buit klopt', $job['outcome'] === 'success' ? $gain === (int) $job['cash'] && $gain >= 5000 && $gain <= 12000 : $gain === 0, "{$job['outcome']} {$gain}");
}
check('soms gelukt, soms mislukt', $done['success'] > 0 && $done['failed'] > 0, json_encode($done));
check('verslag laadt', $b->get("/bende/misdaad/{$job['id']}")->status === 200 && str_contains($b->text(), 'In de kas'));
check('verslag alleen voor eigen leden', !str_contains($c->get("/bende/misdaad/{$job['id']}")->text(), 'Uitgevoerd'));
// Te weinig leden op het moment zelf.
$a->post('/bende/misdaad', ['crime' => $crimes[0]->id]);
$b->post('/bende/verlaten');
Db::run("UPDATE gang_jobs SET ready_at = NOW() - INTERVAL 1 SECOND WHERE gang_id = ? AND outcome = 'busy'", [$one]);
GangCrime::settle();
check('zonder genoeg leden mislukt het', str_contains((string) Db::value('SELECT report FROM gang_jobs WHERE gang_id = ? ORDER BY id DESC LIMIT 1', [$one]), 'nog maar 1 van de 2'));
$join($b, $a, $one);

// Oorlog.
$says('niet tegen jezelf', $a->post('/bende/oorlog', ['gang' => $one]), 'eigen bende');
$says('niet tegen niets', $a->post('/bende/oorlog', ['gang' => 0]), 'bestaat niet');
$says('lid verklaart niet', $b->post('/bende/oorlog', ['gang' => $two]), 'recht niet');
check('knop op het profiel', str_contains($a->get("/bende/{$two}")->html, "/bende/oorlog?tegen={$two}") && $a->get("/bende/oorlog?tegen={$two}")->status === 200);
$says('oorlog verklaard', $a->post('/bende/oorlog', ['gang' => $two]), 'oorlog verklaard');
$says('niet dubbel', $c->post('/bende/oorlog', ['gang' => $one]), 'al in oorlog');
check('tegenstander weet het', str_contains($events($c), 'de oorlog verklaard'));
check('oorlog staat in de lijst', str_contains($d->get('/bendes/oorlogen')->text(), 'Bendetest Nieuw'));
Hooks::fire('fight.won', $a->id, $c->id);
check('twee respect verschoven', (int) $gang('respect', $one) === 102 && (int) $gang('respect', $two) === 98);
Hooks::fire('fight.won', $c->id, $b->id);
check('en terug', (int) $gang('respect', $one) === 100 && (int) $gang('respect', $two) === 100);
Hooks::fire('fight.won', $a->id, $b->id);
Hooks::fire('fight.won', $a->id, $d->id);
Hooks::fire('fight.won', $d->id, $d->id);
check('eigen lid of vreemde telt niet', (int) $gang('respect', $one) === 100);
check('gevechten staan op de pagina', str_contains($a->get('/bende/oorlog')->text(), 'versloeg') && $c->get('/bende/oorlog')->status === 200 && $a->get("/bende/{$two}")->status === 200);
$war = (int) Db::value('SELECT id FROM gang_wars WHERE attacker_id = ?', [$one]);
$says('vreemde geeft zich niet over', $d->post("/bende/oorlog/{$war}/overgeven", ['message' => 'x']), 'voorbij');
$says('niets te aanvaarden', $a->post("/bende/oorlog/{$war}/aanvaarden"), 'geen overgave');
$says('overgave aangeboden', $c->post("/bende/oorlog/{$war}/overgeven", ['message' => 'Genoeg <b>gevochten</b>']), 'ligt bij de leiding');
$says('niet twee keer', $c->post("/bende/oorlog/{$war}/overgeven", ['message' => 'x']), 'al aangeboden');
$says('eigen overgave niet aanvaarden', $c->post("/bende/oorlog/{$war}/aanvaarden"), 'geen overgave');
check('overgave zichtbaar', str_contains($a->get('/bende/oorlog')->text(), 'Genoeg <b>gevochten</b>'));
$says('lid aanvaardt niet', $b->post("/bende/oorlog/{$war}/aanvaarden"), 'recht niet');
$says('geweigerd', $a->post("/bende/oorlog/{$war}/weigeren"), 'gaat door');
$c->post("/bende/oorlog/{$war}/overgeven");
$says('ingetrokken', $c->post("/bende/oorlog/{$war}/intrekken"), 'ingetrokken');
$c->post("/bende/oorlog/{$war}/overgeven");
$says('aanvaard', $a->post("/bende/oorlog/{$war}/aanvaarden"), 'gewonnen');
check('oorlog voorbij', Db::value('SELECT id FROM gang_wars WHERE id = ?', [$war]) === null && str_contains($events($c), 'is voorbij'));
Hooks::fire('fight.won', $a->id, $c->id);
check('na de vrede geen respect', (int) $gang('respect', $one) === 100);

// Uiteenvallen bij 0 respect.
$join($d, $c, $two);
$a->post('/bende/oorlog', ['gang' => $two]);
Db::run('UPDATE gangs SET respect = 1, cash = 500 WHERE id = ?', [$two]);
Hooks::fire('fight.won', $b->id, $d->id);
check('bende uiteengevallen', Gang::find($two) === null && $c->stat('gang_id') === null && $d->stat('gang_id') === null);
check('niet meer respect dan er was', (int) $gang('respect', $one) === 101);
check('oorlog weg en iedereen weet het', (int) Db::value('SELECT COUNT(*) FROM gang_wars WHERE attacker_id = ?', [$one]) === 0 && str_contains($events($d), 'uiteengevallen') && str_contains($events($b), 'oorlog gewonnen'));

// Leiding overdragen, opheffen en herstellen.
$says('niet aan een vreemde', $a->post('/bende/leiding/overdragen', ['member' => $c->id]), 'niet in je bende');
$says('niet aan jezelf', $a->post('/bende/leiding/overdragen', ['member' => $a->id]), 'al de leider');
$says('overgedragen', $a->post('/bende/leiding/overdragen', ['member' => $b->id]), 'nu de leider');
check('nieuwe leider', (int) $gang('leader_id', $one) === $b->id && str_contains($events($b), 'nu de leider'));
$says('oude leider mag niets meer', $a->post('/bende/kas/uitbetalen', ['member' => $a->id, 'cash' => 1]), 'recht niet');
Db::run('UPDATE gangs SET leader_id = NULL WHERE id = ?', [$one]);
GangMembers::repair();
check('bende zonder leider krijgt er een', in_array((int) $gang('leader_id', $one), [$a->id, $b->id], true));
$head = (int) $gang('leader_id', $one) === $a->id ? $a : $b;
$tail = $head === $a ? $b : $a;
Db::run('UPDATE gangs SET cash = 1001, crystals = 3 WHERE id = ?', [$one]);
$a->set(['cash' => 0, 'crystals' => 0]);
$b->set(['cash' => 0, 'crystals' => 0]);
$says('lid heft niet op', $tail->post('/bende/leiding/opheffen'), 'alleen de leider');
$says('opgeheven', $head->post('/bende/leiding/opheffen'), 'is opgeheven');
check('kas verdeeld', (int) $head->stat('cash') === 501 && (int) $tail->stat('cash') === 500 && (int) $head->stat('crystals') === 2 && (int) $tail->stat('crystals') === 1);
check('wapenkamer voor de leider', Inventory::quantity($head->id, $katana) === 1);
check('iedereen los', $a->stat('gang_id') === null && $b->stat('gang_id') === null && Gang::find($one) === null);

// Laatste lid vertrekt.
$d->set(['cash' => 6000]);
$d->post('/bende/oprichten', ['name' => 'Bendetest Laatste', 'tag' => '', 'description' => '']);
$last = (int) $d->stat('gang_id');
$says('laatste lid heft op', $d->post('/bende/verlaten'), 'opgeheven');
check('lege bende is weg', Gang::find($last) === null && $d->stat('gang_id') === null);
Db::run("INSERT INTO gangs (name, created_at) VALUES ('Bendetest Leeg', NOW())");
GangMembers::repair();
check('lege bende opgeruimd', Db::value("SELECT COUNT(*) FROM gangs WHERE name = 'Bendetest Leeg'") == 0);

// Twee keer tegelijk klikken: de kas gaat nooit onder nul en niemand krijgt dubbel.
$a->set(['cash' => 5000]);
$a->post('/bende/oprichten', ['name' => 'Bendetest Race', 'tag' => '', 'description' => '']);
$race = (int) $a->stat('gang_id');
Db::run('UPDATE gangs SET cash = 1000 WHERE id = ?', [$race]);
$parallel = static function (array $codes): string {
    $boot = 'require ' . var_export(ROOT . '/app/bootstrap.php', true) . '; use App\Game\{Player, GangVault, GangMembers}; $_SESSION = []; ';
    $procs = array_map(static fn (string $code) => popen(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($boot . "try { echo {$code}, \"\\n\"; } catch (App\\Game\\GangRefusal \$e) { echo 'NEE ', \$e->getMessage(), \"\\n\"; } catch (Throwable \$e) { echo 'KAPOT ', \$e->getMessage(), \"\\n\"; }") . ' 2>&1', 'r'), $codes);

    return implode('', array_map(stream_get_contents(...), $procs));
};
$out = $parallel(array_fill(0, 6, "GangVault::payOut(Player::load({$a->id}), {$a->id}, 700, 0)"));
check('zes keer tegelijk betaalt een keer', (int) $a->stat('cash') === 700 && (int) $gang('cash', $race) === 300, $out);

// Alles door elkaar: geen botsing, en het geld blijft kloppen.
foreach ([$b, $c, $d] as $who) {
    $who->set(['cash' => 1000]);
    $join($who, $a, $race);
}
Db::run('UPDATE gangs SET cash = 10000 WHERE id = ?', [$race]);
$a->set(['cash' => 0]);
$mix = [];
foreach ([$a, $b, $c, $d] as $who) {
    array_push($mix, "GangVault::donate(Player::load({$who->id}), 100, 0)", "GangVault::share(Player::load({$a->id}), 10, 0)", "GangVault::payOut(Player::load({$a->id}), {$who->id}, 50, 0)");
}
$out = $parallel([...$mix, ...$mix]);
$sum = (int) $gang('cash', $race) + array_sum(array_map(static fn (Client $x): int => (int) $x->stat('cash'), [$a, $b, $c, $d]));
check('door elkaar storten en uitbetalen klopt', $sum === 13000 && !str_contains($out, 'KAPOT'), "{$sum} {$out}");
$out = $parallel(["GangMembers::leave(Player::load({$b->id}))", "GangMembers::kick(Player::load({$a->id}), {$b->id})", "GangVault::share(Player::load({$a->id}), 1, 0)", "GangMembers::leave(Player::load({$c->id}))"]);
check('tegelijk vertrekken en verwijderen', $b->stat('gang_id') === null && $c->stat('gang_id') === null && !str_contains($out, 'KAPOT'), $out);
$out = $parallel([...array_fill(0, 3, "GangMembers::disband(Player::load({$a->id}))"), "GangVault::donate(Player::load({$d->id}), 10, 0)"]);
$sum = array_sum(array_map(static fn (Client $x): int => (int) $x->stat('cash'), [$a, $b, $c, $d]));
check('tegelijk opheffen verdeelt een keer', Gang::find($race) === null && $sum === 13000 && !str_contains($out, 'KAPOT'), "{$sum} {$out}");
