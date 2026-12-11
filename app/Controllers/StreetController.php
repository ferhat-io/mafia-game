<?php

/**
 * De achterbuurt doorzoeken.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Flash, View};
use App\Game\{Player, Street};

final class StreetController
{
    public function index(): void
    {
        $player = Auth::player();
        View::page('straat/achterbuurt', [
            'title' => 'Achterbuurt',
            'places' => Street::places(),
            'today' => Street::today($player->id),
            'recent' => Street::recent($player->id),
        ]);
    }

    public function search(): void
    {
        $key = input('plek');
        if (!isset(Street::places()[$key])) {
            redirect('/straat');
        }

        Player::act(Auth::player()->id, static function (Player $player) use ($key): void {
            if ($player->blocked !== null) {
                Flash::add('info', $player->blocked['text'] . '. Dat kan nu niet.');
            } elseif ($player->streetTurns < 1) {
                Flash::add('info', 'Je hebt vandaag alles doorzocht. Kom morgen terug.');
            } else {
                [$outcome, $text] = Street::search($player, $key);
                Flash::add(match ($outcome) {
                    'nothing' => 'info',
                    'jail', 'hospital' => 'bad',
                    default => 'good',
                }, $text);
            }
        });
        redirect('/straat');
    }
}
