<?php

/**
 * Tegenstanders uitdagen in de vechttent.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Flash, View};
use App\Game\{Combat, Fight, Fighter, Player, TentFighter};

final class TentController
{
    public function index(): void
    {
        $player = Auth::player();
        $me = Fighter::fromPlayer($player);
        $fighters = TentFighter::all($player->id);
        View::page('straat/vechttent', [
            'title' => 'Vechttent',
            'fighters' => array_map(static fn (TentFighter $f): array => [$f, Combat::estimate($me, $f->fighter())], $fighters),
            'lock' => Fight::unfit($player),
            'cost' => Fight::energyCost($player),
        ]);
    }

    public function challenge(string $id): void
    {
        $fight = Player::act(Auth::player()->id, static function (Player $player) use ($id): ?int {
            $fighter = TentFighter::find((int) $id, $player->id);
            $lock = match (true) {
                $fighter === null => 'Deze vechter is vertrokken',
                $fighter->isBeaten => "Je hebt {$fighter->name} al verslagen",
                default => Fight::unfit($player),
            };
            if ($lock !== null) {
                Flash::add('info', "{$lock}.");

                return null;
            }

            return Fight::challenge($player, $fighter);
        });
        redirect($fight === null ? '/vechttent' : "/gevecht/{$fight}");
    }
}
