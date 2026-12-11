<?php

/**
 * Meldingen van spelers en berichten van het contactformulier.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game\Admin;

use App\Core\{Db, Pager};
use App\Game\{Player, Role};

final class Reports
{
    /** @return array{reports: int, contact: int} */
    public static function open(): array
    {
        return array_map(intval(...), Db::row("SELECT (SELECT COUNT(*) FROM player_reports WHERE status = 'open') AS reports, (SELECT COUNT(*) FROM contact_messages WHERE status = 'open') AS contact"));
    }

    /** @return array{list<array>, Pager} */
    public static function reports(bool $open): array
    {
        $where = 'r.status ' . ($open ? '=' : '<>') . " 'open'";
        $pager = new Pager((int) Db::value("SELECT COUNT(*) FROM player_reports r WHERE {$where}"), 15);

        return [Db::all(
            "SELECT r.*, a.username AS reporter, b.username AS reported, b.role AS reported_role, h.username AS handler, p.topic_id, p.body AS post_body
             FROM player_reports r
             LEFT JOIN users a ON a.id = r.reporter_id
             LEFT JOIN users b ON b.id = r.reported_id
             LEFT JOIN users h ON h.id = r.handled_by
             LEFT JOIN forum_posts p ON p.id = r.post_id
             WHERE {$where} ORDER BY " . ($open ? 'r.id' : 'r.handled_at DESC, r.id DESC') . " {$pager->limit()}",
        ), $pager];
    }

    /** @return array{list<array>, Pager} */
    public static function contact(bool $open): array
    {
        $where = 'c.status ' . ($open ? '=' : '<>') . " 'open'";
        $pager = new Pager((int) Db::value("SELECT COUNT(*) FROM contact_messages c WHERE {$where}"), 15);

        return [Db::all(
            "SELECT c.*, u.username, h.username AS handler FROM contact_messages c LEFT JOIN users u ON u.id = c.user_id LEFT JOIN users h ON h.id = c.handled_by
             WHERE {$where} ORDER BY " . ($open ? 'c.id' : 'c.handled_at DESC, c.id DESC') . " {$pager->limit()}",
        ), $pager];
    }

    /** Sluit een melding, of zet ze weer open. */
    public static function close(Player $actor, int $id, string $status): string
    {
        Rights::need($actor, 'reports');
        $label = ['handled' => 'opgelost', 'rejected' => 'geen overtreding', 'open' => 'weer open'][$status] ?? throw new Refusal('Kies wat je met de melding doet.');
        $report = Db::row('SELECT r.*, u.username, u.role FROM player_reports r LEFT JOIN users u ON u.id = r.reported_id WHERE r.id = ?', [$id]) ?? throw new Refusal('Die melding bestaat niet.');
        $refused = self::refused($actor, $report['reported_id'], $report['role']);
        if ($refused !== null) {
            throw new Refusal($refused . '.');
        }
        Db::run('UPDATE player_reports SET status = ?, handled_by = ?, handled_at = ' . ($status === 'open' ? 'NULL' : 'NOW()') . ' WHERE id = ?', [$status, $status === 'open' ? null : $actor->id, $id]);
        $name = $report['username'] ?? 'een verdwenen speler';
        StaffLog::add($actor, 'melding', "zette de melding over {$name} op: {$label}", $report['reported_id'] === null ? null : Player::load((int) $report['reported_id']));

        return "De melding over {$name} staat op: {$label}.";
    }

    /** Een melding over iemand van de crew is voor wie hoger staat; geeft de reden of null. */
    public static function refused(Player $actor, int|string|null $reportedId, ?string $role): ?string
    {
        return $reportedId === null || $actor->role === Role::Admin || Rights::over($actor, (int) $reportedId, Role::from((string) $role)) ? null : 'Voor iemand die hoger staat';
    }

    public static function closeContact(Player $actor, int $id, bool $open): string
    {
        Rights::need($actor, 'reports');
        $message = Db::row('SELECT name, subject FROM contact_messages WHERE id = ?', [$id]) ?? throw new Refusal('Dat bericht bestaat niet.');
        Db::run(
            'UPDATE contact_messages SET status = ?, handled_by = ?, handled_at = ' . ($open ? 'NULL' : 'NOW()') . ' WHERE id = ?',
            [$open ? 'open' : 'handled', $open ? null : $actor->id, $id],
        );
        StaffLog::add($actor, 'melding', ($open ? 'zette een contactbericht weer open' : 'handelde een contactbericht af') . ": {$message['subject']} van {$message['name']}");

        return $open ? 'Het bericht staat weer open.' : 'Het bericht is afgehandeld.';
    }
}
