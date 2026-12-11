<?php

/**
 * Gebeurtenissen van de speler.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Db, Pager, View};

final class EventController
{
    public function index(): void
    {
        $me = Auth::player();
        $pager = new Pager((int) Db::value('SELECT COUNT(*) FROM player_events WHERE user_id = ?', [$me->id]));
        $events = Db::all("SELECT id, icon, message, read_at, created_at FROM player_events WHERE user_id = ? ORDER BY id DESC {$pager->limit()}", [$me->id]);
        $unread = (int) Db::value('SELECT COUNT(*) FROM player_events WHERE user_id = ? AND read_at IS NULL', [$me->id]);
        Db::run('UPDATE player_events SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL', [$me->id]);

        View::page('spelers/events', [
            'title' => 'Gebeurtenissen',
            'days' => self::byDay($events),
            'names' => self::names($events),
            'pager' => $pager,
            'unread' => $unread,
        ]);
    }

    public function delete(string $id): void
    {
        $page = max(1, (int) input('p'));
        Db::run('DELETE FROM player_events WHERE id = ? AND user_id = ?', [(int) $id, Auth::player()->id]);
        redirect('/gebeurtenissen' . ($page > 1 ? "?p={$page}" : ''));
    }

    public function clear(): void
    {
        $count = Db::run('DELETE FROM player_events WHERE user_id = ?', [Auth::player()->id])->rowCount();
        flash_to('/gebeurtenissen', 'good', $count === 1 ? 'Er is 1 gebeurtenis gewist.' : 'Er zijn ' . num($count) . ' gebeurtenissen gewist.');
    }

    /** @return array<string, list<array>> Vandaag, Gisteren of de datum => gebeurtenissen */
    private static function byDay(array $events): array
    {
        $days = [];
        foreach ($events as $event) {
            $date = substr($event['created_at'], 0, 10);
            $label = match ($date) {
                date('Y-m-d') => 'Vandaag',
                date('Y-m-d', strtotime('-1 day')) => 'Gisteren',
                default => explode(' om ', day($event['created_at']))[0],
            };
            $days[$label][] = $event;
        }

        return $days;
    }

    /** Spelersnamen die in de teksten voorkomen, om er een link van te maken. */
    private static function names(array $events): array
    {
        preg_match_all('/[A-Za-z0-9_-]{4,20}/', implode(' ', array_column($events, 'message')), $m);
        $words = array_values(array_unique($m[0]));
        if ($words === []) {
            return [];
        }
        $found = array_column(Db::all('SELECT username FROM users WHERE username IN (' . implode(',', array_fill(0, count($words), '?')) . ')', $words), 'username');

        return array_values(array_intersect($words, $found));
    }
}
