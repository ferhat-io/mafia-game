<?php

/**
 * Een huurmoordenaar op iemand afsturen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class HitJob
{
    public static function cost(int $level, bool $anonymous): int
    {
        return $level * config('straat.hit.per_level') + ($anonymous ? config('straat.hit.anonymous') : 0);
    }

    /** Voert de opdracht uit, betaald en wel (binnen Player::actBoth); false als een lijfwacht ingreep. */
    public static function carryOut(Player $me, Player $target, bool $anonymous): bool
    {
        $minutes = $target->bodyguardSeconds > 0 ? 0 : random_int(...config('straat.hit.minutes'));
        Db::run(
            'INSERT INTO hit_jobs (user_id, target_id, cost, is_anonymous, minutes, created_at) VALUES (?, ?, ?, ?, ?, NOW())',
            [$me->id, $target->id, self::cost($target->level, $anonymous), (int) $anonymous, $minutes],
        );
        if ($minutes === 0) {
            Player::event($target->id, 'shield', 'Je lijfwacht hield een huurmoordenaar tegen.' . ($anonymous ? '' : " {$me->name} had hem gestuurd."));

            return false;
        }
        $by = $anonymous ? 'een onbekende' : $me->name;
        $target->hospital($minutes, "Neergeschoten in opdracht van {$by}");
        Player::event($target->id, 'crosshair', "Een huurmoordenaar schoot je neer in opdracht van {$by}. Je ligt {$minutes} minuten in het ziekenhuis.");

        return true;
    }

    /** @return list<array> */
    public static function recent(int $playerId): array
    {
        return Db::all('SELECT j.*, u.username FROM hit_jobs j JOIN users u ON u.id = j.target_id WHERE j.user_id = ? ORDER BY j.id DESC LIMIT 6', [$playerId]);
    }
}
