<?php

/**
 * Een lijfwacht inhuren met geld of kristallen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Flash, View};
use App\Game\{Bodyguard, Player};

final class BodyguardController
{
    public function index(): void
    {
        View::page('straat/lijfwacht', ['title' => 'Lijfwacht', 'hours' => config('straat.bodyguard.hours')]);
    }

    public function hire(): void
    {
        $hours = (int) input('uren');
        $crystals = input('met') === 'kristallen';
        if (!in_array($hours, config('straat.bodyguard.hours'), true)) {
            redirect('/lijfwacht');
        }

        Player::act(Auth::player()->id, static function (Player $player) use ($hours, $crystals): void {
            if (!Bodyguard::fits($player, $hours)) {
                Flash::add('info', 'Langer dan ' . config('straat.bodyguard.max_hours') . ' uur op voorhand werkt geen enkele lijfwacht.');

                return;
            }
            if ($crystals) {
                $paid = $player->crystals >= Bodyguard::crystals($hours);
                $player->crystals -= $paid ? Bodyguard::crystals($hours) : 0;
            } else {
                $paid = $player->pay(Bodyguard::cash($player, $hours));
            }
            if (!$paid) {
                Flash::add('bad', $crystals ? 'Je hebt te weinig kristallen.' : 'Je hebt te weinig geld.');

                return;
            }
            Bodyguard::extend($player, $hours);
            Flash::add('good', "Je lijfwacht blijft {$hours} uur aan je zijde. Wie je aanvalt, belandt in het ziekenhuis.");
        });
        redirect('/lijfwacht');
    }
}
