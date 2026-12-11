<?php

/**
 * Een bedrijf leiden: personeel, kas, uitbreiden en sluiten.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Db, Flash, View};
use App\Game\{Company, CompanyOffice, Player, Work};

final class CompanyManageController
{
    use RunsRule;

    public function staff(): void
    {
        $company = $this->company();
        View::page('werk/company-staff', [
            'title' => 'Personeel',
            'company' => $company,
            'members' => $company->members(),
            'applications' => $company->applications(),
            'ranks' => Company::ranksOf($company->typeId),
        ]);
    }

    public function office(): void
    {
        View::page('werk/company-office', ['title' => 'Beheer', 'company' => $this->company()]);
    }

    public function rank(): void
    {
        $this->withMember(static fn (Player $d, Player $m): array => CompanyOffice::setRank($d, $m, (int) input('rank')));
    }

    public function wage(): void
    {
        $this->withMember(static fn (Player $d, Player $m): array => CompanyOffice::setWage($d, $m, amount('wage')));
    }

    public function bonus(): void
    {
        $this->withMember(static fn (Player $d, Player $m): array => CompanyOffice::bonus($d, $m, amount('amount')));
    }

    public function fire(): void
    {
        $this->withMember(CompanyOffice::fire(...));
    }

    public function handOver(): void
    {
        $this->withMember(CompanyOffice::handOver(...), '/bedrijf');
    }

    public function accept(): void
    {
        $applicationId = (int) input('application');
        $applicantId = Db::value('SELECT user_id FROM company_applications WHERE id = ? AND company_id = ?', [$applicationId, $this->company()->id]);
        if ($applicantId === null) {
            flash_to('/bedrijf/personeel', 'info', 'Die sollicitatie is er niet meer.');
        }
        Flash::add(...Player::actBoth(Auth::player()->id, (int) $applicantId, static fn (Player $d, Player $a): array => CompanyOffice::accept($d, $a, $applicationId)));
        redirect('/bedrijf/personeel');
    }

    public function decline(): void
    {
        $this->run(static fn (Player $d): array => CompanyOffice::decline($d, (int) input('application')), '/bedrijf/personeel');
    }

    public function withdraw(): void
    {
        $this->run(static fn (Player $d): array => CompanyOffice::withdraw($d, amount('amount')), '/bedrijf');
    }

    public function payOwed(): void
    {
        $this->withEveryone(CompanyOffice::payOwed(...), '/bedrijf');
    }

    public function expand(): void
    {
        $this->run(CompanyOffice::expand(...), '/bedrijf/beheer');
    }

    public function secure(): void
    {
        $this->run(CompanyOffice::secure(...), '/bedrijf/beheer');
    }

    public function save(): void
    {
        $this->run(static fn (Player $d): array => CompanyOffice::saveDetails($d, input('name'), input('description'), input('hiring') === '1'), '/bedrijf/beheer');
    }

    public function close(): void
    {
        $this->withEveryone(CompanyOffice::close(...), '/bedrijf');
    }

    /** Het bedrijf dat de speler leidt; anders gaat hij terug. */
    private function company(): Company
    {
        $company = Company::of(Auth::player()->id);
        if ($company === null || !$company->isLedBy(Auth::player()->id)) {
            flash_to('/bedrijf', 'info', 'Dat mag alleen de directeur.');
        }

        return $company;
    }

    /** @param callable(Player, Player): array{string, string} $rule directeur en werknemer */
    private function withMember(callable $rule, string $to = '/bedrijf/personeel'): never
    {
        $company = $this->company();
        $memberId = (int) input('member');
        if (!in_array($memberId, $this->memberIds($company), true)) {
            flash_to('/bedrijf/personeel', 'info', 'Die speler werkt niet in jouw bedrijf.');
        }
        Flash::add(...Player::actBoth($company->directorId, $memberId, $rule));
        redirect($to);
    }

    /** @param callable(Player, array<int, Player>): array{string, string} $rule directeur en iedereen */
    private function withEveryone(callable $rule, string $to): never
    {
        $company = $this->company();
        $directorId = $company->directorId;
        Flash::add(...Work::withPlayers([$directorId, ...$this->memberIds($company)], static fn (array $players): array => $rule($players[$directorId], $players)));
        redirect($to);
    }

    /** @return list<int> */
    private function memberIds(Company $company): array
    {
        return array_map(intval(...), array_column($company->members(), 'user_id'));
    }
}
