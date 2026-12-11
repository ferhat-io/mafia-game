<?php

/**
 * Trekt eerlijk uit een lijst met kansen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game\Casino;

final class Wheel
{
    /** @param array<string, int> $weights sleutel => gewicht */
    public static function pick(array $weights): string
    {
        $roll = random_int(1, max(1, array_sum($weights)));
        foreach ($weights as $key => $weight) {
            $roll -= $weight;
            if ($roll <= 0) {
                return (string) $key;
            }
        }

        return (string) array_key_last($weights);
    }
}
