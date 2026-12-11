<?php

/**
 * Trainen in de sportschool.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Flash, View};
use App\Game\{Gym, Player, Stat};

final class GymController
{
    public function index(): void
    {
        View::page('gym', ['title' => 'Sportschool', 'stats' => Stat::cases()]);
    }

    public function train(): void
    {
        $stat = Stat::tryFrom(input('stat'));
        $energy = (int) input('energy');
        if ($stat === null || $energy < 1) {
            Flash::add('info', 'Kies wat je wil trainen en hoeveel energie je wil gebruiken.');
            redirect('/sportschool');
        }

        Player::act(Auth::player()->id, static function (Player $player) use ($stat, $energy): void {
            if ($player->hospitalSeconds > 0 || $player->travelSeconds > 0) {
                Flash::add('info', $player->blocked['text'] . ' en kan nu niet trainen.');
            } elseif ($energy > $player->energy) {
                Flash::add('info', "Je hebt maar {$player->energy} energie.");
            } else {
                $gain = number_format(Gym::train($player, $stat, $energy), 2, ',', '.');
                Flash::add('good', "{$stat->done()} Je wint {$gain} " . strtolower($stat->label()) . '.');
            }
        });

        redirect('/sportschool');
    }
}
