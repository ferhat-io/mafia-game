<?php

/**
 * Rekent een gevecht in een keer uit.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

final class Combat
{
    /** Gemiddelde klap: hoe meer aanval tegenover weerstand, hoe harder. */
    public static function damage(Fighter $from, Fighter $to): float
    {
        $normal = config('straat.fight.hit_damage') * ($from->healthMax + $to->healthMax) / 2;

        // De wortel houdt het spannend: dubbel zo sterk is niet dubbel zo hard.
        return $normal * sqrt($from->attack() / $to->defence());
    }

    /** Raakkans in procent: wie sneller is, raakt vaker. */
    public static function hitChance(Fighter $from, Fighter $to): int
    {
        $chance = config('straat.fight.hit_chance') * sqrt(max(1, $from->agility) / max(1, $to->agility));

        return (int) max(config('straat.fight.hit_min'), min(config('straat.fight.hit_max'), $chance));
    }

    /** Inschatting voor $me: hoeveel keer sneller de ander valt dan jij (1 is gelijk). */
    public static function edge(Fighter $me, Fighter $other): float
    {
        $mine = self::damage($me, $other) * self::hitChance($me, $other) / max(1, $other->health);
        $theirs = self::damage($other, $me) * self::hitChance($other, $me) / max(1, $me->health);

        return $mine / $theirs;
    }

    /** @return array{string, string} hoe sterk de ander is, in woorden en kleur */
    public static function estimate(Fighter $me, Fighter $other): array
    {
        $edge = self::edge($me, $other);

        return match (true) {
            $edge >= 2 => ['Veel zwakker', 'text-money'],
            $edge >= 1.2 => ['Zwakker', 'text-money'],
            $edge >= 0.83 => ['Even sterk', 'text-gold'],
            $edge >= 0.5 => ['Sterker', 'text-blood-400'],
            default => ['Veel sterker', 'text-blood-400'],
        };
    }

    /**
     * Vecht tot er een valt; 0 is de aanvaller, 1 de verdediger.
     *
     * @return array{winner: ?int, report: array} winnaar (null is gelijkspel) en het verslag
     */
    public static function run(Fighter $attacker, Fighter $defender): array
    {
        $sides = [$attacker, $defender];
        $left = [$attacker->health, $defender->health];
        // Wie sneller is, slaat vaker als eerste.
        $total = max(2, (int) round($attacker->agility + $defender->agility));
        $first = random_int(1, $total) <= $attacker->agility ? 0 : 1;
        $rounds = [];
        $winner = null;

        for ($round = 1; $round <= config('straat.fight.max_rounds') && $winner === null; $round++) {
            foreach ([$first, 1 - $first] as $side) {
                [$from, $to] = [$sides[$side], $sides[1 - $side]];
                $damage = 0;
                $critical = false;
                if (random_int(1, 100) <= self::hitChance($from, $to)) {
                    $critical = random_int(1, 100) <= config('straat.fight.critical_chance');
                    $damage = max(1, (int) round(self::damage($from, $to) * random_int(70, 130) / 100 * ($critical ? 2 : 1)));
                }
                $left[1 - $side] = max(0, $left[1 - $side] - $damage);
                $rounds[] = [$round, $side, $from->weapons === [] ? 'Vuisten' : $from->weapons[array_rand($from->weapons)], $damage, $critical, $left[1 - $side]];
                if ($left[1 - $side] === 0) {
                    $winner = $side;
                    break;
                }
            }
        }

        return ['winner' => $winner, 'report' => [
            'names' => [$attacker->name, $defender->name],
            'start' => [$attacker->health, $defender->health],
            'max' => [$attacker->healthMax, $defender->healthMax],
            'left' => $left,
            'rounds' => $rounds,
        ]];
    }
}
