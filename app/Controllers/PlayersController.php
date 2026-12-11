<?php

/**
 * Spelers zoeken, wie online is en de crew.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Db, Pager, View};
use App\Game\{PlayerSearch, Statistics};

final class PlayersController
{
    public function index(): void
    {
        $me = Auth::player();
        $saved = Db::value('SELECT filters FROM saved_searches WHERE user_id = ?', [$me->id]);
        // Zonder eigen filters in het adres geldt de bewaarde zoekopdracht.
        $isSaved = $saved !== null && array_diff_key($_GET, ['p' => 1]) === [];
        $search = PlayerSearch::from($isSaved ? (array) json_decode((string) $saved, true) : $_GET);
        $pager = new Pager($search->count());

        View::page('spelers/players', [
            'title' => 'Spelers',
            'search' => $search,
            'rows' => $search->rows($pager),
            'pager' => $pager,
            'cities' => Db::all('SELECT id, name FROM cities ORDER BY id'),
            'total' => Statistics::players()['total'],
            'online' => PlayerSearch::onlineCount(),
            'hasSaved' => $saved !== null,
            'isSaved' => $isSaved,
        ]);
    }

    public function save(): void
    {
        $filters = PlayerSearch::from($_POST)->query();
        if ($filters === []) {
            flash_to('/spelers', 'info', 'Er is niets om te bewaren. Kies eerst een filter.');
        }
        $filters = array_map(strval(...), $filters);
        Db::run('INSERT INTO saved_searches (user_id, filters) VALUES (?, ?) ON DUPLICATE KEY UPDATE filters = VALUES(filters)', [Auth::player()->id, json_encode($filters, JSON_THROW_ON_ERROR)]);
        flash_to('/spelers', 'good', 'Je zoekopdracht is bewaard. Je krijgt hem voortaan meteen te zien.');
    }

    public function forget(): void
    {
        Db::run('DELETE FROM saved_searches WHERE user_id = ?', [Auth::player()->id]);
        flash_to('/spelers', 'good', 'Je bewaarde zoekopdracht is gewist.');
    }

    public function online(): void
    {
        $pager = new Pager(PlayerSearch::onlineCount());
        View::page('spelers/online', ['title' => 'Wie is online', 'rows' => PlayerSearch::online($pager), 'pager' => $pager, 'total' => Statistics::players()['total']]);
    }

    public function staff(): void
    {
        $rows = Db::all('SELECT ' . PlayerSearch::ROW . ', u.role ' . PlayerSearch::FROM . " WHERE u.role IN ('admin', 'secretary', 'assistant') ORDER BY FIELD(u.role, 'admin', 'secretary', 'assistant'), u.id");
        $groups = [];
        foreach ($rows as $row) {
            $groups[$row['role']][] = $row;
        }
        View::page('spelers/staff', ['title' => 'De crew', 'groups' => $groups]);
    }
}
