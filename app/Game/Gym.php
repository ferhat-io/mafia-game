<?php

/**
 * Trainen in de sportschool.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

final class Gym
{
    /** Traint een eigenschap en geeft de winst terug; in de cel is die half. */
    public static function train(Player $player, Stat $stat, int $energy): float
    {
        $gain = 0.0;
        for ($i = 0; $i < $energy; $i++) {
            $gain += random_int(1, 3) / random_int(800, 1000) * random_int(800, 1000) * (($player->will + 20) / 150);
            $player->will = max(0, $player->will - random_int(1, 3));
        }
        if ($player->jailSeconds > 0) {
            $gain /= 2;
        }
        $player->energy -= $energy;
        $player->{$stat->value} += $gain;

        return $gain;
    }
}
