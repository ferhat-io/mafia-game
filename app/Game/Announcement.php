<?php

/**
 * Aankondigingen van de crew, met een teller voor ongelezen berichten.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class Announcement
{
    public static function count(): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM announcements');
    }

    /** @return list<array> */
    public static function all(string $limit): array
    {
        return Db::all("SELECT * FROM announcements ORDER BY id DESC {$limit}");
    }

    /** Aantal aankondigingen dat de speler nog niet zag, voor de teller in het menu. */
    public static function unread(int $playerId): int
    {
        return (int) Db::value(
            'SELECT COUNT(*) FROM users u
             JOIN announcements a ON a.created_at >= u.created_at
             LEFT JOIN announcement_reads r ON r.user_id = u.id
             WHERE u.id = ? AND a.id > COALESCE(r.last_id, 0)',
            [$playerId],
        );
    }

    public static function markRead(int $playerId): void
    {
        $last = Db::value('SELECT MAX(id) FROM announcements');
        if ($last !== null) {
            Db::run('INSERT INTO announcement_reads (user_id, last_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE last_id = VALUES(last_id)', [$playerId, $last]);
        }
    }

    /** @return int|string nummer, of de reden waarom het niet kan */
    public static function publish(int $authorId, string $title, string $body): int|string
    {
        if (mb_strlen($title) < 3 || mb_strlen($body) < 5) {
            return 'Schrijf een titel en een tekst';
        }

        return Db::insert('INSERT INTO announcements (title, body, author_id, created_at) VALUES (?, ?, ?, NOW())', [$title, $body, $authorId]);
    }

    public static function remove(int $id): void
    {
        Db::run('DELETE FROM announcements WHERE id = ?', [$id]);
    }
}
