<?php

/**
 * Spelers die via een persoonlijke link binnenkomen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\{Auth, Db, Flash, Pager, View};

final class Invite
{
    /** Onthoudt wie een bezoeker uitnodigde: /?vriend=Naam. */
    public static function remember(): void
    {
        $name = $_GET['vriend'] ?? null;
        if (!is_string($name) || View::path() !== '/' || ($_SESSION['uid'] ?? 0) > 0 || !preg_match('/^[A-Za-z0-9_-]{4,20}$/', $name)) {
            return;
        }
        $inviter = Db::row("SELECT id, username FROM users WHERE username = ? AND role <> 'npc'", [$name]);
        if ($inviter !== null && ($_SESSION['inviter'] ?? 0) !== (int) $inviter['id']) {
            $_SESSION['inviter'] = (int) $inviter['id'];
            Flash::add('info', "{$inviter['username']} wil dat je meespeelt. Maak gratis een account.");
        }
    }

    /** Beloont de uitnodiger van een nieuwe speler, behalve vanaf hetzelfde internetadres. */
    public static function registered(int $newId, string $newName, string $ip): void
    {
        $inviterId = (int) ($_SESSION['inviter'] ?? 0);
        unset($_SESSION['inviter']);
        $inviter = $inviterId > 0 ? Db::row('SELECT last_ip, register_ip FROM users WHERE id = ?', [$inviterId]) : null;
        if ($inviter === null || $inviterId === $newId) {
            return;
        }

        $seenBefore = in_array($ip, [$inviter['last_ip'], $inviter['register_ip']], true)
            || Db::value('SELECT 1 FROM referrals WHERE user_ip = ? AND crystals > 0', [$ip]) !== null;
        $crystals = $seenBefore ? 0 : (int) config('spelers.invite_crystals');
        Db::transaction(static function () use ($newId, $newName, $inviterId, $inviter, $ip, $crystals): void {
            Db::run(
                'INSERT INTO referrals (user_id, inviter_id, crystals, user_ip, inviter_ip, created_at) VALUES (?, ?, ?, ?, ?, NOW())',
                [$newId, $inviterId, $crystals, $ip, $inviter['last_ip']],
            );
            if ($crystals > 0) {
                Player::act($inviterId, static function (Player $p) use ($crystals): void {
                    $p->crystals += $crystals;
                });
                Player::event($inviterId, 'gem', "{$newName} speelt mee dankzij jou. Je krijgt {$crystals} kristallen.");
            }
        });
    }

    /** @return array{total: int, crystals: int} */
    public static function totals(int $playerId): array
    {
        return array_map(intval(...), Db::row('SELECT COUNT(*) AS total, COALESCE(SUM(crystals), 0) AS crystals FROM referrals WHERE inviter_id = ?', [$playerId]));
    }

    /** @return list<array> */
    public static function list(int $playerId, Pager $pager): array
    {
        return Db::all(
            "SELECT u.username, u.avatar, u.last_seen_at, p.level, r.crystals, r.created_at FROM referrals r JOIN users u ON u.id = r.user_id JOIN players p ON p.user_id = u.id
             WHERE r.inviter_id = ? ORDER BY r.created_at DESC {$pager->limit()}",
            [$playerId],
        );
    }
}
