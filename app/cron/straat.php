<?php

/**
 * Taken van de straat: beurten bijvullen en de ladderprijs uitbetalen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

use App\Game\{Ladder, Street};

return [
    'straat.beurten' => [60, static function (): void {
        Street::refill();
    }],
    'straat.ladder' => [300, static function (): void {
        Ladder::settle();
    }],
];
