<?php

/**
 * Meldingen en contactberichten afhandelen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Game\Admin\Reports;

final class AdminReportController extends AdminBaseController
{
    public function reports(): void
    {
        $this->need('reports');
        $open = self::query('toon') !== 'klaar';
        [$rows, $pager] = Reports::reports($open);
        $this->screen('meldingen', 'Meldingen', ['rows' => $rows, 'pager' => $pager, 'isOpen' => $open, 'counts' => Reports::open()]);
    }

    public function contact(): void
    {
        $this->need('reports');
        $open = self::query('toon') !== 'klaar';
        [$rows, $pager] = Reports::contact($open);
        $this->screen('contact', 'Contactberichten', ['rows' => $rows, 'pager' => $pager, 'isOpen' => $open, 'counts' => Reports::open()]);
    }

    public function close(string $id): void
    {
        $this->need('reports');
        $status = input('status');
        $this->attempt('/beheer/meldingen' . ($status === 'open' ? '?toon=klaar' : ''), fn (): string => Reports::close($this->me(), (int) $id, $status));
    }

    public function closeContact(string $id): void
    {
        $this->need('reports');
        $open = input('status') === 'open';
        $this->attempt('/beheer/contact' . ($open ? '?toon=klaar' : ''), fn (): string => Reports::closeContact($this->me(), (int) $id, $open));
    }
}
