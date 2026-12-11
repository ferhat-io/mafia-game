<?php

/**
 * Contacten, vrienden, zwarte lijst en gedempte spelers.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\{Db, Pager};

final class Contacts
{
    /** Zet een speler op een lijst; false als hij er al op staat. */
    public static function add(int $ownerId, int $otherId, ContactKind $kind, string $note = ''): bool
    {
        return Db::transaction(static function () use ($ownerId, $otherId, $kind, $note): bool {
            // Iemand is vriend of vijand, nooit allebei.
            $opposite = match ($kind) {
                ContactKind::Friend => ContactKind::Blocked,
                ContactKind::Blocked => ContactKind::Friend,
                default => null,
            };
            if ($opposite !== null) {
                self::remove($ownerId, $otherId, $opposite);
            }

            return Db::run(
                'INSERT IGNORE INTO player_contacts (user_id, other_id, kind, note, created_at) VALUES (?, ?, ?, ?, NOW())',
                [$ownerId, $otherId, $kind->value, $note],
            )->rowCount() === 1;
        });
    }

    public static function remove(int $ownerId, int $otherId, ContactKind $kind): bool
    {
        return Db::run('DELETE FROM player_contacts WHERE user_id = ? AND other_id = ? AND kind = ?', [$ownerId, $otherId, $kind->value])->rowCount() === 1;
    }

    public static function note(int $ownerId, int $otherId, ContactKind $kind, string $note): void
    {
        Db::run('UPDATE player_contacts SET note = ? WHERE user_id = ? AND other_id = ? AND kind = ?', [$note, $ownerId, $otherId, $kind->value]);
    }

    public static function has(int $ownerId, int $otherId, ContactKind $kind): bool
    {
        return Db::value('SELECT 1 FROM player_contacts WHERE user_id = ? AND other_id = ? AND kind = ?', [$ownerId, $otherId, $kind->value]) !== null;
    }

    /** @return list<string> op welke lijsten van de eigenaar deze speler staat */
    public static function kinds(int $ownerId, int $otherId): array
    {
        return array_column(Db::all('SELECT kind FROM player_contacts WHERE user_id = ? AND other_id = ?', [$ownerId, $otherId]), 'kind');
    }

    public static function count(int $ownerId, ContactKind $kind): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM player_contacts WHERE user_id = ? AND kind = ?', [$ownerId, $kind->value]);
    }

    /** Hoeveel spelers deze speler op hun lijst hebben. */
    public static function countAdded(int $otherId, ContactKind $kind): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM player_contacts WHERE other_id = ? AND kind = ?', [$otherId, $kind->value]);
    }

    /** @return list<array> */
    public static function list(int $ownerId, ContactKind $kind, ?Pager $pager = null): array
    {
        return Db::all(
            'SELECT u.id, u.username, u.avatar, u.last_seen_at, p.level, p.cash, p.vip_until, c.name AS city, g.tag, k.note
             FROM player_contacts k
             JOIN users u ON u.id = k.other_id
             JOIN players p ON p.user_id = u.id
             JOIN cities c ON c.id = p.city_id
             LEFT JOIN gangs g ON g.id = p.gang_id
             WHERE k.user_id = ? AND k.kind = ? ORDER BY u.username ' . ($pager?->limit() ?? ''),
            [$ownerId, $kind->value],
        );
    }

    /** @return list<string> namen om uit te kiezen bij een nieuw bericht */
    public static function names(int $ownerId): array
    {
        return array_column(Db::all(
            "SELECT DISTINCT u.username FROM player_contacts k JOIN users u ON u.id = k.other_id WHERE k.user_id = ? AND k.kind IN ('contact', 'friend') ORDER BY u.username",
            [$ownerId],
        ), 'username');
    }

    /** @return list<array{username: string, total: int}> wie op de meeste lijsten staat */
    public static function top(ContactKind $kind, int $limit = 5): array
    {
        return Db::all(
            "SELECT u.username, COUNT(*) AS total FROM player_contacts k JOIN users u ON u.id = k.other_id WHERE k.kind = ? GROUP BY u.id, u.username ORDER BY total DESC, u.username LIMIT {$limit}",
            [$kind->value],
        );
    }
}
