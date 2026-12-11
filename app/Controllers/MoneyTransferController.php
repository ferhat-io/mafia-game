<?php

/**
 * Geld en kristallen sturen naar een speler.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Flash, View};
use App\Game\{MoneyTransfer, Player};

final class MoneyTransferController
{
    use RunsRule;

    public function show(string $name): void
    {
        $to = $this->receiver($name);
        View::page('werk/transfer', ['title' => "Stuur naar {$to->name}", 'to' => $to, 'recent' => MoneyTransfer::recent(Auth::player()->id)]);
    }

    public function send(string $name): void
    {
        $to = $this->receiver($name);
        $kind = input('kind') === 'crystals' ? 'crystals' : 'cash';
        Flash::add(...Player::actBoth(Auth::player()->id, $to->id, static fn (Player $from, Player $to): array => MoneyTransfer::send($from, $to, $kind, amount('amount'))));
        redirect('/overmaken/' . rawurlencode($to->name));
    }

    private function receiver(string $name): Player
    {
        $to = Player::named($name) ?? $this->missing();
        if ($to->id === Auth::player()->id) {
            flash_to('/bank', 'info', 'Geld naar jezelf sturen heeft geen zin.');
        }

        return $to;
    }
}
