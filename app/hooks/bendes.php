<?php

/**
 * Bendes reageren op gevechten tussen spelers.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

use App\Game\GangWar;

return [
    'fight.won' => GangWar::fightWon(...),
];
