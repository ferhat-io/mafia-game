<?php

/**
 * Forum: borden, onderwerpen, berichten en wie wat mag.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class Forum
{
    private const string TOPIC = 'SELECT t.*, COALESCE(u.username, t.author_name) AS author_name, b.slug, b.name AS board, b.read_role, b.topic_role FROM forum_topics t JOIN forum_boards b ON b.id = t.board_id LEFT JOIN users u ON u.id = t.user_id';

    /** @return list<array> Borden die de speler mag lezen, met tellers en het laatste bericht. */
    public static function boards(Player $player): array
    {
        $rows = Db::all(
            'SELECT b.*,
                    (SELECT COUNT(*) FROM forum_topics t WHERE t.board_id = b.id) AS topics,
                    (SELECT COUNT(*) FROM forum_posts p JOIN forum_topics t ON t.id = p.topic_id WHERE t.board_id = b.id) AS posts,
                    lp.id AS last_id, COALESCE(u.username, lp.author_name) AS last_name, lp.created_at AS last_at, lt.title AS last_title
             FROM forum_boards b
             LEFT JOIN forum_posts lp ON lp.id = (SELECT MAX(p.id) FROM forum_posts p JOIN forum_topics t ON t.id = p.topic_id WHERE t.board_id = b.id)
             LEFT JOIN forum_topics lt ON lt.id = lp.topic_id
             LEFT JOIN users u ON u.id = lp.user_id
             ORDER BY b.sort_order, b.id',
        );

        return array_values(array_filter($rows, static fn (array $b): bool => self::allows($player, $b['read_role'])));
    }

    /** Bord dat de speler mag lezen, of null. */
    public static function board(Player $player, string $slug): ?array
    {
        return array_find(self::boards($player), static fn (array $b): bool => $b['slug'] === $slug);
    }

    public static function countTopics(int $boardId): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM forum_topics WHERE board_id = ?', [$boardId]);
    }

    /** @return list<array> */
    public static function topics(int $boardId, string $limit): array
    {
        return Db::all(
            "SELECT t.*, COALESCE(u.username, t.author_name) AS author_name, lp.id AS last_id, COALESCE(lu.username, lp.author_name) AS last_name,
                    (SELECT COUNT(*) FROM forum_posts p WHERE p.topic_id = t.id) - 1 AS replies
             FROM forum_topics t
             LEFT JOIN forum_posts lp ON lp.id = (SELECT MAX(p.id) FROM forum_posts p WHERE p.topic_id = t.id)
             LEFT JOIN users u ON u.id = t.user_id
             LEFT JOIN users lu ON lu.id = lp.user_id
             WHERE t.board_id = ? ORDER BY t.is_pinned DESC, t.last_post_at DESC, t.id DESC {$limit}",
            [$boardId],
        );
    }

    /** Onderwerp dat de speler mag lezen, of null. */
    public static function topic(Player $player, int $id): ?array
    {
        $topic = Db::row(self::TOPIC . ' WHERE t.id = ?', [$id]);

        return $topic !== null && self::allows($player, $topic['read_role']) ? $topic : null;
    }

    public static function countPosts(int $topicId): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM forum_posts WHERE topic_id = ?', [$topicId]);
    }

    /** @return list<array> Berichten met de stand van de schrijver. */
    public static function posts(int $topicId, string $limit): array
    {
        return Db::all(
            "SELECT p.*, COALESCE(u.username, p.author_name) AS author_name, u.avatar, u.role, pl.level,
                    (SELECT COUNT(*) FROM forum_posts c WHERE c.user_id = p.user_id) AS written
             FROM forum_posts p LEFT JOIN users u ON u.id = p.user_id LEFT JOIN players pl ON pl.user_id = p.user_id
             WHERE p.topic_id = ? ORDER BY p.id {$limit}",
            [$topicId],
        );
    }

    /** Bericht in een onderwerp dat de speler mag lezen, of null. */
    public static function post(Player $player, int $id): ?array
    {
        $post = Db::row('SELECT p.*, COALESCE(u.username, p.author_name) AS author_name, p.id = (SELECT MIN(f.id) FROM forum_posts f WHERE f.topic_id = p.topic_id) AS is_first
             FROM forum_posts p LEFT JOIN users u ON u.id = p.user_id WHERE p.id = ?', [$id]);
        if ($post === null) {
            return null;
        }
        $topic = self::topic($player, (int) $post['topic_id']);

        return $topic === null ? null : $post + ['topic' => $topic];
    }

    /** Adres van een bericht, op de juiste pagina van zijn onderwerp. */
    public static function urlOf(int $topicId, int $postId): string
    {
        $before = (int) Db::value('SELECT COUNT(*) FROM forum_posts WHERE topic_id = ? AND id < ?', [$topicId, $postId]);
        $page = intdiv($before, (int) config('gemeenschap.posts_per_page')) + 1;

        return "/forum/onderwerp/{$topicId}" . ($page > 1 ? "?p={$page}" : '') . "#bericht-{$postId}";
    }

    public static function allows(Player $player, string $role): bool
    {
        return match ($role) {
            'admin' => $player->role === Role::Admin,
            'staff' => $player->role->isStaff(),
            default => true,
        };
    }

    /** Waarom de speler niets mag schrijven, of null. */
    public static function banned(Player $player): ?string
    {
        return $player->forumBanUntil !== null && strtotime($player->forumBanUntil) > time()
            ? 'Je mag niet schrijven op het forum tot ' . day($player->forumBanUntil)
            : null;
    }

    /** Waarom de speler hier niet kan antwoorden, of null. */
    public static function cannotReply(Player $player, array $topic): ?string
    {
        return self::banned($player) ?? ($topic['is_locked'] && !$player->role->isStaff() ? 'Dit onderwerp is gesloten' : null);
    }

    /** Waarom de speler op dit bord geen onderwerp kan openen, of null. */
    public static function cannotOpen(Player $player, array $board): ?string
    {
        return self::banned($player) ?? (self::allows($player, $board['topic_role']) ? null : 'Alleen de crew opent hier een onderwerp');
    }

    public static function canEdit(Player $player, array $post, array $topic): bool
    {
        return $player->role->isStaff() || ((int) $post['user_id'] === $player->id && !$topic['is_locked'] && self::banned($player) === null);
    }

    /** Titel op het forum naargelang het aantal berichten. */
    public static function rank(int $posts): string
    {
        $rank = '';
        foreach (config('gemeenschap.forum_ranks') as $from => $name) {
            if ($posts >= $from) {
                $rank = $name;
            }
        }

        return $rank;
    }

    /**
     * Opent een onderwerp.
     *
     * @return int|string nummer van het bericht, of de reden waarom het niet kan
     */
    public static function open(Player $player, array $board, string $title, string $body): int|string
    {
        $error = self::cannotOpen($player, $board) ?? self::flood($player) ?? self::badTitle($title) ?? self::badBody($body);
        if ($error !== null) {
            return $error;
        }
        $topicId = Db::insert(
            'INSERT INTO forum_topics (board_id, user_id, author_name, title, created_at, last_post_at) VALUES (?, ?, ?, ?, NOW(), NOW())',
            [$board['id'], $player->id, $player->name, $title],
        );

        return self::write($player, $topicId, $body);
    }

    /** @return int|string nummer van het bericht, of de reden waarom het niet kan */
    public static function reply(Player $player, array $topic, string $body): int|string
    {
        $error = self::cannotReply($player, $topic) ?? self::flood($player) ?? self::badBody($body);
        if ($error !== null) {
            return $error;
        }
        $postId = self::write($player, (int) $topic['id'], $body);
        Db::run('UPDATE forum_topics SET last_post_at = NOW() WHERE id = ?', [$topic['id']]);
        $owner = (int) $topic['user_id'];
        if ($owner > 0 && $owner !== $player->id) {
            $message = "{$player->name} antwoordde op je onderwerp \"{$topic['title']}\" op het forum.";
            if (Db::value('SELECT 1 FROM player_events WHERE user_id = ? AND message = ? AND read_at IS NULL', [$owner, $message]) === null) {
                Player::event($owner, 'messages-square', $message);
            }
        }

        return $postId;
    }

    /** @return string|null reden waarom het niet kan */
    public static function edit(Player $player, array $post, string $body, ?string $title): ?string
    {
        $error = self::badBody($body) ?? ($title !== null ? self::badTitle($title) : null);
        if ($error !== null) {
            return $error;
        }
        if ($title !== null) {
            Db::run('UPDATE forum_topics SET title = ? WHERE id = ?', [$title, $post['topic_id']]);
        }
        if ($body !== $post['body']) {
            Db::run('UPDATE forum_posts SET body = ?, edited_at = NOW(), edited_by = ? WHERE id = ?', [$body, $player->name, $post['id']]);
        }

        return null;
    }

    /** Wist een bericht; het eerste bericht neemt het hele onderwerp mee. */
    public static function remove(Player $player, array $post): ?string
    {
        if ($post['is_first']) {
            $others = (int) Db::value('SELECT COUNT(*) FROM forum_posts WHERE topic_id = ? AND (user_id IS NULL OR user_id <> ?)', [$post['topic_id'], $player->id]);
            if ($others > 0 && !$player->role->isStaff()) {
                return 'Er hebben al anderen geantwoord. Vraag de crew om dit onderwerp te wissen.';
            }
            Db::run('DELETE FROM forum_topics WHERE id = ?', [$post['topic_id']]);

            return null;
        }
        Db::run('DELETE FROM forum_posts WHERE id = ?', [$post['id']]);
        Db::run('UPDATE forum_topics t SET t.last_post_at = (SELECT MAX(p.created_at) FROM forum_posts p WHERE p.topic_id = t.id) WHERE t.id = ?', [$post['topic_id']]);

        return null;
    }

    public static function toggle(int $topicId, string $column): void
    {
        $column = $column === 'is_locked' ? 'is_locked' : 'is_pinned';
        Db::run("UPDATE forum_topics SET {$column} = 1 - {$column} WHERE id = ?", [$topicId]);
    }

    public static function move(int $topicId, int $boardId): void
    {
        Db::run('UPDATE forum_topics SET board_id = ? WHERE id = ?', [$boardId, $topicId]);
    }

    public static function delete(int $topicId): void
    {
        Db::run('DELETE FROM forum_topics WHERE id = ?', [$topicId]);
    }

    private static function write(Player $player, int $topicId, string $body): int
    {
        return Db::insert('INSERT INTO forum_posts (topic_id, user_id, author_name, body, created_at) VALUES (?, ?, ?, ?, NOW())', [$topicId, $player->id, $player->name, $body]);
    }

    private static function flood(Player $player): ?string
    {
        $last = Db::value('SELECT MAX(created_at) FROM forum_posts WHERE user_id = ?', [$player->id]);
        $wait = $last === null ? 0 : (int) config('gemeenschap.post_seconds') - (time() - strtotime($last));

        return $wait > 0 ? "Rustig aan. Wacht nog {$wait} seconden voor je volgende bericht" : null;
    }

    private static function badTitle(string $title): ?string
    {
        return mb_strlen($title) < 3 ? 'Geef je onderwerp een titel van minstens 3 tekens' : null;
    }

    private static function badBody(string $body): ?string
    {
        return mb_strlen($body) < 2 ? 'Schrijf eerst een bericht' : null;
    }
}
