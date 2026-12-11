<?php

/**
 * Het profiel van een speler: titel, beoordeling, prikbord en wat je met hem kan doen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\{Db, Pager};

final class Profile
{
    /** Extra gegevens uit users die niet in Player zitten. */
    public static function extra(int $playerId): array
    {
        return Db::row(
            'SELECT u.bio, u.created_at, g.id AS gang_id, g.name AS gang_name, g.tag AS gang_tag, h.price AS house_price,
                    (SELECT COUNT(*) FROM referrals r WHERE r.inviter_id = u.id) AS invited
             FROM users u JOIN players p ON p.user_id = u.id JOIN houses h ON h.id = p.house_id LEFT JOIN gangs g ON g.id = p.gang_id
             WHERE u.id = ?',
            [$playerId],
        );
    }

    /** Titel volgens level, woning en eigenschappen. */
    public static function title(Player $player, int $housePrice): string
    {
        $points = $player->level ** 2 * 3000 + $housePrice + ($player->strength + $player->agility + $player->guardSkill + $player->labour + $player->iq) * 10;
        $title = '';
        foreach (config('spelers.titles') as $from => $name) {
            if ($points >= $from) {
                $title = $name;
            }
        }

        return $title;
    }

    /** Waarom een speler nu niet bereikbaar is, of null. */
    public static function whereabouts(Player $player): ?array
    {
        return match (true) {
            $player->fedSeconds > 0 => ['gavel', 'Zit in de federale gevangenis', $player->fedJailReason, $player->fedSeconds],
            $player->hospitalSeconds > 0 => ['cross', 'Ligt in het ziekenhuis', $player->hospitalReason, $player->hospitalSeconds],
            $player->jailSeconds > 0 => ['lock', 'Zit in de cel', $player->jailReason, $player->jailSeconds],
            $player->travelSeconds > 0 => ['plane', 'Is op reis', '', $player->travelSeconds],
            default => null,
        };
    }

    /**
     * Wat je met deze speler kan doen, en waarom iets nu niet kan.
     *
     * @return list<array{label: string, icon: string, href: string, reason: ?string}>
     */
    public static function actions(Player $me, Player $target): array
    {
        $npc = $target->role === Role::Npc ? 'Geen echte speler' : null;
        $mark = $npc === null ? Target::named($target->name, $me) : null;
        $name = rawurlencode($target->name);

        return [
            ['label' => 'Aanvallen', 'icon' => 'swords', 'href' => "/aanvallen/{$name}", 'reason' => $npc ?? $mark?->attackLock($me)],
            ['label' => 'Bericht', 'icon' => 'mail', 'href' => "/postvak/nieuw?aan={$name}", 'reason' => Mailbox::locked($me, $target)],
            ['label' => 'Geld sturen', 'icon' => 'banknote', 'href' => "/overmaken/{$name}", 'reason' => $npc],
            ['label' => 'Iets geven', 'icon' => 'gift', 'href' => "/inventaris?aan={$name}", 'reason' => $npc],
            ['label' => 'Huurmoordenaar', 'icon' => 'crosshair', 'href' => "/huurmoordenaar?naam={$name}", 'reason' => $npc ?? $mark?->hitLock($me)],
            ['label' => 'Brandstichting', 'icon' => 'flame', 'href' => "/brandstichting/{$name}", 'reason' => $npc ?? $mark?->arsonLock($me)],
        ];
    }

    /** @return array{good: int, bad: int, mine: int} */
    public static function rating(int $playerId, int $viewerId): array
    {
        return array_map(intval(...), Db::row(
            'SELECT COALESCE(SUM(score = 1), 0) AS good, COALESCE(SUM(score = -1), 0) AS bad, COALESCE(SUM(IF(rater_id = ?, score, 0)), 0) AS mine FROM player_ratings WHERE user_id = ?',
            [$viewerId, $playerId],
        ));
    }

    public static function rate(int $playerId, int $raterId, int $score): void
    {
        Db::run(
            'INSERT INTO player_ratings (user_id, rater_id, score, created_at) VALUES (?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE score = VALUES(score), created_at = NOW()',
            [$playerId, $raterId, $score],
        );
    }

    public static function commentTotal(int $playerId): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM profile_comments WHERE user_id = ?', [$playerId]);
    }

    /** @return list<array> */
    public static function comments(int $playerId, Pager $pager): array
    {
        return Db::all(
            "SELECT c.*, u.username, u.avatar FROM profile_comments c JOIN users u ON u.id = c.author_id WHERE c.user_id = ? ORDER BY c.id DESC {$pager->limit()}",
            [$playerId],
        );
    }

    /** Waarom deze speler niets op het prikbord kan zetten, of null. */
    public static function commentLocked(Player $me, Player $target): ?string
    {
        return match (true) {
            $me->id !== $target->id && Contacts::has($target->id, $me->id, ContactKind::Blocked) => "{$target->name} wil geen reacties van jou",
            $me->mailBanUntil !== null && strtotime($me->mailBanUntil) > time() => 'Je mag niets schrijven tot ' . day($me->mailBanUntil),
            default => null,
        };
    }

    /** Hangt een briefje op het prikbord; false als het te snel na het vorige komt. */
    public static function comment(Player $me, Player $target, string $message): bool
    {
        $wait = (int) config('spelers.comment.wait_seconds');
        if (Db::value('SELECT 1 FROM profile_comments WHERE author_id = ? AND created_at > NOW() - INTERVAL ? SECOND', [$me->id, $wait]) !== null) {
            return false;
        }
        Db::run('INSERT INTO profile_comments (user_id, author_id, message, created_at) VALUES (?, ?, ?, NOW())', [$target->id, $me->id, $message]);
        if ($me->id !== $target->id && !Contacts::has($target->id, $me->id, ContactKind::Muted)) {
            Player::event($target->id, 'message-square', "{$me->name} schreef iets op je prikbord.");
        }

        return true;
    }

    /** De eigenaar van het profiel, de schrijver en de crew mogen een briefje weghalen; geeft de naam van het profiel. */
    public static function removeComment(Player $me, int $commentId): ?string
    {
        $row = Db::row('SELECT c.user_id, c.author_id, u.username FROM profile_comments c JOIN users u ON u.id = c.user_id WHERE c.id = ?', [$commentId]);
        if ($row === null || (!in_array($me->id, [(int) $row['user_id'], (int) $row['author_id']], true) && !$me->role->isStaff())) {
            return null;
        }
        Db::run('DELETE FROM profile_comments WHERE id = ?', [$commentId]);

        return $row['username'];
    }

    /** Huidige naam van wie vroeger zo heette. */
    public static function renamed(string $oldName): ?string
    {
        return Db::value('SELECT u.username FROM name_changes n JOIN users u ON u.id = n.user_id WHERE n.old_name = ? ORDER BY n.id DESC LIMIT 1', [$oldName]);
    }

    /** Naam die een andere speler pas nog had en die daarom niet vrij is. */
    public static function nameReserved(string $name, int $forPlayerId = 0): bool
    {
        return Db::value(
            'SELECT 1 FROM name_changes WHERE old_name = ? AND user_id <> ? AND created_at > NOW() - INTERVAL ? DAY',
            [$name, $forPlayerId, (int) config('spelers.name_days')],
        ) !== null;
    }
}
