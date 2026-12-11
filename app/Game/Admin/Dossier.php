<?php

/**
 * Alles wat de crew over een speler kan nakijken.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game\Admin;

use App\Core\{Db, Pager};
use App\Game\{Gear, Inventory, Item, Player};

final class Dossier
{
    /** Filters van de spelerslijst: sleutel => [label, voorwaarde]. */
    public const array FILTERS = [
        'alle' => ['Iedereen', '1'],
        'online' => ['Nu online', '{online}'],
        'nieuw' => ['Nieuw deze week', 'u.created_at > NOW() - INTERVAL 7 DAY'],
        'gestraft' => ['Gestraft', '(p.fed_jail_until > NOW() OR p.mail_ban_until > NOW() OR p.forum_ban_until > NOW() OR u.banned_until > NOW())'],
        'vip' => ['VIP', 'p.vip_until > NOW()'],
        'crew' => ['De crew', "u.role IN ('assistant', 'secretary', 'admin')"],
        'rijk' => ['Rijkste eerst', '1'],
    ];

    /** @return array{list<array>, Pager} spelers die voldoen aan naam of e-mail en filter */
    public static function search(string $name, string $filter, bool $withEmail): array
    {
        $like = '%' . addcslashes($name, '%_\\') . '%';
        $where = str_replace('{online}', 'u.last_seen_at > NOW() - INTERVAL ' . (int) config('online_minutes') . ' MINUTE', self::FILTERS[$filter][1]) . ' AND (u.username LIKE ?' . ($withEmail ? ' OR u.email LIKE ?' : '') . ')';
        $params = $withEmail ? [$like, $like] : [$like];
        $from = "FROM users u JOIN players p ON p.user_id = u.id WHERE {$where}";
        $pager = new Pager((int) Db::value("SELECT COUNT(*) {$from}", $params), 30);
        $order = match ($filter) {
            'nieuw' => 'u.id DESC',
            'rijk' => 'p.cash + COALESCE(p.bank, 0) + COALESCE(p.cyber_bank, 0) DESC',
            default => $name === '' ? 'u.last_seen_at DESC, u.id DESC' : 'LENGTH(u.username), u.username',
        };

        return [Db::all(
            "SELECT u.id, u.username, u.role, u.avatar, u.last_seen_at, u.created_at, u.banned_until, p.level, p.vip_until, p.fed_jail_until, p.mail_ban_until, p.forum_ban_until,
                    p.cash + COALESCE(p.bank, 0) + COALESCE(p.cyber_bank, 0) AS wealth
             {$from} ORDER BY {$order} {$pager->limit()}",
            $params,
        ), $pager];
    }

    /** Gegevens van een account die niet in Player zitten. */
    public static function account(int $id): array
    {
        return Db::row(
            'SELECT u.email, u.gender, u.last_ip, u.register_ip, u.last_login_at, u.last_seen_at, u.created_at, u.name_changed_at, u.banned_until, u.ban_reason,
                    g.name AS gang, j.name AS job, r.name AS job_rank, co.name AS course,
                    COALESCE(c.id, e.id) AS company_id, COALESCE(c.name, e.name) AS company, c.id IS NOT NULL AS is_director
             FROM users u
             JOIN players p ON p.user_id = u.id
             LEFT JOIN gangs g ON g.id = p.gang_id
             LEFT JOIN job_ranks r ON r.id = p.job_rank_id
             LEFT JOIN jobs j ON j.id = r.job_id
             LEFT JOIN courses co ON co.id = p.course_id
             LEFT JOIN companies c ON c.director_id = u.id
             LEFT JOIN company_members m ON m.user_id = u.id
             LEFT JOIN companies e ON e.id = m.company_id
             WHERE u.id = ?',
            [$id],
        );
    }

    /** @return array<string, int> */
    public static function counts(int $id): array
    {
        $row = array_map(intval(...), Db::row(
            "SELECT (SELECT COUNT(*) FROM messages WHERE sender_id = :a) AS sent, (SELECT COUNT(*) FROM messages WHERE receiver_id = :b) AS received,
                    (SELECT COUNT(*) FROM forum_posts WHERE user_id = :c) AS posts, (SELECT COUNT(*) FROM profile_comments WHERE author_id = :d) AS comments,
                    (SELECT COUNT(*) FROM crime_attempts WHERE user_id = :e) AS crimes, (SELECT COUNT(*) FROM fights WHERE attacker_id = :f OR defender_id = :g) AS fights,
                    (SELECT COUNT(*) FROM casino_plays WHERE user_id = :h) AS bets, (SELECT COUNT(*) FROM referrals WHERE inviter_id = :i) AS invited,
                    (SELECT COUNT(*) FROM player_reports WHERE reported_id = :j) AS reported, (SELECT COUNT(*) FROM player_reports WHERE reporter_id = :k) AS reporter",
            array_fill_keys(range('a', 'k'), $id),
        ));

        return [
            'Berichten verstuurd' => $row['sent'], 'Berichten gekregen' => $row['received'], 'Op het forum' => $row['posts'], 'Op prikborden' => $row['comments'],
            'Misdaden' => $row['crimes'], 'Gevechten' => $row['fights'], 'Casinobeurten' => $row['bets'], 'Uitgenodigd' => $row['invited'],
            'Keer gemeld' => $row['reported'], 'Zelf gemeld' => $row['reporter'],
        ];
    }

    /** @return array<string, array{last: ?string, others: list<array>}> IP-adres => laatste keer en wie het ook gebruikt */
    public static function addresses(int $id): array
    {
        $rows = Db::all(
            "SELECT ip, MAX(at) AS last FROM (
                SELECT ip, created_at AS at FROM logins WHERE user_id = ?
                UNION ALL SELECT last_ip, last_seen_at FROM users WHERE id = ?
                UNION ALL SELECT register_ip, created_at FROM users WHERE id = ?
             ) x WHERE ip <> '' GROUP BY ip ORDER BY last DESC LIMIT 8",
            [$id, $id, $id],
        );
        $list = [];
        foreach ($rows as $row) {
            $list[$row['ip']] = ['last' => $row['last'], 'others' => array_values(array_filter(self::usedBy($row['ip']), static fn (array $u): bool => (int) $u['id'] !== $id))];
        }

        return $list;
    }

    /** @return list<array> spelers die ooit vanaf dit adres speelden */
    public static function usedBy(string $ip): array
    {
        return Db::all(
            'SELECT u.id, u.username, u.role, u.avatar, u.last_seen_at, u.created_at, u.banned_until, p.level, p.vip_until, p.fed_jail_until, p.mail_ban_until, p.forum_ban_until,
                    p.cash + COALESCE(p.bank, 0) + COALESCE(p.cyber_bank, 0) AS wealth
             FROM users u JOIN players p ON p.user_id = u.id
             WHERE u.last_ip = ? OR u.register_ip = ? OR u.id IN (SELECT user_id FROM logins WHERE ip = ?) ORDER BY u.username LIMIT 100',
            [$ip, $ip, $ip],
        );
    }

    /** @return list<array{item: Item, quantity: int, worn: string}> wat de speler draagt en bij heeft */
    public static function items(Player $player): array
    {
        $list = [];
        foreach (Gear::worn($player) as $slot => $item) {
            if ($item !== null) {
                $list[] = ['item' => $item, 'quantity' => 1, 'worn' => Gear::SLOTS[$slot][1]];
            }
        }
        foreach (Inventory::of($player->id) as $row) {
            $list[] = $row + ['worn' => ''];
        }

        return $list;
    }

    /** @return list<array> */
    public static function events(int $id, int $limit = 15): array
    {
        return Db::all("SELECT icon, message, created_at FROM player_events WHERE user_id = ? ORDER BY id DESC LIMIT {$limit}", [$id]);
    }

    /** @return list<string> wat er nu met deze speler aan de hand is */
    public static function flags(array $row): array
    {
        $on = static fn (?string $date): bool => $date !== null && strtotime($date) > time();

        return array_keys(array_filter([
            'geblokkeerd' => $on($row['banned_until']),
            'federale cel' => $on($row['fed_jail_until']),
            'postverbod' => $on($row['mail_ban_until']),
            'forumverbod' => $on($row['forum_ban_until']),
        ]));
    }
}
