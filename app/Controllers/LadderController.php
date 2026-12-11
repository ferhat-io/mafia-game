<?php

/**
 * De vechtladders bekijken en meedoen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Flash, View};
use App\Game\{Ladder, Player};

final class LadderController
{
    public function index(): void
    {
        $player = Auth::player();
        $ladders = Ladder::all();
        $mine = Ladder::membership($player->id);
        $fitting = array_find($ladders, static fn (array $l): bool => Ladder::fits($l, $player->level)) ?? array_first($ladders);
        $id = (int) ($_GET['ladder'] ?? $mine['ladder_id'] ?? $fitting['id']);
        $ladder = $ladders[$id] ?? $fitting;
        View::page('straat/ladder', [
            'title' => 'Vechtladder',
            'ladders' => $ladders,
            'ladder' => $ladder,
            'mine' => $mine,
            'ranking' => Ladder::ranking((int) $ladder['id']),
            'results' => Ladder::lastResults((int) $ladder['id']),
            'seconds' => Ladder::secondsLeft(),
        ]);
    }

    public function join(): void
    {
        $ladder = Ladder::all()[(int) input('ladder')] ?? null;
        if ($ladder === null) {
            redirect('/ladder');
        }
        $reason = Player::act(Auth::player()->id, static fn (Player $p): ?string => Ladder::join($p, $ladder));
        Flash::add($reason === null ? 'good' : 'info', $reason ?? "Je doet mee met de {$ladder['name']}. Versla andere spelers op deze ladder om te stijgen.");
        redirect("/ladder?ladder={$ladder['id']}");
    }
}
