<?php

/**
 * Een huurmoordenaar inhuren.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Flash, View};
use App\Game\{HitJob, Player, Target};

final class HitJobController
{
    public function index(): void
    {
        $player = Auth::player();
        $name = is_string($_GET['naam'] ?? null) ? trim($_GET['naam']) : '';
        $target = $name === '' ? null : Target::named($name, $player);
        View::page('straat/huurmoordenaar', [
            'title' => 'Huurmoordenaar',
            'name' => $name,
            'target' => $target,
            'lock' => $target?->hitLock($player),
            'protected' => Target::named($player->name, $player)->newbieSeconds,
            'jobs' => HitJob::recent($player->id),
        ]);
    }

    public function order(): void
    {
        $player = Auth::player();
        $target = Target::named(input('naam'), $player);
        $anonymous = input('anoniem') === '1';
        if ($target === null) {
            flash_to('/huurmoordenaar', 'info', 'Die speler bestaat niet. Kijk de naam nog eens na.');
        }
        $back = '/huurmoordenaar?naam=' . rawurlencode($target->name);
        if ($target->id === $player->id) {
            flash_to('/huurmoordenaar', 'info', 'Je kan geen huurmoordenaar op jezelf afsturen.');
        }

        Player::actBoth($player->id, $target->id, static function (Player $me, Player $them) use ($anonymous): void {
            $lock = Target::locked($them->id, $me)->hitLock($me);
            $cost = HitJob::cost($them->level, $anonymous);
            if ($lock !== null) {
                Flash::add('info', "Dat kan nu niet. {$them->name}: " . lcfirst($lock) . '.');
            } elseif (!$me->pay($cost)) {
                Flash::add('bad', 'Je hebt te weinig geld. Deze klus kost ' . cash($cost) . '.');
            } elseif (HitJob::carryOut($me, $them, $anonymous)) {
                Flash::add('good', "De klus is geklaard voor " . cash($cost) . ". {$them->name} ligt in het ziekenhuis.");
            } else {
                Flash::add('bad', "Mislukt: {$them->name} had een lijfwacht. Je bent " . cash($cost) . ' kwijt.');
            }
        });
        redirect($back);
    }
}
