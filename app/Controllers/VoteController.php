<?php

/**
 * Stemmen op toplijsten voor een beloning.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Flash, View};
use App\Game\{Player, VoteSite};

final class VoteController
{
    public function index(): void
    {
        View::page('gemeenschap/stemmen', ['title' => 'Stemmen', 'sites' => VoteSite::all(), 'claimed' => VoteSite::claimedToday(Auth::player()->id)]);
    }

    public function vote(string $key): void
    {
        $site = VoteSite::find($key) ?? flash_to('/stemmen', 'info', 'Deze stemsite bestaat niet.');
        if (!Player::act(Auth::player()->id, static fn (Player $p): bool => $site->claim($p))) {
            flash_to('/stemmen', 'info', "Je stemde vandaag al op {$site->name}. Morgen kan het opnieuw.");
        }
        Flash::add('good', "Bedankt voor je stem op {$site->name}. Je krijgt: {$site->rewardText()}.");
        redirect($site->url);
    }
}
