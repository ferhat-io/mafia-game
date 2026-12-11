<?php

/**
 * Cijfers voor de voorpagina van het beheer.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game\Admin;

use App\Core\Db;

final class Overview
{
    /** @return array<string, int> */
    public static function players(): array
    {
        $online = (int) config('online_minutes');

        return array_map(intval(...), Db::row(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(last_seen_at > NOW() - INTERVAL {$online} MINUTE), 0) AS online,
                    COALESCE(SUM(last_seen_at >= CURDATE()), 0) AS today,
                    COALESCE(SUM(created_at > NOW() - INTERVAL 7 DAY), 0) AS new_week
             FROM users WHERE role <> 'npc'",
        ));
    }

    /** @return array<string, int> al het geld van echte spelers, bendes en bedrijven */
    public static function money(): array
    {
        return array_map(intval(...), Db::row(
            "SELECT (SELECT COALESCE(SUM(p.cash), 0) FROM players p JOIN users u ON u.id = p.user_id WHERE u.role <> 'npc') AS cash,
                    (SELECT COALESCE(SUM(COALESCE(p.bank, 0) + COALESCE(p.cyber_bank, 0)), 0) FROM players p JOIN users u ON u.id = p.user_id WHERE u.role <> 'npc') AS bank,
                    (SELECT COALESCE(SUM(cash), 0) FROM gangs) AS gangs,
                    (SELECT COALESCE(SUM(cash), 0) FROM companies) AS companies,
                    (SELECT COALESCE(SUM(p.crystals), 0) FROM players p JOIN users u ON u.id = p.user_id WHERE u.role <> 'npc') AS crystals",
        ));
    }

    /** @return list<array> */
    public static function newest(int $limit = 6): array
    {
        return Db::all("SELECT u.id, u.username, u.avatar, u.created_at, u.register_ip, p.level FROM users u JOIN players p ON p.user_id = u.id WHERE u.role <> 'npc' ORDER BY u.id DESC LIMIT {$limit}");
    }
}
