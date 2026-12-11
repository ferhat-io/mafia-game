<?php

/**
 * Tellers en lijsten over alle spelers.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class World
{
    /** @return array{members: int, online: int, jailed: int, crimes: int} */
    public static function counts(): array
    {
        return array_map(intval(...), Db::row(
            'SELECT (SELECT COUNT(*) FROM users) AS members,
                    (SELECT COUNT(*) FROM users WHERE last_seen_at > NOW() - INTERVAL ' . (int) config('online_minutes') . ' MINUTE) AS online,
                    (SELECT COUNT(*) FROM players WHERE jail_until > NOW()) AS jailed,
                    (SELECT COUNT(*) FROM crime_attempts) AS crimes',
        ));
    }

    /** @return list<array> */
    public static function top(int $limit = 5): array
    {
        return Db::all("SELECT u.username, p.level, p.cash FROM players p JOIN users u ON u.id = p.user_id WHERE u.role <> 'npc' ORDER BY p.level DESC, p.xp DESC LIMIT {$limit}");
    }

    /** @return list<array> Wat er net in de stad gebeurde. */
    public static function news(int $limit = 6): array
    {
        return Db::all(
            "SELECT u.username, c.name AS crime, a.outcome, a.cash, a.created_at
             FROM crime_attempts a JOIN users u ON u.id = a.user_id JOIN crimes c ON c.id = a.crime_id
             ORDER BY a.created_at DESC LIMIT {$limit}",
        );
    }

    /** @return list<array> */
    public static function events(int $playerId, int $limit = 4): array
    {
        return Db::all("SELECT icon, message, created_at FROM player_events WHERE user_id = ? ORDER BY id DESC LIMIT {$limit}", [$playerId]);
    }
}
