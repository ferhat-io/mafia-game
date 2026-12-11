<?php

/**
 * Notities van de crew: over een speler, of op het gezamenlijke notitieblok.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game\Admin;

use App\Core\Db;
use App\Game\{Player, Role};

final class Notes
{
    /** @return list<array> Nieuwste eerst; zonder speler het notitieblok. */
    public static function of(?int $playerId, int $limit = 20): array
    {
        return Db::all('SELECT * FROM staff_notes WHERE user_id <=> ? ORDER BY id DESC LIMIT ' . $limit, [$playerId]);
    }

    public static function add(Player $actor, string $body, ?Player $about = null): string
    {
        if (mb_strlen($body) < 2) {
            throw new Refusal('Schrijf eerst een notitie.');
        }
        Db::run('INSERT INTO staff_notes (user_id, author_id, author_name, body, created_at) VALUES (?, ?, ?, ?, NOW())', [$about?->id, $actor->id, $actor->name, $body]);
        StaffLog::add($actor, 'notitie', $about === null ? 'schreef iets op het notitieblok' : "schreef een notitie over {$about->name}", $about);

        return 'De notitie is bewaard.';
    }

    /** Je eigen notitie, of elke als je beheerder bent. */
    public static function remove(Player $actor, int $id): string
    {
        $note = Db::row('SELECT n.*, u.username FROM staff_notes n LEFT JOIN users u ON u.id = n.user_id WHERE n.id = ?', [$id]) ?? throw new Refusal('Die notitie is er niet meer.');
        if ((int) $note['author_id'] !== $actor->id && $actor->role !== Role::Admin) {
            throw new Refusal('Alleen wie de notitie schreef of een beheerder kan ze wissen.');
        }
        Db::run('DELETE FROM staff_notes WHERE id = ?', [$id]);
        StaffLog::add($actor, 'notitie', "wiste een notitie van {$note['author_name']}" . ($note['username'] === null ? '' : " over {$note['username']}") . ': ' . mb_substr($note['body'], 0, 120));

        return 'De notitie is gewist.';
    }
}
