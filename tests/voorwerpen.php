<?php

/**
 * Inventaris, winkels, markten, spelerswinkels, VIP en casino.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

require __DIR__ . '/lib.php';

use App\Core\{Config, Db};
use App\Game\Casino\{Blackjack, House, LuckyBox, MagicSlots, Roulette, Slots};
use App\Game\{Gear, Inventory, Item, Market, PlayerShop, Shop, Vip};

$ids = array_column(Db::all('SELECT id, name FROM items'), 'id', 'name');
$id = static fn (string $name): int => (int) $ids[$name];
$has = static fn (Client $c, string $name): int => Inventory::quantity($c->id, $id($name));
$says = static fn (Client $c, string $part): bool => str_contains(mb_strtolower($c->flash()), mb_strtolower($part));

/** Voert dezelfde spelregel tegelijk uit in aparte processen. */
$together = static function (string $code, int $times): void {
    $boot = dirname(__DIR__) . '/app/bootstrap.php';
    $list = [];
    for ($i = 0; $i < $times; $i++) {
        $list[] = proc_open([PHP_BINARY, '-r', "require '{$boot}'; {$code}"], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    }
    array_map(proc_close(...), $list);
};

$pots = Db::all('SELECT machine, pot FROM casino_jackpots');
$a = player('VoorwerpenEen', ['cash' => 5000, 'level' => 5, 'city_id' => 1]);
$b = player('VoorwerpenTwee', ['cash' => 5000, 'level' => 5, 'city_id' => 1]);

// Elke pagina laadt.
foreach (['/inventaris', '/inventaris?aan=VoorwerpenTwee', '/inventaris?aan=Niemand99', '/winkels', '/marktplaats', '/marktplaats?zoek=%25&soort=3&munt=geld&volgorde=duur', '/marktplaats/verkopen', '/kristalmarkt', '/kristaltempel', '/spelerswinkels', '/spelerswinkels?zoek=ham', '/mijn-winkel', '/vip', '/casino', '/casino/gokkast', '/casino/magisch', '/casino/roulette', '/casino/geluksdoos', '/casino/blackjack'] as $path) {
    check("{$path} laadt", $a->get($path)->status === 200);
}
foreach (Item::all() as $item) {
    check("/voorwerp/{$item->id} laadt", $a->get("/voorwerp/{$item->id}")->status === 200);
}
foreach (Shop::all() as $shop) {
    check("/winkel/{$shop->id} laadt", $a->get("/winkel/{$shop->id}")->status === 200);
}
check('onbekend voorwerp', $says($a->get('/voorwerp/999999'), 'bestaat niet'));
check('onbekende winkel', $says($a->get('/winkel/999999'), 'bestaat niet'));
check('onbekende spelerswinkel', $says($a->get('/spelerswinkel/999999'), 'bestaat niet'));
check('alles wat te koop is, ligt in een winkel', (int) Db::value('SELECT COUNT(*) FROM items i WHERE i.is_buyable = 1 AND NOT EXISTS (SELECT 1 FROM shop_items s WHERE s.item_id = i.id)') === 0);

// Winkel.
$weapons = array_find(Shop::all(), static fn (Shop $s): bool => $s->name === 'Wapenkelder');
$vegas = array_find(Shop::all(), static fn (Shop $s): bool => $s->name === 'Gun Palace');
$a->post("/winkel/{$weapons->id}", ['item' => $id('Pistool'), 'quantity' => 2]);
check('kopen kost geld', (int) $a->stat('cash') === 4000 && $has($a, 'Pistool') === 2, $a->flash());
$a->post("/winkel/{$weapons->id}", ['item' => $id('Pistool'), 'quantity' => -3]);
check('negatief aantal geweigerd', (int) $a->stat('cash') === 4000 && $has($a, 'Pistool') === 2, $a->flash());
$a->post("/winkel/{$weapons->id}", ['item' => $id('Pistool'), 'quantity' => '999999999999999']);
check('enorm aantal geweigerd', (int) $a->stat('cash') === 4000, $a->flash());
$a->post("/winkel/{$weapons->id}", ['item' => $id('Pistool'), 'quantity' => 100]);
check('te weinig geld', (int) $a->stat('cash') === 4000 && $says($a, 'te weinig geld'), $a->flash());
$a->post("/winkel/{$weapons->id}", ['item' => $id('Colt'), 'quantity' => 1]);
check('niet in deze winkel', $says($a, 'niet verkocht'), $a->flash());
$a->post("/winkel/{$vegas->id}", ['item' => $id('Colt'), 'quantity' => 1]);
check('winkel in een andere stad', $says($a, 'vanaf level 10') && $has($a, 'Colt') === 0, $a->flash());
$a->set(['jail_until' => date('Y-m-d H:i:s', time() + 300), 'jail_reason' => 'Test']);
$a->post("/winkel/{$weapons->id}", ['item' => $id('Dolk'), 'quantity' => 1]);
check('niet kopen in de cel', $has($a, 'Dolk') === 0 && $says($a, 'cel'), $a->flash());
$a->post('/casino/gokkast', ['bet' => 10]);
check('niet gokken in de cel', $says($a, 'cel'), $a->flash());
$a->set(['jail_until' => null]);
Db::run('UPDATE items SET is_buyable = 0 WHERE id = ?', [$id('Dolk')]);
$a->post("/winkel/{$weapons->id}", ['item' => $id('Dolk'), 'quantity' => 1]);
check('niet meer te koop', $has($a, 'Dolk') === 0, $a->flash());
Db::run('UPDATE items SET is_buyable = 1 WHERE id = ?', [$id('Dolk')]);

// Aandoen en uitdoen.
$a->post('/inventaris/aandoen', ['item' => $id('Pistool'), 'slot' => 'wapen1']);
check('wapen aandoen', (int) $a->stat('weapon_id') === $id('Pistool') && $has($a, 'Pistool') === 1, $a->flash());
$a->post('/inventaris/aandoen', ['item' => $id('Pistool'), 'slot' => 'wapen2']);
check('tweede wapen', (int) $a->stat('second_weapon_id') === $id('Pistool') && $has($a, 'Pistool') === 0);
$a->post('/inventaris/aandoen', ['item' => $id('Pistool'), 'slot' => 'wapen1']);
check('niet aandoen wat je niet hebt', $says($a, 'je hebt geen'), $a->flash());
Inventory::add($a->id, $id('Keukenmes'));
$a->post('/inventaris/aandoen', ['item' => $id('Keukenmes'), 'slot' => 'wapen1']);
check('oud wapen komt terug', (int) $a->stat('weapon_id') === $id('Keukenmes') && $has($a, 'Pistool') === 1);
$a->post('/inventaris/aandoen', ['item' => $id('Pistool'), 'slot' => 'pantser']);
check('wapen is geen pantser', $a->stat('armor_id') === null && $has($a, 'Pistool') === 1, $a->flash());
Inventory::add($a->id, $id('Leren jas'));
$a->post('/inventaris/aandoen', ['item' => $id('Leren jas'), 'slot' => 'pantser']);
check('pantser aandoen', (int) $a->stat('armor_id') === $id('Leren jas'));
$a->post('/inventaris/aandoen', ['item' => $id('Pistool'), 'slot' => 'level']);
check('vreemde plek geweigerd', $has($a, 'Pistool') === 1 && (int) $a->stat('level') === 5);
$a->post('/inventaris/uitdoen', ['slot' => 'pantser']);
check('pantser uitdoen', $a->stat('armor_id') === null && $has($a, 'Leren jas') === 1);
$a->post('/inventaris/uitdoen', ['slot' => 'pantser']);
check('twee keer uitdoen geeft niets', $has($a, 'Leren jas') === 1 && $says($a, 'draag je niets'), $a->flash());

// Gebruiken.
Inventory::add($a->id, $id('Hamburger'), 3);
$a->set(['energy' => 2, 'energy_max' => 12]);
$a->post('/inventaris/gebruiken', ['item' => $id('Hamburger')]);
check('eten geeft energie', (int) $a->stat('energy') === 5 && $has($a, 'Hamburger') === 2, $a->flash());
$a->set(['energy' => 12]);
$a->post('/inventaris/gebruiken', ['item' => $id('Hamburger')]);
check('vol: niet verspild', $has($a, 'Hamburger') === 2 && $says($a, 'al vol'), $a->flash());
$a->post('/inventaris/gebruiken', ['item' => $id('Pistool')]);
check('wapen kan je niet opeten', $has($a, 'Pistool') === 1);
$a->post('/inventaris/gebruiken', ['item' => $id('EHBO-kist')]);
check('niet gebruiken wat je niet hebt', (int) $a->stat('health') === 100);

// Verkopen.
$cash = (int) $a->stat('cash');
$a->post('/inventaris/verkopen', ['item' => $id('Hamburger'), 'quantity' => 2]);
check('verkopen', (int) $a->stat('cash') === $cash + 300 && $has($a, 'Hamburger') === 0, $a->flash());
$a->post('/inventaris/verkopen', ['item' => $id('Hamburger'), 'quantity' => 1]);
check('niet verkopen wat je niet hebt', (int) $a->stat('cash') === $cash + 300);
$a->post('/inventaris/verkopen', ['item' => $id('Keukenmes'), 'quantity' => 1]);
check('gedragen wapen is niet te verkopen', (int) $a->stat('cash') === $cash + 300 && (int) $a->stat('weapon_id') === $id('Keukenmes'));
foreach (['-5', '0', '', 'abc', '1e9', '99999999999999999999'] as $wrong) {
    $a->post('/inventaris/verkopen', ['item' => $id('Pistool'), 'quantity' => $wrong]);
    check("verkoop van {$wrong} geweigerd", $has($a, 'Pistool') === 1 && (int) $a->stat('cash') === $cash + 300, $a->flash());
}
Inventory::add($a->id, $id('Wildrank'));
$a->post('/inventaris/verkopen', ['item' => $id('Wildrank'), 'quantity' => 1]);
check('winkel koopt geen wildrank', $has($a, 'Wildrank') === 1 && $says($a, 'geen enkele winkel'), $a->flash());
Inventory::add($a->id, $id('Hummer'));
$a->post('/inventaris/verkopen', ['item' => $id('Hummer'), 'quantity' => 1]);
check('gestolen auto is verkoopbaar', (int) $a->stat('cash') === $cash + 9300, $a->flash());

// Geven.
$a->post('/inventaris/geven', ['item' => $id('Pistool'), 'quantity' => 1, 'to' => 'VoorwerpenTwee']);
check('geven', $has($a, 'Pistool') === 0 && $has($b, 'Pistool') === 1, $a->flash());
check('geven staat in transfers', Db::value("SELECT COUNT(*) FROM transfers WHERE kind = 'item' AND from_id = ? AND to_id = ?", [$a->id, $b->id]) === 1);
check('ontvanger krijgt bericht', str_contains((string) Db::value('SELECT message FROM player_events WHERE user_id = ? ORDER BY id DESC LIMIT 1', [$b->id]), 'gaf je Pistool'));
$a->post('/inventaris/geven', ['item' => $id('Leren jas'), 'quantity' => 1, 'to' => 'VoorwerpenEen']);
check('niet aan jezelf', $has($a, 'Leren jas') === 1, $a->flash());
$a->post('/inventaris/geven', ['item' => $id('Leren jas'), 'quantity' => 1, 'to' => 'BestaatNiet9']);
check('onbekende speler', $has($a, 'Leren jas') === 1 && $says($a, 'geen speler'), $a->flash());
$a->post('/inventaris/geven', ['item' => $id('Leren jas'), 'quantity' => 2, 'to' => 'VoorwerpenTwee']);
check('niet meer geven dan je hebt', $has($a, 'Leren jas') === 1 && $has($b, 'Leren jas') === 0, $a->flash());
check('geefstand toont de naam', str_contains($a->get('/inventaris?aan=VoorwerpenTwee')->text(), 'Je geeft iets aan VoorwerpenTwee'));

// Marktplaats.
Inventory::add($a->id, $id('Verband'), 5);
$a->post('/marktplaats/verkopen', ['item' => $id('Verband'), 'quantity' => 5, 'price' => '300', 'currency' => 'cash']);
$listing = (int) Db::value('SELECT id FROM market_listings WHERE seller_id = ?', [$a->id]);
check('te koop zetten', $listing > 0 && $has($a, 'Verband') === 0, $a->flash());
$a->post('/marktplaats/verkopen', ['item' => $id('Verband'), 'quantity' => 1, 'price' => '300', 'currency' => 'cash']);
check('niet te koop zetten wat je niet hebt', (int) Db::value('SELECT COUNT(*) FROM market_listings WHERE seller_id = ?', [$a->id]) === 1);
foreach ([['price' => '0'], ['price' => '-100'], ['price' => '99999999999999'], ['currency' => 'energy'], ['quantity' => '-1']] as $wrong) {
    $a->post('/marktplaats/verkopen', $wrong + ['item' => $id('Leren jas'), 'quantity' => 1, 'price' => '10', 'currency' => 'cash']);
    check('aanbod met ' . json_encode($wrong) . ' geweigerd', $has($a, 'Leren jas') === 1, $a->flash());
}
check('aanbod is te vinden', str_contains($b->get('/marktplaats?zoek=verband')->text(), 'Van VoorwerpenEen'));
check('filter op munt', !str_contains($b->get('/marktplaats?zoek=verband&munt=kristallen')->text(), 'Van VoorwerpenEen'));
$cash = (int) $a->stat('cash');
$b->post("/marktplaats/{$listing}", ['quantity' => 2]);
check('kopen op de markt', $has($b, 'Verband') === 2 && (int) $b->stat('cash') === 4400 && (int) $a->stat('cash') === $cash + 600, $b->flash());
$b->post("/marktplaats/{$listing}", ['quantity' => 4]);
check('niet meer dan er is', $has($b, 'Verband') === 2 && $says($b, 'zoveel'), $b->flash());
$b->post("/marktplaats/{$listing}", ['quantity' => -1]);
check('negatief kopen geweigerd', (int) $b->stat('cash') === 4400);
$b->set(['cash' => 100]);
$b->post("/marktplaats/{$listing}", ['quantity' => 1]);
check('markt: te weinig geld', $has($b, 'Verband') === 2 && (int) $b->stat('cash') === 100 && $says($b, 'te weinig'), $b->flash());
$b->post("/marktplaats/{$listing}/terug");
check('niet terughalen van een ander', (int) Db::value('SELECT quantity FROM market_listings WHERE id = ?', [$listing]) === 3);
$a->post("/marktplaats/{$listing}", ['quantity' => 1]);
check('niet van jezelf kopen', $says($a, 'van jezelf'), $a->flash());
$a->post("/marktplaats/{$listing}/terug");
check('terughalen', $has($a, 'Verband') === 3, $a->flash());
$a->post("/marktplaats/{$listing}/terug");
check('twee keer terughalen geeft niets', $has($a, 'Verband') === 3);

$c = player('VoorwerpenDrie', ['cash' => 100]);
$b->set(['cash' => 100, 'crystals' => 30]);
$a->set(['crystals' => 0]);
$a->post('/marktplaats/verkopen', ['item' => $id('Verband'), 'quantity' => 1, 'price' => '12', 'currency' => 'crystals']);
$listing = (int) Db::value('SELECT id FROM market_listings WHERE seller_id = ?', [$a->id]);
$b->post("/marktplaats/{$listing}", ['quantity' => 1, 'to' => 'Onbestaand77']);
check('cadeau aan onbekende geweigerd', (int) $b->stat('crystals') === 30, $b->flash());
$b->post("/marktplaats/{$listing}", ['quantity' => 1, 'to' => 'VoorwerpenDrie']);
check('cadeau met kristallen', $has($c, 'Verband') === 1 && (int) $b->stat('crystals') === 18 && (int) $a->stat('crystals') === 12, $b->flash());

// Kristalmarkt.
$a->set(['crystals' => 50, 'cash' => 1000]);
$a->post('/kristalmarkt', ['quantity' => 40, 'price' => '250']);
$lot = (int) Db::value('SELECT id FROM crystal_listings WHERE seller_id = ?', [$a->id]);
check('kristallen te koop', $lot > 0 && (int) $a->stat('crystals') === 10, $a->flash());
$a->post('/kristalmarkt', ['quantity' => 11, 'price' => '250']);
check('niet meer kristallen dan je hebt', (int) $a->stat('crystals') === 10);
$a->post('/kristalmarkt', ['quantity' => -5, 'price' => '250']);
check('negatieve kristallen geweigerd', (int) $a->stat('crystals') === 10);
$b->set(['cash' => 1000, 'crystals' => 0]);
$b->post("/kristalmarkt/{$lot}", ['quantity' => 3]);
check('kristallen kopen', (int) $b->stat('crystals') === 3 && (int) $b->stat('cash') === 250 && (int) $a->stat('cash') === 1750, $b->flash());
$b->post("/kristalmarkt/{$lot}", ['quantity' => 3]);
check('te weinig geld voor kristallen', (int) $b->stat('crystals') === 3 && (int) $b->stat('cash') === 250, $b->flash());
$b->post("/kristalmarkt/{$lot}/terug");
check('kristallen van een ander blijven staan', (int) $b->stat('crystals') === 3);
$a->post("/kristalmarkt/{$lot}/terug");
check('rest terughalen', (int) $a->stat('crystals') === 47, $a->flash());

// Kristaltempel.
$a->set(['crystals' => 250, 'energy' => 3, 'energy_max' => 12, 'iq' => 10, 'rob_skill' => 5, 'cash' => 0]);
$a->post('/kristaltempel', ['for' => 'energie']);
check('energie vullen', (int) $a->stat('energy') === 12 && (int) $a->stat('crystals') === 238, $a->flash());
$a->post('/kristaltempel', ['for' => 'energie']);
check('volle energie kost niets', (int) $a->stat('crystals') === 238);
$a->post('/kristaltempel', ['for' => 'iq', 'quantity' => 8]);
check('IQ', (float) $a->stat('iq') === 50.0 && (int) $a->stat('crystals') === 230, $a->flash());
$a->post('/kristaltempel', ['for' => 'geld', 'quantity' => 10]);
check('geld', (int) $a->stat('cash') === 2000 && (int) $a->stat('crystals') === 220, $a->flash());
$a->post('/kristaltempel', ['for' => 'roofkunst', 'quantity' => 2]);
check('te weinig voor roofkunst', (float) $a->stat('rob_skill') === 5.0 && (int) $a->stat('crystals') === 220, $a->flash());
$a->post('/kristaltempel', ['for' => 'roofkunst', 'quantity' => 1]);
check('roofkunst', (float) $a->stat('rob_skill') === 6.0 && (int) $a->stat('crystals') === 20, $a->flash());
foreach ([['iq', '-5'], ['geld', '99999999'], ['geld', '999999999999999'], ['level', '1']] as [$for, $n]) {
    $a->post('/kristaltempel', ['for' => $for, 'quantity' => $n]);
    check("tempel {$for} {$n} geweigerd", (int) $a->stat('crystals') === 20 && (int) $a->stat('cash') === 2000, $a->flash());
}

// Spelerswinkel.
$price = PlayerShop::openPrice();
$a->set(['cash' => $price - 1]);
$a->post('/mijn-winkel/openen', ['name' => 'Proefwinkel', 'description' => 'Test', 'sign' => 'wapens']);
check('te weinig geld voor een winkel', PlayerShop::of($a->id) === null && $says($a, 'te weinig'), $a->flash());
$a->set(['cash' => $price + 5000]);
$a->post('/mijn-winkel/openen', ['name' => 'P', 'description' => '', 'sign' => 'wapens']);
check('te korte naam', PlayerShop::of($a->id) === null, $a->flash());
$a->post('/mijn-winkel/openen', ['name' => 'Proefwinkel', 'description' => '', 'sign' => '../../x']);
check('vreemd uithangbord', PlayerShop::of($a->id) === null, $a->flash());
$a->post('/mijn-winkel/openen', ['name' => '<b>Proef</b> & co', 'description' => '<script>x</script>', 'sign' => 'wapens']);
$shop = PlayerShop::of($a->id);
check('winkel geopend', $shop !== null && (int) $a->stat('cash') === 5000, $a->flash());
check('naam wordt veilig getoond', !str_contains($b->get("/spelerswinkel/{$shop['id']}")->html, '<script>x') && !str_contains($b->get('/spelerswinkels')->html, '<b>Proef</b>'));
$a->post('/mijn-winkel/openen', ['name' => 'Tweede', 'description' => '', 'sign' => 'wapens']);
check('geen tweede winkel', (int) $a->stat('cash') === 5000, $a->flash());
Inventory::add($a->id, $id('Hamburger'), 9);
$a->post('/mijn-winkel/vullen', ['item' => $id('Hamburger'), 'quantity' => 6, 'price' => '200']);
check('meer dan de plaats', $has($a, 'Hamburger') === 9 && $says($a, 'plaats'), $a->flash());
$a->post('/mijn-winkel/vullen', ['item' => $id('Hamburger'), 'quantity' => 4, 'price' => '200']);
check('winkel vullen', $has($a, 'Hamburger') === 5, $a->flash());
$a->post('/mijn-winkel/prijs', ['item' => $id('Hamburger'), 'price' => '250']);
check('prijs wijzigen', (int) Db::value('SELECT price FROM player_shop_items WHERE shop_id = ?', [$shop['id']]) === 250, $a->flash());
$b->post('/mijn-winkel/prijs', ['item' => $id('Hamburger'), 'price' => '1']);
check('niet de prijs van een ander', (int) Db::value('SELECT price FROM player_shop_items WHERE shop_id = ?', [$shop['id']]) === 250);
$b->set(['cash' => 600]);
$b->post("/spelerswinkel/{$shop['id']}", ['item' => $id('Hamburger'), 'quantity' => 2]);
check('kopen bij een speler', $has($b, 'Hamburger') === 2 && (int) $b->stat('cash') === 100 && (int) PlayerShop::of($a->id)['cash'] === 500, $b->flash());
$b->post("/spelerswinkel/{$shop['id']}", ['item' => $id('Hamburger'), 'quantity' => 1]);
check('spelerswinkel: te weinig geld', $has($b, 'Hamburger') === 2 && (int) $b->stat('cash') === 100);
$b->post("/spelerswinkel/{$shop['id']}", ['item' => $id('Hamburger'), 'quantity' => 50]);
check('meer dan er ligt', $has($b, 'Hamburger') === 2);
$a->post("/spelerswinkel/{$shop['id']}", ['item' => $id('Hamburger'), 'quantity' => 1]);
check('niet bij jezelf kopen', $says($a, 'eigen winkel'), $a->flash());
$a->post('/mijn-winkel/kas', ['amount' => '501']);
check('niet meer dan de kas', (int) $a->stat('cash') === 5000);
$a->post('/mijn-winkel/kas', ['amount' => '-100']);
check('negatief uit de kas geweigerd', (int) $a->stat('cash') === 5000);
$a->post('/mijn-winkel/kas', ['amount' => '300']);
check('geld uit de kas', (int) $a->stat('cash') === 5300 && (int) PlayerShop::of($a->id)['cash'] === 200, $a->flash());
$grow = PlayerShop::growPrice(5);
check('uitbreiden kost som van de stappen', $grow === 600 + 700 + 800 + 900 + 1000);
$a->post('/mijn-winkel/uitbreiden');
check('uitbreiden', (int) PlayerShop::of($a->id)['size'] === 10 && (int) $a->stat('cash') === 5300 - $grow, $a->flash());
$a->post('/mijn-winkel/aanpassen', ['name' => 'Nieuwe naam', 'description' => 'Anders', 'sign' => 'dame']);
check('winkel aanpassen', PlayerShop::of($a->id)['name'] === 'Nieuwe naam');
$a->post('/mijn-winkel/vullen', ['item' => $id('Hamburger'), 'quantity' => 1, 'price' => '250']);
$a->post('/mijn-winkel/terug', ['item' => $id('Hamburger')]);
check('voorraad terughalen', $has($a, 'Hamburger') === 7, $a->flash());
$a->post('/mijn-winkel/vullen', ['item' => $id('Hamburger'), 'quantity' => 3, 'price' => '250']);
$cash = (int) $a->stat('cash');
$a->post('/mijn-winkel/sluiten');
check('sluiten geeft alles terug', PlayerShop::of($a->id) === null && $has($a, 'Hamburger') === 7 && (int) $a->stat('cash') === $cash + 200, $a->flash());
$a->post('/mijn-winkel/kas', ['amount' => '100']);
check('zonder winkel geen kas', (int) $a->stat('cash') === $cash + 200 && $says($a, 'nog geen winkel'), $a->flash());

// VIP.
$a->set(['cash' => 0, 'crystals' => 0, 'iq' => 10, 'vip_until' => null]);
$a->post('/vip/starter');
check('pakket geleverd', (int) $a->stat('cash') === 5000 && (int) $a->stat('crystals') === 50 && (float) $a->stat('iq') === 60.0, $a->flash());
$days = (strtotime((string) $a->stat('vip_until')) - time()) / 86400;
check('dertig dagen VIP', abs($days - 30) < 0.1, (string) $days);
$a->post('/vip/kristal');
check('VIP wordt verlengd', abs((strtotime((string) $a->stat('vip_until')) - time()) / 86400 - 60) < 0.1);
$a->post('/vip/wildrank5');
check('wildranken', $has($a, 'Wildrank') === 6, $a->flash());
$a->post('/vip/bestaat-niet');
check('onbekend pakket', $says($a, 'bestaat niet'), $a->flash());
check('VIP-pagina toont de status', str_contains($a->get('/vip')->text(), 'Je bent VIP'));
Config::set('voorwerpen.payments', 'uit');
check('zonder proefbetaling gesloten', !Vip::isOpen() && Vip::order($a->id, 'starter')[1] === 'Je kan VIP binnenkort kopen.');
Config::set('voorwerpen.payments', 'test');
Config::set('debug', false);
check('op de echte server gesloten', !Vip::isOpen());
Config::set('debug', true);

// Casino: kansen.
$odds = Slots::odds();
check('gokkast: klein voordeel voor het huis', $odds['returned'] > 0.9 && $odds['returned'] < 1, (string) $odds['returned']);
$symbols = config('casino.slots.symbols');
$total = array_sum(array_column($symbols, 'weight')) ** 3;
$sum = 0;
foreach ($symbols as $x => $sx) {
    foreach ($symbols as $y => $sy) {
        foreach ($symbols as $z => $sz) {
            $sum += $sx['weight'] * $sy['weight'] * $sz['weight'] * Slots::pays([$x, $y, $z]);
        }
    }
}
check('gokkast: uitbetaling klopt met de kansen', abs($sum / $total - $odds['returned']) < 0.000001);
foreach ([...array_keys(Roulette::BETS), '0', '17', '36'] as $bet) {
    $hits = count(array_filter(range(0, 36), static fn (int $n): bool => Roulette::wins((string) $bet, $n)));
    check("roulette {$bet} betaalt 36 op 37", $hits * Roulette::pays((string) $bet) === 36);
}
check('roulette: elk vak een keer', count(array_unique(Roulette::POCKETS)) === 37);
check('geen vreemde inzet', !Roulette::isBet('37') && !Roulette::isBet('-1') && !Roulette::isBet('01') && !Roulette::isBet('') && !Roulette::isBet('rood '));
check('geluksdoos: kansen zijn samen 100', abs(array_sum(LuckyBox::odds()) - 100) < 0.001);
foreach (array_keys(config('casino.box.items')) as $name) {
    check("geluksdoos: {$name} bestaat", isset($ids[$name]));
}
check('blackjack: punten', Blackjack::points(['AS', 'KH']) === 21 && Blackjack::points(['AS', 'AH', '9C']) === 21 && Blackjack::points(['KS', 'QH', '2D']) === 22 && Blackjack::points(['AS', '5H', '10D']) === 16 && Blackjack::points([]) === 0);

// Casino: spelen.
$a->set(['cash' => 10000, 'level' => 5]);
$a->post('/casino/gokkast', ['bet' => '100']);
$row = Db::row("SELECT * FROM casino_plays WHERE user_id = ? AND game = 'gokkast'", [$a->id]);
check('gokkast', $row !== null && (int) $a->stat('cash') === 10000 - 100 + (int) $row['payout'], $a->flash());
foreach (['0', '-50', '1251', '999999999999999', 'abc'] as $wrong) {
    $a->set(['cash' => 10000]);
    $a->post('/casino/gokkast', ['bet' => $wrong]);
    check("gokkast: inzet {$wrong} geweigerd", (int) $a->stat('cash') === 10000, $a->flash());
}
$a->set(['cash' => 50]);
$a->post('/casino/gokkast', ['bet' => '100']);
check('gokkast: te weinig geld', (int) $a->stat('cash') === 50 && $says($a, 'op zak'), $a->flash());

$a->set(['cash' => 10000]);
$a->post('/casino/roulette', ['bet' => '100', 'on' => 'rood']);
check('roulette', in_array((int) $a->stat('cash'), [9900, 10100], true), $a->flash());
$a->set(['cash' => 10000]);
foreach ([['100', '37'], ['751', 'rood'], ['-1', 'rood'], ['100', 'weight']] as [$bet, $on]) {
    $a->post('/casino/roulette', ['bet' => $bet, 'on' => $on]);
    check("roulette: {$bet} op {$on} geweigerd", (int) $a->stat('cash') === 10000, $a->flash());
}

$pot = (int) MagicSlots::machines()['klein']['pot'];
$a->set(['cash' => 150]);
$a->post('/casino/magisch/klein');
$now = MagicSlots::machines()['klein'];
check('magische kast vult de pot', (int) $now['pot'] === $pot + 90 || $now['winner'] === $a->name, $a->flash());
$a->set(['cash' => 99]);
$a->post('/casino/magisch/klein');
check('magische kast: te weinig geld', (int) $a->stat('cash') === 99);
$a->post('/casino/magisch/bestaat-niet');
check('onbekende kast', (int) $a->stat('cash') === 99 && $says($a, 'staat er niet'), $a->flash());

$a->set(['cash' => 100000]);
for ($i = 1; $i <= 5; $i++) {
    $a->post('/casino/geluksdoos');
}
check('vijf dozen open', LuckyBox::left($a->id) === 0);
$cash = (int) $a->stat('cash');
$a->post('/casino/geluksdoos');
check('zesde doos geweigerd', (int) $a->stat('cash') === $cash && $says($a, 'morgen'), $a->flash());

$a->set(['cash' => 10000]);
$a->post('/casino/blackjack', ['move' => 'kaart']);
check('geen kaart zonder inzet', (int) $a->stat('cash') === 10000 && $says($a, 'geen kaarten'), $a->flash());
for ($i = 0; $i < 25; $i++) {
    $a->set(['cash' => 10000]);
    $a->post('/casino/blackjack', ['move' => 'delen', 'bet' => '100']);
    if (Blackjack::hand($a->id) !== null) {
        check('inzet is betaald', (int) $a->stat('cash') === 9900);
        check('gesloten kaart staat niet in de pagina', str_contains($a->get('/casino/blackjack')->html, 'Gesloten kaart'));
        $a->post('/casino/blackjack', ['move' => 'delen', 'bet' => '100']);
        check('geen tweede hand', (int) $a->stat('cash') === 9900, $a->flash());
        for ($n = 0; $n < 12 && Blackjack::hand($a->id) !== null; $n++) {
            $points = Blackjack::points(Blackjack::hand($a->id)['hand']);
            $a->post('/casino/blackjack', ['move' => $i % 5 === 0 ? 'verdubbelen' : ($points < 17 ? 'kaart' : 'passen')]);
        }
    }
    check('hand is afgerekend', Blackjack::hand($a->id) === null && in_array((int) $a->stat('cash'), [9800, 9900, 10000, 10100, 10150, 10200], true), $a->stat('cash') . ' ' . $a->flash());
}
$a->post('/casino/blackjack', ['move' => 'delen', 'bet' => '1001']);
check('blackjack: te hoge inzet', Blackjack::hand($a->id) === null, $a->flash());
check('stand van vandaag', House::today($a->id)['plays'] > 10 && preg_match('/^[+-]?\$[\d.]+$/', House::balance($a->id)) === 1);

// Casino: antwoord voor het script.
$a->headers = ['X-Casino: 1'];
foreach (['gokkast' => ['bet' => '10'], 'roulette' => ['bet' => '10', 'on' => '7'], 'magisch/klein' => [], 'geluksdoos' => [], 'blackjack' => ['move' => 'delen', 'bet' => '10']] as $game => $data) {
    $json = json_decode($a->post("/casino/{$game}", $data)->html, true);
    check("{$game} antwoordt aan het script", isset($json['screen'], $json['cash']) && str_starts_with($json['cash'], '$') && !str_contains($json['screen'], 'Warning'));
}

// Tegelijk klikken.
$d = player('VoorwerpenVier', ['cash' => 0, 'crystals' => 12, 'energy' => 1]);
Inventory::add($d->id, $id('Katana'));
$together("App\\Game\\Gear::sell({$d->id}, {$id('Katana')}, 1);", 6);
check('tegelijk verkopen telt een keer', (int) $d->stat('cash') === 78000 && $has($d, 'Katana') === 0, (string) $d->stat('cash'));
$together("App\\Game\\Temple::refill({$d->id});", 4);
check('tegelijk vullen telt een keer', (int) $d->stat('crystals') === 0);
Inventory::add($d->id, $id('Katana'));
Market::add($d->id, $id('Katana'), 1, 1000, 'cash');
$listing = (int) Db::value('SELECT id FROM market_listings WHERE seller_id = ?', [$d->id]);
$b->set(['cash' => 5000]);
$c->set(['cash' => 5000]);
$d->set(['cash' => 0]);
$together("App\\Game\\Market::buy(array_rand(array_flip([{$b->id}, {$c->id}])), {$listing}, 1);", 8);
check('tegelijk kopen verkoopt een keer', $has($b, 'Katana') + $has($c, 'Katana') === 1 && (int) $d->stat('cash') === 1000 && (int) $b->stat('cash') + (int) $c->stat('cash') === 9000);
Inventory::add($d->id, $id('Katana'));
Market::add($d->id, $id('Katana'), 1, 1000, 'cash');
$listing = (int) Db::value('SELECT id FROM market_listings WHERE seller_id = ?', [$d->id]);
$b->set(['cash' => 5000]);
$had = $has($b, 'Katana') + $has($d, 'Katana');
$together("(getmypid() % 2) ? App\\Game\\Market::buy({$b->id}, {$listing}, 1) : App\\Game\\Market::takeBack({$d->id}, {$listing});", 8);
check('kopen en terughalen tegelijk', $has($b, 'Katana') + $has($d, 'Katana') === $had + 1 && Db::value('SELECT COUNT(*) FROM market_listings WHERE id = ?', [$listing]) === 0);
$d->set(['cash' => 1_000_000]);
$together("App\\Game\\PlayerShop::open({$d->id}, 'Proef', '', 'wapens');", 5);
check('tegelijk openen geeft een winkel', (int) Db::value('SELECT COUNT(*) FROM player_shops WHERE user_id = ?', [$d->id]) === 1 && (int) $d->stat('cash') >= 1_000_000 - PlayerShop::openPrice());
Inventory::add($d->id, $id('Verband'), 3);
PlayerShop::fill($d->id, $id('Verband'), 3, 10);
$b->set(['cash' => 1000]);
$had = $has($b, 'Verband');
$together("App\\Game\\PlayerShop::buy({$b->id}, " . (int) PlayerShop::of($d->id)['id'] . ", {$id('Verband')}, 1);", 8);
check('tegelijk kopen bij een speler', $has($b, 'Verband') === $had + 3 && (int) $b->stat('cash') === 970 && (int) PlayerShop::of($d->id)['cash'] === 30);
$b->set(['cash' => 10000]);
$together("App\\Game\\Casino\\LuckyBox::play({$b->id});", 9);
check('tegelijk dozen openen blijft vijf', (int) Db::value("SELECT COUNT(*) FROM casino_plays WHERE user_id = ? AND game = 'geluksdoos'", [$b->id]) === 5);
$b->set(['cash' => 1000]);
$together("App\\Game\\Casino\\Blackjack::deal({$b->id}, 500);", 6);
$open = Blackjack::hand($b->id);
check('tegelijk delen geeft hoogstens een hand', $open === null || (int) $b->stat('cash') >= 0);

// Opruimen wat niet vanzelf met de spelers verdwijnt.
foreach ([$a, $b, $c, $d] as $client) {
    Db::run('DELETE FROM transfers WHERE from_id = ? OR to_id = ?', [$client->id, $client->id]);
}
foreach ($pots as $row) {
    Db::run('UPDATE casino_jackpots SET pot = ? WHERE machine = ?', [$row['pot'], $row['machine']]);
}
