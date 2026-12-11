<?php

/**
 * De onderdelen samen: een speler koopt, vecht, voert oorlog, woont, reist en betaalt.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

require __DIR__ . '/lib.php';

use App\Core\Db;
use App\Game\{Inventory, Item};

$item = static fn (string $name): Item => array_find(Item::all(), static fn (Item $i): bool => $i->name === $name);
$field = static function (Client $c, string $name): string {
    preg_match('/name="' . $name . '" value="([^"]+)"/', $c->html, $m);

    return $m[1] ?? '';
};

$a = player('SamenEen', ['cash' => 900000, 'level' => 12, 'energy' => 40, 'energy_max' => 40, 'strength' => 600, 'agility' => 600, 'guard_skill' => 600]);
$b = player('SamenTwee', ['cash' => 50000, 'level' => 10, 'energy' => 40, 'energy_max' => 40]);
Db::run('UPDATE users SET created_at = NOW() - INTERVAL 3 DAY WHERE id IN (?, ?)', [$a->id, $b->id]);

// Winkel, inventaris en wapen.
$gun = $item('Pistool');
$shop = (int) Db::value('SELECT s.id FROM shops s JOIN shop_items si ON si.shop_id = s.id WHERE s.city_id = 1 AND si.item_id = ?', [$gun->id]);
check('zonder wapen geen gevecht', str_contains($a->get('/aanvallen/SamenTwee')->text(), 'Draag eerst een wapen'));
$a->post("/winkel/{$shop}", ['item' => $gun->id, 'quantity' => 1]);
check('pistool gekocht', Inventory::quantity($a->id, $gun->id) === 1, $a->flash());
preg_match_all('/name="slot" value="([^"]+)"/', $a->get('/inventaris')->html, $m);
$a->post('/inventaris/aandoen', ['item' => $gun->id, 'slot' => $m[1][0] ?? 'wapen1']);
check('pistool in de hand', (int) $a->stat('weapon_id') === $gun->id, $a->flash());

// Twee bendes in oorlog.
Db::run("DELETE FROM gangs WHERE name IN ('Samenbende', 'Andersbende')");
$a->post('/bende/oprichten', ['name' => 'Samenbende', 'tag' => 'SAM', 'description' => 'Test']);
$b->post('/bende/oprichten', ['name' => 'Andersbende', 'tag' => 'AND', 'description' => 'Test']);
$ga = (int) $a->stat('gang_id');
$gb = (int) $b->stat('gang_id');
check('twee bendes', $ga > 0 && $gb > 0 && $ga !== $gb, $a->flash() . $b->flash());
check('bende op het profiel', str_contains($a->get('/profiel/SamenEen')->text(), 'Samenbende'));
$a->post('/bende/oorlog', ['gang' => $gb]);
check('oorlog verklaard', (int) Db::value('SELECT COUNT(*) FROM gang_wars WHERE ? IN (attacker_id, defender_id)', [$ga]) === 1, $a->flash());

// Gevecht: geld, ziekenhuis, respect en meldingen.
$respect = static fn (int $g): int => (int) Db::value('SELECT respect FROM gangs WHERE id = ?', [$g]);
$before = [$respect($ga), $respect($gb)];
$a->post('/aanvallen/SamenTwee');
check('gevecht gewonnen', (int) $a->stat('fights_won') === 1, $a->flash() . ' ' . mb_substr($a->text(), 0, 200));
check('respect verschuift', [$respect($ga), $respect($gb)] === [$before[0] + 2, $before[1] - 2], json_encode([$before, $respect($ga), $respect($gb)]));
$fight = (int) Db::value('SELECT MAX(id) FROM fights WHERE attacker_id = ?', [$a->id]);
$cash = (int) $a->stat('cash');
$a->post("/gevecht/{$fight}", ['keuze' => 'mug']);
check('geld geroofd', (int) $a->stat('cash') > $cash, $a->flash());
check('tegenstander in het ziekenhuis', $b->stat('hospital_until') !== null && $b->stat('hospital_until') > date('Y-m-d H:i:s'));
check('geen misdaad vanuit het ziekenhuis', str_contains($b->post('/misdaden/1')->flash(), 'ziekenhuis'));
check('winkels dicht vanuit het ziekenhuis', str_contains($b->get('/winkels')->text(), 'Je ligt in het ziekenhuis'));
check('post en forum blijven open', $b->get('/postvak')->status === 200 && $b->get('/forum')->status === 200);
check('melding van het gevecht', str_contains($b->get('/gebeurtenissen')->text(), 'SamenEen'));
check('niet meteen opnieuw', (int) Db::value('SELECT COUNT(*) FROM fights WHERE attacker_id = ?', [$a->post('/aanvallen/SamenTwee')->id]) === 1);

// Geld, huis, bank, VIP.
$b->set(['hospital_until' => null]);
$a->post('/overmaken/SamenTwee', ['kind' => 'cash', 'amount' => '1.000']);
check('geld gestuurd', (int) Db::value("SELECT amount FROM transfers WHERE kind = 'cash' AND from_id = ? ORDER BY id DESC LIMIT 1", [$a->id]) === 1000, $a->flash());
$a->post('/vastgoed/2');
check('huis geeft meer wil', (int) $a->stat('will_max') === 125, $a->flash());
$a->post('/bank/openen');
$a->post('/bank/storten', ['amount' => '10000']);
check('geld op de bank', (int) $a->stat('bank') > 9000, $a->flash());

// Casino, school, baan, forum, profielreactie.
check('casino draait', $a->post('/casino/gokkast', ['bet' => '100', 'inzet' => '100'])->status === 200);
$a->post('/school/1');
check('opleiding gestart', $a->stat('course_id') !== null, $a->flash());

// Reizen: daarna vast tot aankomst.
preg_match('#action="/reisbureau/(\d+)".*?name="way" value="([^"]+)"#s', $a->get('/reisbureau')->html, $m);
$a->post("/reisbureau/{$m[1]}", ['way' => $m[2] ?? '']);
check('op reis', $a->stat('travel_until') !== null, $a->flash());
check('op reis geen winkels', str_contains($a->get('/winkels')->text(), 'Je bent op reis'));
check('andere stad', (int) $a->stat('city_id') === (int) $m[1]);

// Alles opent nog voor beide spelers.
foreach (['/', '/stad', '/misdaden', '/inventaris', '/bende', '/profiel', '/postvak', '/toplijst', '/aanvallen', '/gevangenis', '/ziekenhuis', '/vip'] as $path) {
    check("{$path} voor wie reist", $a->get($path)->status === 200);
    check("{$path} voor wie thuis is", $b->get($path)->status === 200);
}
Db::run('DELETE FROM gangs WHERE id IN (?, ?)', [$ga, $gb]);
Db::run('DELETE FROM transfers WHERE from_id = ? OR to_id = ?', [$a->id, $b->id]);
