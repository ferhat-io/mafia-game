<?php

/**
 * De straat: vechten, achterbuurt, cel, ziekenhuis, huurmoord, brand, lijfwacht, tent en ladder.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

require __DIR__ . '/lib.php';

use App\Core\Db;
use App\Game\{Combat, Duration, Fight, Fighter, Inventory, Jail, Ladder, Player, Street, TentFighter};

$soon = static fn (int $seconds = 600): string => date('Y-m-d H:i:s', time() + $seconds);
$item = static fn (string $name): int => (int) Db::value('SELECT id FROM items WHERE name = ?', [$name]);
$old = static fn (Client $c) => Db::run('UPDATE users SET created_at = NOW() - INTERVAL 10 DAY WHERE id = ?', [$c->id]);
$free = ['jail_until' => null, 'hospital_until' => null, 'travel_until' => null, 'bodyguard_until' => null, 'energy' => 100, 'energy_max' => 100, 'health' => 100, 'health_max' => 100];
$strong = ['strength' => 90000, 'agility' => 90000, 'guard_skill' => 90000];
$weak = ['strength' => 10, 'agility' => 10, 'guard_skill' => 10];
$events = static fn (Client $c): string => implode(' | ', array_column(Db::all('SELECT message FROM player_events WHERE user_id = ? ORDER BY id DESC LIMIT 5', [$c->id]), 'message'));
$forget = static fn () => Db::run('DELETE FROM fights WHERE attacker_id IN (SELECT id FROM users WHERE username LIKE ?)', ['Straat%']);

$a = player('StraatEen', [...$free, 'city_id' => 1]);
$b = player('StraatTwee', [...$free, 'city_id' => 1]);
$c = player('StraatDrie', [...$free, 'city_id' => 1]);

// Pagina's
foreach (['/aanvallen', '/aanvallen/StraatTwee', '/aanvallen/StraatEen', '/huurmoordenaar', '/huurmoordenaar?naam=StraatTwee', '/huurmoordenaar?naam=Niemand99', '/brandstichting/StraatTwee', '/lijfwacht', '/vechttent', '/ladder', '/ladder?ladder=3', '/ladder?ladder=999', '/straat', '/gevangenis', '/gevangenis/federaal', '/ziekenhuis'] as $path) {
    check("{$path} laadt", $a->get($path)->status === 200);
}
foreach (['/aanvallen/Niemand99', '/brandstichting/Niemand99', '/gevecht/999999999'] as $path) {
    check("{$path} geeft 404", $a->get($path)->status === 404);
}
check('gast ziet geen aanvallen', str_contains(new Client()->get('/aanvallen')->flash(), 'Log eerst in'));

// Aanvallen: voorwaarden
check('nieuwe speler is beschermd', str_contains($a->post('/aanvallen/StraatTwee')->flash(), 'beschermd'));
check('lijst toont bescherming', str_contains($a->get('/aanvallen')->text(), 'beschermd'));
$old($b);
$old($c);
check('zonder wapen niet', str_contains($a->post('/aanvallen/StraatTwee')->flash(), 'wapen'));
$a->set(['weapon_id' => $item('Pistool')]);
check('jezelf niet', str_contains($a->post('/aanvallen/StraatEen')->flash(), 'weinig zin'));
$b->set(['city_id' => 2]);
check('andere stad niet', str_contains($a->post('/aanvallen/StraatTwee')->flash(), 'spanje') || str_contains($a->flash(), 'Spanje'), $a->flash());
$b->set(['city_id' => 1, 'jail_until' => $soon()]);
check('in de cel niet', str_contains($a->post('/aanvallen/StraatTwee')->flash(), 'cel'));
$b->set(['jail_until' => null, 'hospital_until' => $soon()]);
check('in het ziekenhuis niet', str_contains($a->post('/aanvallen/StraatTwee')->flash(), 'ziekenhuis'));
$b->set(['hospital_until' => null, 'travel_until' => $soon()]);
check('op reis niet', str_contains($a->post('/aanvallen/StraatTwee')->flash(), 'reis'));
$b->set(['travel_until' => null, 'health' => 40, 'regen_at' => date('Y-m-d H:i:s')]);
check('te weinig leven niet', str_contains($a->post('/aanvallen/StraatTwee')->flash(), 'te zwak'), $a->flash());
$b->set(['health' => 100]);
$a->set(['energy' => 49]);
check('te weinig energie niet', str_contains($a->post('/aanvallen/StraatTwee')->flash(), '1 energie'), $a->flash());
$a->set(['energy' => 100, 'jail_until' => $soon()]);
check('zelf in de cel niet', str_contains($a->post('/aanvallen/StraatTwee')->flash(), 'cel'));
$a->set(['jail_until' => null]);
$gang = Db::insert("INSERT INTO gangs (name, created_at) VALUES ('StraatTestBende', NOW())");
$a->set(['gang_id' => $gang]);
$b->set(['gang_id' => $gang]);
check('eigen bende niet', str_contains($a->post('/aanvallen/StraatTwee')->flash(), 'bende'));
$a->set(['gang_id' => null]);
$b->set(['gang_id' => null]);
Db::run('DELETE FROM gangs WHERE id = ?', [$gang]);
check('er is nog niet gevochten', Db::value('SELECT COUNT(*) FROM fights WHERE attacker_id = ?', [$a->id]) === 0);

// Aanvallen: winnen en beroven
$a->set($strong);
$b->set([...$weak, 'cash' => 10000]);
$a->post('/aanvallen/StraatTwee');
check('winst toont het verslag', str_contains($a->text(), 'Gewonnen van StraatTwee') && str_contains($a->text(), 'Ronde 1'), $a->flash());
check('gevecht kost de helft van de energie', (int) $a->stat('energy') === 50, (string) $a->stat('energy'));
check('gewonnen geteld', (int) $a->stat('fights_won') === 1 && (int) $b->stat('fights_lost') === 1);
check('verliezer ligt in het ziekenhuis', $b->stat('hospital_until') > date('Y-m-d H:i:s'));
check('verliezer krijgt bericht', str_contains($events($b), 'StraatEen viel je aan en won'));
$fight = (int) Db::value('SELECT MAX(id) FROM fights WHERE attacker_id = ?', [$a->id]);
check('keuze staat op de lijst', str_contains($a->get('/aanvallen')->text(), 'Wat doe je met StraatTwee'));
check('beheer ziet het verslag', player('StraatBaas', [], App\Game\Role::Admin)->get("/gevecht/{$fight}")->status === 200);
check('geen nieuw gevecht voor de keuze', str_contains($a->post('/aanvallen/StraatDrie')->flash(), 'kies eerst'), $a->flash());
check('verliezer mag niet kiezen', str_contains($b->post("/gevecht/{$fight}", ['keuze' => 'mug'])->flash(), 'te laat'));
check('verliezer ziet het verslag', str_contains($b->get("/gevecht/{$fight}")->text(), 'Verloren van StraatEen'));
check('een ander ziet het verslag niet', $c->get("/gevecht/{$fight}")->status === 404);
check('onzin als keuze geweigerd', str_contains($a->post("/gevecht/{$fight}", ['keuze' => 'doden'])->flash(), 'te laat'));
$before = (int) $a->stat('cash');
$a->post("/gevecht/{$fight}", ['keuze' => 'mug']);
$loot = (int) $a->stat('cash') - $before;
check('beroven geeft 2 tot 6 procent', $loot >= 200 && $loot <= 600 && (int) $b->stat('cash') === 10000 - $loot, (string) $loot);
check('overdracht bewaard', (int) Db::value("SELECT amount FROM transfers WHERE kind = 'cash' AND from_id = ? AND to_id = ?", [$b->id, $a->id]) === $loot);
Db::run('DELETE FROM transfers WHERE from_id = ?', [$b->id]);
check('twee keer kiezen geweigerd', str_contains($a->post("/gevecht/{$fight}", ['keuze' => 'mug'])->flash(), 'te laat'));
$b->set(['hospital_until' => null, 'health' => 100]);
$a->set(['energy' => 100]);
check('zelfde speler pas na een uur', str_contains($a->post('/aanvallen/StraatTwee')->flash(), 'over 1 uur') || str_contains($a->flash(), 'min'), $a->flash());
check('aanvaller is zelf niet meer beschermd', !str_contains($b->get('/aanvallen/StraatEen')->text(), 'beschermd'));

// In elkaar slaan en achterlaten
$forget();
$a->post('/aanvallen/StraatTwee');
$fight = (int) Db::value('SELECT MAX(id) FROM fights WHERE attacker_id = ?', [$a->id]);
$a->post("/gevecht/{$fight}", ['keuze' => 'beat']);
check('in elkaar slaan is langer', strtotime((string) $b->stat('hospital_until')) - time() >= 49 * 60);
$forget();
$b->set(['hospital_until' => null, 'health' => 100, 'level' => 6]);
$a->set(['energy' => 100, 'xp' => 0, 'level' => 10]);
$a->post('/aanvallen/StraatTwee');
$fight = (int) Db::value('SELECT MAX(id) FROM fights WHERE attacker_id = ?', [$a->id]);
$a->post("/gevecht/{$fight}", ['keuze' => 'leave']);
check('achterlaten geeft ervaring', (int) $a->stat('xp') >= 108 && (int) $a->stat('xp') <= 216, (string) $a->stat('xp'));

// Te laat kiezen
$forget();
$b->set(['hospital_until' => null, 'health' => 100]);
$a->set(['energy' => 100]);
$a->post('/aanvallen/StraatTwee');
Db::run('UPDATE fights SET created_at = NOW() - INTERVAL 11 MINUTE WHERE attacker_id = ?', [$a->id]);
$fight = (int) Db::value('SELECT MAX(id) FROM fights WHERE attacker_id = ?', [$a->id]);
check('te laat kiezen geweigerd', str_contains($a->post("/gevecht/{$fight}", ['keuze' => 'mug'])->flash(), 'te laat'));

// Verliezen
$forget();
$a->set([...$weak, 'energy' => 100, 'xp' => 1000, 'health' => 100]);
$b->set([...$strong, 'hospital_until' => null, 'health' => 100, 'weapon_id' => $item('Pistool'), 'fights_won' => 0]);
$a->post('/aanvallen/StraatTwee');
check('verlies toont het verslag', str_contains($a->text(), 'Verloren van StraatTwee'), $a->text());
check('verlies: ziekenhuis en ervaring kwijt', $a->stat('hospital_until') > date('Y-m-d H:i:s') && (int) $a->stat('xp') === 950);
check('verdediger wint', (int) $b->stat('fights_won') === 1 && str_contains($events($b), 'maar jij won'));
check('verdediger ligt niet in het ziekenhuis', $b->stat('hospital_until') === null);

// Lijfwacht
$forget();
$a->set([...$strong, ...$free]);
$b->set(['bodyguard_until' => $soon()]);
$a->post('/aanvallen/StraatTwee');
check('lijfwacht slaat de aanvaller neer', str_contains($a->text(), 'lijfwacht') && $a->stat('hospital_until') > date('Y-m-d H:i:s') && (int) $a->stat('health') < 50);
check('lijfwacht meldt het doelwit', str_contains($events($b), 'lijfwacht'));
$a->set($free);
$b->set($free);
$forget();

// De formule
$base = static fn (array $extra = []): Fighter => new Fighter(...[...['name' => 'X', 'strength' => 50, 'agility' => 50, 'guard' => 50, 'weapons' => ['Mes'], 'weaponPower' => 12, 'armor' => 'Jas', 'armorPower' => 8, 'health' => 300, 'healthMax' => 300], ...$extra]);
$wins = static fn (Fighter $x, Fighter $y): float => count(array_filter(range(1, 600), static fn (): bool => Combat::run($x, $y)['winner'] === 0)) / 6;
check('gelijke strijd is ongeveer 50/50', abs($wins($base(), $base()) - 50) < 9);
check('beter wapen helpt', $wins($base(['weaponPower' => 26]), $base()) > 60);
check('beter pantser helpt', $wins($base(['armorPower' => 27]), $base()) > 60);
check('training helpt', $wins($base(['strength' => 60, 'agility' => 60, 'guard' => 60]), $base()) > 65);

// Achterbuurt
$a->set(['street_turns' => 25, 'cash' => 0]);
for ($i = 0; $i < 25; $i++) {
    $a->set(['jail_until' => null, 'hospital_until' => null]);
    $a->post('/straat', ['plek' => ['steeg', 'markt', 'kelder'][$i % 3]]);
}
$a->set(['jail_until' => null, 'hospital_until' => null]);
check('25 zoektochten gebruiken 25 beurten', (int) $a->stat('street_turns') === 0 && Db::value('SELECT COUNT(*) FROM street_searches WHERE user_id = ?', [$a->id]) === 25);
check('zonder beurten niet', str_contains($a->post('/straat', ['plek' => 'steeg'])->flash(), 'morgen'));
check('geld klopt', (int) $a->stat('cash') === (int) Db::value("SELECT COALESCE(SUM(amount), 0) FROM street_searches WHERE user_id = ? AND outcome = 'cash'", [$a->id]));
$a->set(['street_turns' => 5]);
$a->post('/straat', ['plek' => 'bestaatniet']);
check('onbekende plek kost niets', (int) $a->stat('street_turns') === 5);
$a->set(['jail_until' => $soon()]);
check('in de cel niet zoeken', str_contains($a->post('/straat', ['plek' => 'steeg'])->flash(), 'cel') && (int) $a->stat('street_turns') === 5);
check('in de cel toont de blokkering', str_contains($a->get('/straat')->text(), 'Je zit in de cel'));
$a->set(['jail_until' => null]);
$seen = [];
for ($i = 0; $i < 150; $i++) {
    $seen[Player::act($a->id, static function (Player $p): string {
        $p->streetTurns = 5;
        $p->jailUntil = $p->hospitalUntil = null;

        return Street::search($p, 'kelder')[0];
    })] = true;
}
check('elke afloop komt voor', count($seen) === 6, implode(',', array_keys($seen)));
$a->set(['jail_until' => null, 'hospital_until' => null, 'street_turns' => 3]);
Db::transaction(static function () use ($a): void {
    Db::run("DELETE FROM cron_runs WHERE name = 'straat.laatste-dag'");
    Street::refill();
    check('nieuwe dag vult de beurten bij', (int) $a->stat('street_turns') === 25);
    $a->set(['street_turns' => 4]);
    Street::refill();
    check('maar een keer per dag', (int) $a->stat('street_turns') === 4);
});

// Gevangenis
$a->set([...$free, 'crime_xp' => 100000, 'level' => 2, 'cash' => 0]);
$b->set([...$free, 'level' => 2, 'jail_until' => $soon(), 'jail_reason' => 'Test <b>x</b>']);
check('lijst toont wie vastzit, veilig', str_contains($a->get('/gevangenis')->html, 'Test &lt;b&gt;x&lt;/b&gt;'));
check('jezelf bevrijden niet', str_contains($b->post('/gevangenis/StraatTwee/bevrijden')->flash(), 'binnenuit'));
for ($i = 0; $i < 20 && $b->stat('jail_until') !== null; $i++) {
    $a->set(['energy' => 100, 'jail_until' => null]);
    $a->post('/gevangenis/StraatTwee/bevrijden');
}
check('bevrijden lukt', $b->stat('jail_until') === null && str_contains($events($b), 'bevrijd'), $a->flash());
check('bevrijden kost 10 energie', (int) $a->stat('energy') === 90);
check('wie vrij is, kan niet bevrijd worden', str_contains($a->post('/gevangenis/StraatTwee/bevrijden')->flash(), 'niet meer vast') && (int) $a->stat('energy') === 90);
$a->set(['crime_xp' => 0]);
$b->set(['jail_until' => $soon(), 'level' => 40]);
for ($i = 0; $i < 20 && $a->stat('jail_until') === null; $i++) {
    $a->set(['energy' => 100]);
    $b->set(['jail_until' => $soon()]);
    $a->post('/gevangenis/StraatTwee/bevrijden');
}
check('mislukt bevrijden: zelf vast', $a->stat('jail_until') > date('Y-m-d H:i:s') && str_contains($events($b), 'betrapt'));
check('vanuit de cel geen ander vrijkopen', str_contains($a->post('/gevangenis/StraatTwee/borg')->flash(), 'cel'));
check('eigen borg zonder geld', str_contains($a->post('/gevangenis/StraatEen/borg')->flash(), 'te weinig geld'));
$a->set(['cash' => 5000, 'level' => 2]);
$a->post('/gevangenis/StraatEen/borg');
check('eigen borg betalen', $a->stat('jail_until') === null && (int) $a->stat('cash') === 1000, $a->flash());
check('eigen borg als je vrij bent', str_contains($a->post('/gevangenis/StraatEen/borg')->flash(), 'niet meer vast') && (int) $a->stat('cash') === 1000);
$b->set(['jail_until' => $soon(), 'level' => 2]);
check('borg zonder geld', str_contains($a->post('/gevangenis/StraatTwee/borg')->flash(), 'te weinig') && $b->stat('jail_until') !== null);
$a->set(['cash' => 4000]);
$a->post('/gevangenis/StraatTwee/borg');
check('borg voor een ander', $b->stat('jail_until') === null && (int) $a->stat('cash') === 0 && str_contains($events($b), 'borg'));
check('onbekende gevangene', str_contains($a->post('/gevangenis/Niemand99/borg')->flash(), 'bestaat niet'));
check('kans blijft tussen 1 en 95', Jail::chance(Player::load($a->id), 100) >= 1 && Jail::chance(Player::load($b->id), 1) <= 95);

// Ziekenhuis
$a->set([...$free, 'health' => 10, 'regen_at' => date('Y-m-d H:i:s'), 'hospital_until' => $soon(1800), 'hospital_reason' => 'Test', 'level' => 2]);
check('voorwerp dat je niet hebt', str_contains($a->post('/ziekenhuis/' . $item('EHBO-kist'))->flash(), 'geen'));
Db::run('DELETE FROM inventory WHERE user_id = ?', [$a->id]);
Inventory::add($a->id, $item('Verband'), 3);
Inventory::add($a->id, $item('Hamburger'));
$a->post('/ziekenhuis/' . $item('Verband'));
$left = strtotime((string) $a->stat('hospital_until')) - time();
check('verband: meer leven en vroeger buiten', (int) $a->stat('health') === 35 && $left < 1800 - 600 && Inventory::quantity($a->id, $item('Verband')) === 2, $a->flash() . " {$left}");
$a->post('/ziekenhuis/' . $item('Hamburger'));
check('eten is geen medicijn', Inventory::quantity($a->id, $item('Hamburger')) === 1);
$a->set(['cash' => 10]);
check('dokter zonder geld', str_contains($a->post('/ziekenhuis/dokter')->flash(), 'te weinig') && $a->stat('hospital_until') !== null);
$a->set(['cash' => 5000]);
$a->post('/ziekenhuis/dokter');
check('dokter betalen', $a->stat('hospital_until') === null && (int) $a->stat('cash') < 5000, $a->flash());
check('dokter als je gezond bent', str_contains($a->post('/ziekenhuis/dokter')->flash(), 'niet in het ziekenhuis'));
$a->set(['health' => 100]);
$a->post('/ziekenhuis/' . $item('Verband'));
check('kerngezond gebruikt niets', Inventory::quantity($a->id, $item('Verband')) === 2);

// Huurmoordenaar
$forget();
$a->set([...$free, 'cash' => 15000, 'level' => 2]);
$b->set([...$free, 'level' => 2]);
check('huurmoord zonder geld', str_contains($a->post('/huurmoordenaar', ['naam' => 'StraatTwee'])->flash(), 'te weinig geld') && (int) $a->stat('cash') === 15000);
check('huurmoord op jezelf', str_contains($a->post('/huurmoordenaar', ['naam' => 'StraatEen'])->flash(), 'jezelf'));
check('huurmoord op niemand', str_contains($a->post('/huurmoordenaar', ['naam' => 'Niemand99'])->flash(), 'bestaat niet'));
$a->set(['cash' => 100000]);
$a->post('/huurmoordenaar', ['naam' => 'StraatTwee', 'anoniem' => '1']);
check('anonieme huurmoord', (int) $a->stat('cash') === 30000 && $b->stat('hospital_until') !== null && str_contains($events($b), 'een onbekende') && !str_contains((string) $b->stat('hospital_reason'), 'StraatEen'), $a->flash());
$b->set(['hospital_until' => null]);
check('doelwit krijgt rust', str_contains($a->post('/huurmoordenaar', ['naam' => 'StraatTwee'])->flash(), 'wacht'));
Db::run('DELETE FROM hit_jobs WHERE user_id = ?', [$a->id]);
$b->set(['bodyguard_until' => $soon()]);
$a->post('/huurmoordenaar', ['naam' => 'StraatTwee']);
check('lijfwacht houdt de huurmoordenaar tegen', $b->stat('hospital_until') === null && (int) $a->stat('cash') === 10000 && str_contains($a->flash(), 'lijfwacht'));
Db::run('DELETE FROM hit_jobs WHERE user_id = ?', [$a->id]);

// Brandstichting
$b->set([...$free, 'will' => 100, 'level' => 2]);
$a->set([...$free, 'crime_xp' => 1000000, 'cash' => 100000]);
check('eigen huis niet', str_contains($a->post('/brandstichting/StraatEen')->flash(), 'eigen huis'));
$a->set(['energy' => 5]);
check('brand zonder energie', str_contains($a->post('/brandstichting/StraatTwee')->flash(), 'energie'));
$a->set(['cash' => 0, 'energy' => 100]);
check('brand zonder geld', str_contains($a->post('/brandstichting/StraatTwee')->flash(), 'nodig'));
$a->set(['cash' => 100000]);
$done = [];
for ($i = 0; $i < 40 && count($done) < 2; $i++) {
    $a->set(['jail_until' => null, 'hospital_until' => null, 'energy' => 100]);
    $b->set(['will' => 100, 'regen_at' => date('Y-m-d H:i:s')]);
    Db::run('DELETE FROM arsons WHERE user_id = ?', [$a->id]);
    $a->post('/brandstichting/StraatTwee');
    $won = (int) Db::value('SELECT is_success FROM arsons WHERE user_id = ?', [$a->id]);
    if (!isset($done[$won])) {
        $done[$won] = true;
        $won === 1
            ? check('brand kost de helft van de wil', (int) $b->stat('will') === 50, (string) $b->stat('will'))
            : check('mislukte brand: cel of ziekenhuis', ($a->stat('jail_until') ?? $a->stat('hospital_until')) !== null && (int) $b->stat('will') === 100);
    }
}
check('brand lukt en mislukt', count($done) === 2);
$a->set(['jail_until' => null, 'hospital_until' => null]);
check('brandweer staat er nog', str_contains($a->post('/brandstichting/StraatTwee')->flash(), 'brandweer'));
Db::run('DELETE FROM arsons WHERE user_id = ?', [$a->id]);

// Lijfwacht inhuren
$a->set([...$free, 'level' => 2, 'cash' => 1000, 'crystals' => 15]);
check('lijfwacht zonder geld', str_contains($a->post('/lijfwacht', ['uren' => '1', 'met' => 'geld'])->flash(), 'te weinig geld') && $a->stat('bodyguard_until') === null);
$a->post('/lijfwacht', ['uren' => '1', 'met' => 'kristallen']);
check('lijfwacht met kristallen', (int) $a->stat('crystals') === 5 && $a->stat('bodyguard_until') !== null, $a->flash());
check('te weinig kristallen', str_contains($a->post('/lijfwacht', ['uren' => '1', 'met' => 'kristallen'])->flash(), 'te weinig kristallen') && (int) $a->stat('crystals') === 5);
$a->set(['cash' => 1000000]);
$a->post('/lijfwacht', ['uren' => '8', 'met' => 'geld']);
check('lijfwacht met geld telt op', (int) $a->stat('cash') === 840000 && strtotime((string) $a->stat('bodyguard_until')) - time() > 8.9 * 3600);
$a->post('/lijfwacht', ['uren' => '8', 'met' => 'geld']);
check('niet langer dan 24 uur', str_contains($a->post('/lijfwacht', ['uren' => '8', 'met' => 'geld'])->flash(), '24 uur') && (int) $a->stat('cash') === 680000);
$a->post('/lijfwacht', ['uren' => '-5', 'met' => 'geld']);
check('onzinnige uren geweigerd', (int) $a->stat('cash') === 680000);

// Vechttent
$fighters = TentFighter::all($a->id);
check('tien tegenstanders', count($fighters) === 10);
$nico = $fighters[0];
$a->set([...$free, ...$strong, 'cash' => 0, 'weapon_id' => null, 'xp' => 0, 'level' => 10, 'fights_won' => 0]);
check('tent zonder wapen', str_contains($a->post("/vechttent/{$nico->id}")->flash(), 'wapen'));
$a->set(['weapon_id' => $item('Pistool')]);
$a->post("/vechttent/{$nico->id}");
check('tent winnen geeft geld', (int) $a->stat('cash') === $nico->reward && str_contains($a->text(), 'Gewonnen van Kleine Nico'), $a->flash());
check('tent telt niet als gevecht', (int) $a->stat('fights_won') === 0 && (int) $a->stat('energy') === 50);
$a->set(['energy' => 100]);
check('maar een keer per tegenstander', str_contains($a->post("/vechttent/{$nico->id}")->flash(), 'al verslagen') && (int) $a->stat('cash') === $nico->reward && (int) $a->stat('energy') === 100);
check('onbekende vechter', str_contains($a->post('/vechttent/9999')->flash(), 'vertrokken'));
$a->set([...$weak, 'energy' => 100]);
$a->post('/vechttent/' . $fighters[9]->id);
check('tent verliezen: ziekenhuis', $a->stat('hospital_until') > date('Y-m-d H:i:s') && (int) $a->stat('cash') === $nico->reward);
check('tent vraagt geen keuze', Fight::pending($a->id) === null);

// Ladder
$ladders = array_values(Ladder::all());
$a->set([...$free, ...$strong, 'level' => 3, 'weapon_id' => $item('Pistool')]);
$b->set([...$free, ...$weak, 'level' => 3]);
check('te hoge ladder geweigerd', str_contains($a->post('/ladder', ['ladder' => $ladders[2]['id']])->flash(), 'niet voor jouw level'));
$a->post('/ladder', ['ladder' => $ladders[0]['id']]);
check('meedoen met de ladder', (int) Db::value('SELECT score FROM ladder_members WHERE user_id = ?', [$a->id]) === 100, $a->flash());
check('twee keer meedoen geweigerd', str_contains($a->post('/ladder', ['ladder' => $ladders[0]['id']])->flash(), 'al mee'));
$b->post('/ladder', ['ladder' => $ladders[0]['id']]);
$forget();
$a->post('/aanvallen/StraatTwee');
$score = (int) Db::value('SELECT score FROM ladder_members WHERE user_id = ?', [$a->id]);
check('winst geeft ladderpunten', $score >= 112 && $score <= 124 && (int) Db::value('SELECT score FROM ladder_members WHERE user_id = ?', [$b->id]) === 200 - $score, (string) $score);
check('verslag toont ladderpunten', str_contains($a->text(), 'punten'));
Ladder::settle();
check('lopende week blijft staan', Db::value('SELECT COUNT(*) FROM ladder_members WHERE user_id = ?', [$a->id]) === 1);
Db::run('UPDATE ladder_members SET joined_at = NOW() - INTERVAL 8 DAY WHERE user_id IN (?, ?)', [$a->id, $b->id]);
$a->set(['cash' => 0, 'crystals' => 0]);
$b->set(['cash' => 0, 'crystals' => 0]);
Ladder::settle();
Ladder::settle();
check('prijs een keer uitbetaald', (int) $a->stat('cash') === (int) $ladders[0]['prize_cash'] && (int) $a->stat('crystals') === (int) $ladders[0]['prize_crystals'], (string) $a->stat('cash'));
check('zonder winst geen prijs', (int) $b->stat('cash') === 0);
check('ladder is leeg na de week', Db::value('SELECT COUNT(*) FROM ladder_members WHERE user_id IN (?, ?)', [$a->id, $b->id]) === 0);
check('uitslag staat op de pagina', str_contains($a->get('/ladder?ladder=' . $ladders[0]['id'])->text(), 'Vorige week'));

check('wachttijd in woorden', Duration::text(30) === '1 min' && Duration::text(3600) === '1 uur' && Duration::text(3900) === '1 uur en 5 min' && Duration::text(90000) === '1 dag');
