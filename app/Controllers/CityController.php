<?php

/**
 * De stad: elke plek een tegel.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, View};
use App\Game\{Crime, World};

final class CityController
{
    public function index(): void
    {
        $player = Auth::player();
        View::page('city', [
            'title' => $player->city,
            'counts' => World::counts(),
            'openCrimes' => count(array_filter(Crime::all(), static fn (Crime $c): bool => $c->locked($player) === null)),
        ]);
    }
}
