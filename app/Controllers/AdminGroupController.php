<?php

/**
 * Bendes en bedrijven in het beheer.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Db, Pager};
use App\Game\Admin\GroupDesk;
use App\Game\{Company, Gang, GangWar};

final class AdminGroupController extends AdminBaseController
{
    public function gangs(): void
    {
        $this->need('groups');
        $search = self::query('naam');
        $like = '%' . addcslashes($search, '%_\\') . '%';
        $pager = new Pager((int) Db::value('SELECT COUNT(*) FROM gangs WHERE name LIKE ?', [$like]));
        $this->screen('bendes', 'Bendes', ['gangs' => Gang::where('g.name LIKE ?', [$like], $pager->limit()), 'pager' => $pager, 'search' => $search]);
    }

    public function gang(string $id): void
    {
        $this->need('groups');
        $gang = Gang::find((int) $id) ?? flash_to('/beheer/bendes', 'info', 'Die bende bestaat niet.');
        $this->screen('bende', $gang->name, ['gang' => $gang, 'members' => $gang->members(), 'wars' => GangWar::of($gang->id), 'events' => $gang->events('', 12), 'fields' => GroupDesk::gangFields()]);
    }

    public function creditGang(string $id): void
    {
        $this->need('groups');
        $this->onlyOnce('/beheer/bende/' . (int) $id);
        $this->attempt('/beheer/bende/' . (int) $id, fn (): string => GroupDesk::creditGang($this->me(), (int) $id, input('way') === 'take', amount('cash'), amount('crystals'), self::line('reason')));
    }

    public function editGang(string $id): void
    {
        $this->need('groups');
        $this->attempt('/beheer/bende/' . (int) $id, fn (): string => GroupDesk::editGang($this->me(), (int) $id, array_filter($_POST, is_string(...))));
    }

    public function endWar(string $id): void
    {
        $this->need('groups');
        $back = preg_match('#^\d+$#', input('back')) ? '/beheer/bende/' . input('back') : '/beheer/bendes';
        $this->attempt($back, fn (): string => GroupDesk::endWar($this->me(), (int) $id));
    }

    public function endGang(string $id): void
    {
        $this->need('delete');
        $this->attempt('/beheer/bende/' . (int) $id, fn (): string => GroupDesk::endGang($this->me(), (int) $id, input('typed'), self::line('reason')));
    }

    public function companies(): void
    {
        $this->need('groups');
        $pager = new Pager(Company::count());
        $this->screen('bedrijven', 'Bedrijven', ['companies' => Company::ranking($pager), 'pager' => $pager]);
    }

    public function company(string $id): void
    {
        $this->need('groups');
        $company = Company::find((int) $id) ?? flash_to('/beheer/bedrijven', 'info', 'Dat bedrijf bestaat niet.');
        $this->screen('bedrijf', $company->name, ['company' => $company, 'members' => $company->members(), 'logs' => $company->logs(), 'fields' => GroupDesk::companyFields()]);
    }

    public function creditCompany(string $id): void
    {
        $this->need('groups');
        $this->onlyOnce('/beheer/bedrijf/' . (int) $id);
        $this->attempt('/beheer/bedrijf/' . (int) $id, fn (): string => GroupDesk::creditCompany($this->me(), (int) $id, input('way') === 'take', amount('cash'), self::line('reason')));
    }

    public function editCompany(string $id): void
    {
        $this->need('groups');
        $this->attempt('/beheer/bedrijf/' . (int) $id, fn (): string => GroupDesk::editCompany($this->me(), (int) $id, array_filter($_POST, is_string(...))));
    }

    public function endCompany(string $id): void
    {
        $this->need('delete');
        $this->attempt('/beheer/bedrijf/' . (int) $id, fn (): string => GroupDesk::endCompany($this->me(), (int) $id, input('typed'), self::line('reason')));
    }
}
