<?php

/**
 * Cijfers over het hele spel.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class Statistics
{
    /** @return array<string, int> */
    public static function players(): array
    {
        return self::row(
            "SELECT COUNT(*) AS total, SUM(u.gender = 'male') AS male, SUM(u.gender = 'female') AS female,
                    SUM(u.last_seen_at > NOW() - INTERVAL 1 DAY) AS today, SUM(u.created_at > NOW() - INTERVAL 7 DAY) AS fresh,
                    SUM(p.vip_until > NOW()) AS vip, SUM(p.jail_until > NOW()) AS jailed, SUM(p.hospital_until > NOW()) AS injured,
                    SUM(p.travel_until > NOW()) AS travelling, MAX(p.level) AS top_level, AVG(p.level) AS level,
                    SUM(p.fights_won) AS fights
             FROM users u JOIN players p ON p.user_id = u.id WHERE u.role <> 'npc'",
        );
    }

    /** @return array<string, int> */
    public static function money(): array
    {
        return self::row(
            "SELECT SUM(p.cash) AS cash, AVG(p.cash) AS cash_avg, SUM(p.bank) AS bank, AVG(p.bank) AS bank_avg, COUNT(p.bank) AS accounts,
                    SUM(p.cyber_bank) AS cyber, SUM(p.crystals) AS crystals, AVG(p.crystals) AS crystals_avg
             FROM users u JOIN players p ON p.user_id = u.id WHERE u.role <> 'npc'",
        );
    }

    /** @return array<string, int> */
    public static function activity(): array
    {
        return self::row(
            "SELECT (SELECT COUNT(*) FROM crime_attempts) AS crimes,
                    (SELECT COUNT(*) FROM crime_attempts WHERE outcome = 'success') AS crimes_won,
                    (SELECT COUNT(*) FROM crime_attempts WHERE outcome = 'jailed') AS crimes_jailed,
                    (SELECT SUM(cash) FROM crime_attempts) AS loot,
                    (SELECT COUNT(*) FROM messages) AS messages,
                    (SELECT COUNT(*) FROM player_events) AS events,
                    (SELECT SUM(quantity) FROM inventory) AS items,
                    (SELECT COUNT(*) FROM profile_comments) AS comments,
                    (SELECT COUNT(*) FROM player_contacts WHERE kind = 'friend') AS friends,
                    (SELECT COUNT(*) FROM gangs) AS gangs",
        );
    }

    /** @return list<array{name: string, total: int}> spelers per stad */
    public static function cities(): array
    {
        return Db::all("SELECT c.name, COUNT(u.id) AS total FROM cities c LEFT JOIN players p ON p.city_id = c.id LEFT JOIN users u ON u.id = p.user_id AND u.role <> 'npc' GROUP BY c.id, c.name ORDER BY total DESC, c.id");
    }

    private static function row(string $sql): array
    {
        return array_map(static fn (mixed $v): int => (int) round((float) $v), Db::row($sql));
    }
}
