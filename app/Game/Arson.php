<?php

/**
 * Het huis van iemand in brand steken.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class Arson
{
    /** Prijs van de benzine. */
    public static function cost(int $level): int
    {
        return $level * config('straat.arson.per_level');
    }

    /** Slaagkans in procent: meer misdaadervaring helpt, een hoger level maakt het lastig. */
    public static function chance(Player $me, int $level): int
    {
        return (int) min(config('straat.arson.max_chance'), $me->crimeXp / max(1, $level ** 2) * 50 + 5);
    }

    /**
     * Steekt het huis in brand, betaald en wel (binnen Player::actBoth).
     *
     * @return array{bool, string} gelukt en tekst
     */
    public static function light(Player $me, Player $target): array
    {
        $me->energy -= config('straat.arson.energy');
        $success = random_int(1, 100) <= self::chance($me, $target->level);
        Db::run('INSERT INTO arsons (user_id, target_id, is_success, created_at) VALUES (?, ?, ?, NOW())', [$me->id, $target->id, (int) $success]);

        if ($success) {
            $lost = $target->will - (int) round($target->will * config('straat.arson.will_part'));
            $target->will -= $lost;
            $me->crimeXp += $target->level * 5;
            Player::event($target->id, 'flame', "{$me->name} stak je huis in brand. Je verliest {$lost} wil. Je huis zelf wordt hersteld.");

            return [true, "De vlammen slaan uit het dak. {$target->name} verliest " . num($lost) . ' wil.'];
        }
        Player::event($target->id, 'flame', "{$me->name} wou je huis in brand steken, maar dat mislukte.");
        if (random_int(1, 100) <= config('straat.arson.burn_chance')) {
            $minutes = random_int(...config('straat.arson.burn_minutes'));
            $me->hospital($minutes, 'Verbrand bij een brandstichting');

            return [false, "Er zat benzine op je eigen broek. Je ligt {$minutes} minuten in het ziekenhuis."];
        }
        $minutes = random_int(...config('straat.arson.jail_minutes'));
        $me->jail($minutes, 'Betrapt bij een brandstichting');

        return [false, "Je loopt buiten recht in de armen van een agent. Je zit {$minutes} minuten in de cel."];
    }
}
