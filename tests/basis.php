<?php

/**
 * Basis: inloggen, misdaden, sportschool, cel en voorwerpen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

require __DIR__ . '/lib.php';

use App\Core\Db;
use App\Game\{Inventory, Item, Player};

$a = player('BasisEen', ['brave' => 5, 'will' => 100]);
foreach (['/', '/stad', '/misdaden', '/misdaden?c=5', '/sportschool'] as $path) {
    check("{$path} laadt", $a->get($path)->status === 200);
}
check('onbekend pad geeft 404', $a->get('/bestaat-niet')->status === 404);
check('zonder sleutel geweigerd', str_contains($a->post('/misdaden/1', [], false)->flash(), 'verlopen'));

$before = (int) $a->stat('brave');
$a->post('/misdaden/1');
check('misdaad kost lef', (int) $a->stat('brave') === $before - 1, $a->flash());
check('melding na misdaad', $a->flash() !== '');

$a->set(['jail_until' => date('Y-m-d H:i:s', time() + 120), 'jail_reason' => 'Test']);
check('in de cel geen misdaad', str_contains($a->post('/misdaden/1')->flash(), 'cel'));
check('status toont de cel', str_contains($a->get('/')->text(), 'Je zit in de cel'));
$a->set(['jail_until' => null]);

$a->set(['energy' => 10]);
$a->post('/sportschool', ['stat' => 'strength', 'energy' => '4']);
check('trainen kost energie', (int) $a->stat('energy') === 6, $a->flash());
check('te veel energie geweigerd', str_contains($a->post('/sportschool', ['stat' => 'strength', 'energy' => '99'])->flash(), 'maar'));

// Alleen gewijzigde kolommen worden bewaard.
Player::act($a->id, static function (Player $p) use ($a): void {
    Db::run('UPDATE players SET crystals = 77 WHERE user_id = ?', [$a->id]);
    $p->cash += 5;
});
check('wijziging naast act blijft staan', (int) $a->stat('crystals') === 77);

$b = player('BasisTwee', ['cash' => 500]);
Player::actBoth($b->id, $a->id, static function (Player $from, Player $to): void {
    if ($from->pay(200)) {
        $to->cash += 200;
    }
});
check('betalen tussen twee spelers', (int) $b->stat('cash') === 300);

$food = array_find(Item::all(), static fn (Item $i): bool => $i->name === 'Hamburger');
Inventory::add($a->id, $food->id, 2);
check('voorwerp weg', Inventory::remove($a->id, $food->id) && Inventory::quantity($a->id, $food->id) === 1);
check('niet meer dan je hebt', !Inventory::remove($a->id, $food->id, 5));
$a->set(['energy' => 11]);
Player::act($a->id, static fn (Player $p) => $food->applyTo($p));
check('eten gaat niet boven het maximum', (int) $a->stat('energy') === 12);
