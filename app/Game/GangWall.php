<?php

/**
 * Het prikbord van een bende, alleen voor leden.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class GangWall
{
    public static function total(int $gangId): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM gang_posts WHERE gang_id = ?', [$gangId]);
    }

    /** @return list<array> */
    public static function posts(int $gangId, string $limit): array
    {
        return Db::all("SELECT p.*, u.username, u.avatar FROM gang_posts p JOIN users u ON u.id = p.user_id WHERE p.gang_id = ? ORDER BY p.id DESC {$limit}", [$gangId]);
    }

    public static function add(Player $actor, string $body): string
    {
        $body = self::body($actor, $body);

        return Gang::act($actor, null, static function (Gang $gang) use ($actor, $body): string {
            Db::run('INSERT INTO gang_posts (gang_id, user_id, body, created_at) VALUES (?, ?, ?, NOW())', [$gang->id, $actor->id, $body]);

            return 'Je bericht hangt op het prikbord.';
        });
    }

    public static function edit(Player $actor, int $postId, string $body): string
    {
        $body = self::body($actor, $body);

        return Gang::act($actor, null, static function (Gang $gang) use ($actor, $postId, $body): string {
            self::mine($gang, $actor, $postId);
            Db::run('UPDATE gang_posts SET body = ?, edited_at = NOW() WHERE id = ?', [$body, $postId]);

            return 'Je bericht is aangepast.';
        });
    }

    public static function delete(Player $actor, int $postId): string
    {
        return Gang::act($actor, null, static function (Gang $gang) use ($actor, $postId): string {
            self::mine($gang, $actor, $postId);
            Db::run('DELETE FROM gang_posts WHERE id = ?', [$postId]);

            return 'Het bericht is weg.';
        });
    }

    private static function body(Player $actor, string $body): string
    {
        if ($actor->forumBanUntil !== null && strtotime($actor->forumBanUntil) > time()) {
            throw new GangRefusal('Je mag nu geen berichten schrijven, tot ' . day($actor->forumBanUntil) . '.');
        }
        $body = Markup::clean($body, (int) config('bendes.post_max'));

        return $body !== '' ? $body : throw new GangRefusal('Schrijf eerst een bericht.');
    }

    /** Alleen de schrijver, de leider en de onderbaas mogen aan een bericht komen. */
    private static function mine(Gang $gang, Player $actor, int $postId): void
    {
        $author = Db::value('SELECT user_id FROM gang_posts WHERE id = ? AND gang_id = ?', [$postId, $gang->id]) ?? throw new GangRefusal('Dat bericht bestaat niet meer.');
        if ((int) $author !== $actor->id && !$gang->isBoss($actor->id)) {
            throw new GangRefusal('Je kan alleen je eigen berichten aanpassen.');
        }
    }
}
