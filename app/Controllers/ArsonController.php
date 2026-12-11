<?php

/**
 * Een huis in brand steken.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Flash, View};
use App\Game\{Arson, Player, Target};

final class ArsonController
{
    public function show(string $name): void
    {
        $player = Auth::player();
        $target = $this->target($name, $player);
        View::page('straat/brandstichting', [
            'title' => 'Brandstichting',
            'target' => $target,
            'lock' => $target->arsonLock($player),
            'chance' => Arson::chance($player, $target->level),
            'cost' => Arson::cost($target->level),
            'protected' => Target::named($player->name, $player)->newbieSeconds,
        ]);
    }

    public function light(string $name): void
    {
        $player = Auth::player();
        $target = $this->target($name, $player);
        if ($target->id === $player->id) {
            flash_to('/aanvallen', 'info', 'Je eigen huis in brand steken helpt niemand.');
        }

        Player::actBoth($player->id, $target->id, static function (Player $me, Player $them): void {
            $lock = Target::locked($them->id, $me)->arsonLock($me);
            if ($lock !== null || !$me->pay(Arson::cost($them->level))) {
                Flash::add('info', 'Dat kan nu niet: ' . lcfirst($lock ?? 'je hebt te weinig geld') . '.');

                return;
            }
            [$success, $text] = Arson::light($me, $them);
            Flash::add($success ? 'good' : 'bad', $text);
        });
        redirect('/brandstichting/' . rawurlencode($target->name));
    }

    private function target(string $name, Player $player): Target
    {
        $target = Target::named($name, $player);
        if ($target === null) {
            http_response_code(404);
            View::page('not-found', ['title' => 'Niet gevonden']);
            exit;
        }

        return $target;
    }
}
