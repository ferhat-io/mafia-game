<?php

/**
 * Post tussen spelers.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\{Db, Pager};

final class Mailbox
{
    private const string MINE = '((m.receiver_id = :me AND m.receiver_deleted = 0) OR (m.sender_id = :me2 AND m.sender_deleted = 0))';

    public static function unread(int $playerId): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND receiver_deleted = 0 AND read_at IS NULL', [$playerId]);
    }

    /** Waarom deze speler de ander geen post kan sturen, of null als het kan. */
    public static function locked(Player $from, Player $to): ?string
    {
        return match (true) {
            $from->id === $to->id => 'Dat ben je zelf',
            $from->mailBanUntil !== null && strtotime($from->mailBanUntil) > time() => 'Je mag geen post sturen tot ' . day($from->mailBanUntil),
            $to->role === Role::Npc => "{$to->name} leest geen post",
            Contacts::has($from->id, $to->id, ContactKind::Blocked) => "{$to->name} staat op je zwarte lijst",
            !$from->role->isStaff() && Contacts::has($to->id, $from->id, ContactKind::Blocked) => "{$to->name} wil geen post van jou",
            default => null,
        };
    }

    /** Te veel berichten in een minuut, om spam te stoppen. */
    public static function tooFast(int $playerId): bool
    {
        return (int) Db::value('SELECT COUNT(*) FROM messages WHERE sender_id = ? AND created_at > NOW() - INTERVAL 1 MINUTE', [$playerId]) >= (int) config('spelers.message.per_minute');
    }

    /** Verstuurt een bericht; een gedempte afzender telt bij de ander niet als ongelezen. */
    public static function send(int $fromId, int $toId, string $subject, string $body): int
    {
        $muted = Contacts::has($toId, $fromId, ContactKind::Muted);

        return Db::insert(
            'INSERT INTO messages (sender_id, receiver_id, subject, body, read_at, created_at) VALUES (?, ?, ?, ?, ' . ($muted ? 'NOW()' : 'NULL') . ', NOW())',
            [$fromId, $toId, $subject, $body],
        );
    }

    /** Zelfde bericht net al verstuurd (dubbel geklikt). */
    public static function isDouble(int $fromId, int $toId, string $body): bool
    {
        return Db::value('SELECT 1 FROM messages WHERE sender_id = ? AND receiver_id = ? AND body = ? AND created_at > NOW() - INTERVAL 15 SECOND', [$fromId, $toId, $body]) !== null;
    }

    public static function senders(int $playerId): int
    {
        return (int) Db::value('SELECT COUNT(DISTINCT sender_id) FROM messages WHERE receiver_id = ? AND receiver_deleted = 0', [$playerId]);
    }

    /** @return list<array> per afzender het laatste bericht en het aantal ongelezen */
    public static function inbox(int $playerId, Pager $pager): array
    {
        return Db::all(
            "SELECT m.id, m.subject, m.body, m.created_at, u.username, u.avatar, u.last_seen_at, x.unread, x.total
             FROM (SELECT sender_id, MAX(id) AS last_id, SUM(read_at IS NULL) AS unread, COUNT(*) AS total
                   FROM messages WHERE receiver_id = ? AND receiver_deleted = 0 GROUP BY sender_id) x
             JOIN messages m ON m.id = x.last_id
             JOIN users u ON u.id = x.sender_id
             ORDER BY m.id DESC {$pager->limit()}",
            [$playerId],
        );
    }

    public static function sentTotal(int $playerId): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM messages WHERE sender_id = ? AND sender_deleted = 0', [$playerId]);
    }

    /** @return list<array> */
    public static function sent(int $playerId, Pager $pager): array
    {
        return Db::all(
            "SELECT m.id, m.subject, m.body, m.created_at, u.username, u.avatar, u.last_seen_at, 0 AS unread, 1 AS total
             FROM messages m JOIN users u ON u.id = m.receiver_id
             WHERE m.sender_id = ? AND m.sender_deleted = 0 ORDER BY m.id DESC {$pager->limit()}",
            [$playerId],
        );
    }

    public static function talkTotal(int $playerId, int $otherId): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM messages m WHERE ' . self::MINE . ' AND (m.sender_id = :o OR m.receiver_id = :o2)', ['me' => $playerId, 'me2' => $playerId, 'o' => $otherId, 'o2' => $otherId]);
    }

    /** @return list<array> berichten met een speler, oudste eerst */
    public static function talk(int $playerId, int $otherId, Pager $pager): array
    {
        return array_reverse(Db::all(
            'SELECT m.*, r.message_id AS report_id FROM messages m LEFT JOIN message_reports r ON r.message_id = m.id
             WHERE ' . self::MINE . " AND (m.sender_id = :o OR m.receiver_id = :o2) ORDER BY m.id DESC {$pager->limit()}",
            ['me' => $playerId, 'me2' => $playerId, 'o' => $otherId, 'o2' => $otherId],
        ));
    }

    public static function markRead(int $playerId, ?int $senderId = null): int
    {
        return $senderId === null
            ? Db::run('UPDATE messages SET read_at = NOW() WHERE receiver_id = ? AND read_at IS NULL', [$playerId])->rowCount()
            : Db::run('UPDATE messages SET read_at = NOW() WHERE receiver_id = ? AND sender_id = ? AND read_at IS NULL', [$playerId, $senderId])->rowCount();
    }

    /** Verwijdert een bericht aan de kant van deze speler. */
    public static function delete(int $playerId, int $messageId): bool
    {
        $done = Db::run('UPDATE messages SET sender_deleted = 1 WHERE id = ? AND sender_id = ?', [$messageId, $playerId])->rowCount()
            + Db::run('UPDATE messages SET receiver_deleted = 1 WHERE id = ? AND receiver_id = ?', [$messageId, $playerId])->rowCount();
        self::sweep();

        return $done > 0;
    }

    public static function deleteTalk(int $playerId, int $otherId): void
    {
        Db::run('UPDATE messages SET sender_deleted = 1 WHERE sender_id = ? AND receiver_id = ?', [$playerId, $otherId]);
        Db::run('UPDATE messages SET receiver_deleted = 1 WHERE receiver_id = ? AND sender_id = ?', [$playerId, $otherId]);
        self::sweep();
    }

    /** Leegt alles wat deze speler kreeg of verstuurde. */
    public static function clear(int $playerId, bool $sent): int
    {
        $side = $sent ? 'sender' : 'receiver';
        $done = Db::run("UPDATE messages SET {$side}_deleted = 1 WHERE {$side}_id = ? AND {$side}_deleted = 0", [$playerId])->rowCount();
        self::sweep();

        return $done;
    }

    /** Meldt een ontvangen bericht bij de crew, met een kopie van de tekst. */
    public static function report(int $playerId, int $messageId, string $reason): bool
    {
        return Db::transaction(static function () use ($playerId, $messageId, $reason): bool {
            $message = Db::row('SELECT sender_id, subject, body, created_at FROM messages WHERE id = ? AND receiver_id = ? AND receiver_deleted = 0', [$messageId, $playerId]);
            if ($message === null || Db::run('INSERT IGNORE INTO message_reports (message_id, reporter_id, created_at) VALUES (?, ?, NOW())', [$messageId, $playerId])->rowCount() === 0) {
                return false;
            }
            $lines = ['Bericht uit het postvak van ' . day($message['created_at']) . '.', 'Reden: ' . ($reason === '' ? 'niet ingevuld' : $reason), ''];
            if ($message['subject'] !== '') {
                $lines[] = 'Onderwerp: ' . $message['subject'];
            }
            Db::run('INSERT INTO player_reports (reporter_id, reported_id, body, created_at) VALUES (?, ?, ?, NOW())', [$playerId, $message['sender_id'], implode("\n", [...$lines, $message['body']])]);

            return true;
        });
    }

    /** @return list<array> alle berichten van een kant, voor de download */
    public static function archive(int $playerId, bool $sent): array
    {
        [$side, $other] = $sent ? ['sender', 'receiver'] : ['receiver', 'sender'];

        return Db::all("SELECT m.subject, m.body, m.created_at, u.username FROM messages m JOIN users u ON u.id = m.{$other}_id WHERE m.{$side}_id = ? AND m.{$side}_deleted = 0 ORDER BY m.id DESC", [$playerId]);
    }

    /** Berichten die beide kanten weggooiden mogen helemaal weg. */
    private static function sweep(): void
    {
        Db::run('DELETE FROM messages WHERE sender_deleted = 1 AND receiver_deleted = 1');
    }
}
