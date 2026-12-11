<?php

/**
 * Voorpagina van het beheer, notitieblok van de crew en taken.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Game\Admin\{Crons, Notes, Overview, Reports, Rights, StaffLog};
use App\Game\Markup;

final class AdminHomeController extends AdminBaseController
{
    public function index(): void
    {
        $me = $this->me();
        $this->screen('overzicht', 'Beheer', [
            'players' => Overview::players(),
            'money' => Overview::money(),
            'newest' => Overview::newest(),
            'reports' => Reports::open(),
            'notes' => Notes::of(null, 10),
            'logs' => Rights::can($me, 'crewlog') ? StaffLog::latest() : null,
            'crons' => Rights::can($me, 'settings') ? Crons::all() : null,
        ]);
    }

    public function addNote(): void
    {
        $this->need('players');
        $this->attempt('/beheer#notities', fn (): string => Notes::add($this->me(), Markup::clean(input('body'), 1000)));
    }

    public function removeNote(string $id): void
    {
        $this->need('players');
        $back = preg_match('#^/beheer/speler/\d+$#', input('back')) ? input('back') : '/beheer';
        $this->attempt("{$back}#notities", fn (): string => Notes::remove($this->me(), (int) $id));
    }

    public function crons(): void
    {
        $this->need('settings');
        $this->screen('taken', 'Taken', ['crons' => Crons::all()]);
    }

    public function runCron(): void
    {
        $this->need('settings');
        $this->attempt('/beheer/taken', fn (): string => Crons::run($this->me(), input('name')));
    }
}
