<?php

/**
 * Taken van de bendes: klussen uitvoeren en bendes zonder leider herstellen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

use App\Game\{GangCrime, GangMembers};

return [
    'bendes.misdaden' => [60, static function (): void {
        GangCrime::settle();
    }],
    'bendes.herstel' => [3600, static function (): void {
        GangMembers::repair();
    }],
];
