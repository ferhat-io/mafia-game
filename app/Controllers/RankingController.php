<?php

/**
 * Toplijsten en cijfers over het spel.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Db, View};
use App\Game\{PlayerSearch, Ranking, Statistics};

final class RankingController
{
    public function index(): void
    {
        $this->players('level');
    }

    public function show(string $list): void
    {
        match (true) {
            $list === 'bendes' => $this->gangs(),
            isset(Ranking::LISTS[$list]) && $list !== 'level' => $this->players($list),
            default => redirect('/toplijst'),
        };
    }

    public function statistics(): void
    {
        View::page('spelers/statistics', [
            'title' => 'Statistieken',
            'players' => Statistics::players(),
            'online' => PlayerSearch::onlineCount(),
            'money' => Statistics::money(),
            'activity' => Statistics::activity(),
            'cities' => Statistics::cities(),
        ]);
    }

    private function players(string $list): void
    {
        $who = in_array($_GET['wie'] ?? '', ['vip', 'gewoon'], true) ? $_GET['wie'] : '';
        View::page('spelers/ranking', [
            'title' => 'Toplijst',
            'list' => $list,
            'who' => $who,
            'rows' => Ranking::players($list, $who),
            'place' => Ranking::place($list, $who, Auth::player()->id),
            'total' => Ranking::total($who),
        ]);
    }

    private function gangs(): void
    {
        View::page('spelers/ranking-gangs', [
            'title' => 'Toplijst',
            'rows' => Ranking::gangs(),
            'place' => Ranking::gangPlace(Auth::player()->gangId),
            'total' => (int) Db::value('SELECT COUNT(*) FROM gangs'),
        ]);
    }
}
