<?php

/**
 * Logboeken lezen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Game\Admin\{LogBook, Rights, StaffLog};

final class AdminLogController extends AdminBaseController
{
    public function index(): void
    {
        $this->need('logs');
        redirect('/beheer/logboek/overdrachten');
    }

    public function show(string $key): void
    {
        $this->need('logs');
        $log = LogBook::find($key) ?? flash_to('/beheer', 'info', 'Dat logboek bestaat niet.');
        $this->need($log->right);
        $name = self::query('naam');
        $kind = self::query('soort');
        $days = isset($_GET['dagen'], LogBook::PERIODS[(int) $_GET['dagen']]) ? (int) $_GET['dagen'] : 7;
        [$rows, $pager] = $log->page($name, $kind, $days);
        // Wie in de post van spelers leest, laat een spoor na.
        if ($key === 'post') {
            StaffLog::add($this->me(), 'post', $name === '' ? 'las de post van spelers' : "las de post van {$name}");
        }
        $this->screen('logboek', 'Logboek', [
            'log' => $log, 'rows' => $rows, 'pager' => $pager, 'name' => $name, 'kind' => $kind, 'days' => $days,
            'books' => array_filter(LogBook::all(), fn (LogBook $b): bool => Rights::can($this->me(), $b->right)),
        ]);
    }
}
