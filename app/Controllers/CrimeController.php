<?php

/**
 * Misdaden bekijken en plegen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Flash, View};
use App\Game\{Crime, Outcome, Player};

final class CrimeController
{
    public function index(): void
    {
        $crimes = Crime::all();
        $groups = [];
        foreach ($crimes as $crime) {
            $groups[$crime->groupId]['name'] = $crime->group;
            $groups[$crime->groupId]['icon'] = $crime->icon;
            $groups[$crime->groupId]['crimes'][] = $crime;
        }

        $picked = array_find($crimes, static fn (Crime $c): bool => $c->id === (int) ($_GET['c'] ?? 0)) ?? array_first($crimes);
        $group = (int) ($_GET['g'] ?? 0);

        View::page('crimes', [
            'title' => 'Misdaden',
            'groups' => $groups,
            'picked' => $picked,
            'hasPick' => isset($_GET['c']),
            'groupId' => isset($groups[$group]) ? $group : $picked->groupId,
        ]);
    }

    public function commit(string $id): void
    {
        $crime = Crime::find((int) $id);
        if ($crime === null) {
            redirect('/misdaden');
        }

        Player::act(Auth::player()->id, static function (Player $player) use ($crime): void {
            $reason = $crime->locked($player);
            if ($reason !== null) {
                Flash::add('info', "{$crime->name} kan nu niet: " . lcfirst($reason) . '.');

                return;
            }
            [$outcome, $text] = $crime->commit($player);
            match ($outcome) {
                Outcome::Success => Flash::add('good', "{$text} Je verdient {$crime->reward()}."),
                Outcome::Failed => Flash::add('info', "{$text} Geen buit, maar je bent wel weggekomen."),
                Outcome::Jailed => Flash::add('bad', "{$text} Je zit {$crime->jailMinutes} minuten in de cel."),
            };
        });

        redirect("/misdaden?c={$crime->id}");
    }
}
