<?php

/**
 * Winst in eigenschappen, geld of kristallen uit werk en school.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

final class Gains
{
    private const array LABELS = [
        'strength' => 'kracht', 'agility' => 'snelheid', 'guardSkill' => 'verdediging', 'labour' => 'werkkracht',
        'iq' => 'IQ', 'robSkill' => 'roofkunst', 'crystals' => 'kristallen',
    ];

    /** @param array<string, int|float> $gains eigenschap van Player => hoeveel */
    public static function apply(Player $player, array $gains, int $times = 1): void
    {
        foreach ($gains as $stat => $amount) {
            $player->$stat += is_int($player->$stat) ? (int) ($amount * $times) : $amount * $times;
        }
    }

    /** Leesbare opsomming: 20 werkkracht en 3 IQ. */
    public static function text(array $gains, int $times = 1): string
    {
        $parts = [];
        foreach (array_filter($gains) as $stat => $amount) {
            $parts[] = $stat === 'cash' ? cash($amount * $times) : self::number($amount * $times) . ' ' . self::LABELS[$stat];
        }
        $last = array_pop($parts);

        return $parts === [] ? (string) $last : implode(', ', $parts) . ' en ' . $last;
    }

    public static function label(string $stat): string
    {
        return self::LABELS[$stat];
    }

    private static function number(int|float $value): string
    {
        return floor($value) == $value ? num($value) : number_format($value, 1, ',', '.');
    }
}
