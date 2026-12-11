<?php

/**
 * Een lijfwacht inhuren.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

final class Bodyguard
{
    public static function cash(Player $player, int $hours): int
    {
        return $hours * $player->level * config('straat.bodyguard.cash_per_level');
    }

    public static function crystals(int $hours): int
    {
        return $hours * config('straat.bodyguard.crystals');
    }

    /** Past deze tijd nog bij wat de speler al heeft? */
    public static function fits(Player $player, int $hours): bool
    {
        return $player->bodyguardSeconds + $hours * 3600 <= config('straat.bodyguard.max_hours') * 3600;
    }

    /** Verlengt de bescherming (binnen Player::act). */
    public static function extend(Player $player, int $hours): void
    {
        $player->bodyguardUntil = date('Y-m-d H:i:s', time() + $player->bodyguardSeconds + $hours * 3600);
    }
}
