<?php

/**
 * Afloop van een misdaad.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

enum Outcome: string
{
    case Success = 'success';
    case Failed = 'failed';
    case Jailed = 'jailed';
}
