<?php

/**
 * Wachttijd in gewone taal.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

final class Duration
{
    /** Bijvoorbeeld "34 min" of "2 uur en 5 min". */
    public static function text(int $seconds): string
    {
        $minutes = max(1, (int) ceil($seconds / 60));
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return match (true) {
            $hours === 0 => "{$minutes} min",
            $hours >= 24 => intdiv($hours, 24) === 1 ? '1 dag' : intdiv($hours, 24) . ' dagen',
            $rest === 0 || $hours >= 6 => "{$hours} uur",
            default => "{$hours} uur en {$rest} min",
        };
    }
}
