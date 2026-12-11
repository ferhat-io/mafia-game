<?php

/**
 * Bedrijven bekijken, oprichten, erbij gaan werken en overvallen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Db, Flash, Pager, View};
use App\Game\{Company, CompanyWork, Player, Work};

final class CompanyController
{
    use RunsRule;

    public function home(): void
    {
        $player = Auth::player();
        $company = Company::of($player->id);
        if ($company === null) {
            View::page('werk/company-none', [
                'title' => 'Bedrijf',
                'busy' => Work::busy($player),
                'total' => Company::count(),
                'applications' => Db::all('SELECT c.id, c.name, a.created_at FROM company_applications a JOIN companies c ON c.id = a.company_id WHERE a.user_id = ? ORDER BY a.id DESC', [$player->id]),
            ]);

            return;
        }
        $members = $company->members();
        View::page('werk/company-home', [
            'title' => $company->name,
            'company' => $company,
            'members' => $members,
            'mine' => array_find($members, static fn (array $m): bool => (int) $m['user_id'] === $player->id),
            'logs' => $company->logs(),
        ]);
    }

    public function index(): void
    {
        $types = Company::types();
        $typeId = (int) ($_GET['soort'] ?? 0);
        $typeId = in_array($typeId, array_map(intval(...), array_column($types, 'id')), true) ? $typeId : 0;
        $pager = new Pager(Company::count($typeId));
        View::page('werk/companies', [
            'title' => 'Bedrijven',
            'types' => $types,
            'typeId' => $typeId,
            'companies' => Company::ranking($pager, $typeId),
            'pager' => $pager,
            'total' => Company::count(),
        ]);
    }

    public function show(string $id): void
    {
        $player = Auth::player();
        $company = Company::find((int) $id) ?? $this->missing();
        View::page('werk/company', [
            'title' => $company->name,
            'company' => $company,
            'members' => $company->members(),
            'mine' => Work::companyId($player->id) === $company->id,
            'applied' => Db::value('SELECT 1 FROM company_applications WHERE user_id = ? AND company_id = ?', [$player->id, $company->id]) !== null,
            'cannotApply' => CompanyWork::cannotApply($player, $company),
            'cannotRob' => CompanyWork::cannotRob($player, $company),
        ]);
    }

    public function create(): void
    {
        if (Company::of(Auth::player()->id) !== null) {
            redirect('/bedrijf');
        }
        $types = Company::types();
        $picked = array_find($types, static fn (array $t): bool => (int) $t['id'] === (int) ($_GET['soort'] ?? 0)) ?? array_first($types);
        View::page('werk/company-create', ['title' => 'Bedrijf oprichten', 'types' => $types, 'picked' => $picked, 'ranks' => Company::ranksOf((int) $picked['id']), 'busy' => Work::busy(Auth::player())]);
    }

    public function found(): void
    {
        $typeId = (int) input('type');
        [$type, $text] = Player::act(Auth::player()->id, static fn (Player $p): array => CompanyWork::found($p, $typeId, input('name')));
        Flash::add($type, $text);
        if ($type !== 'good') {
            Flash::keepInput('name');
            redirect("/bedrijf/oprichten?soort={$typeId}");
        }
        redirect('/bedrijf');
    }

    public function apply(string $id): void
    {
        [$type, $text] = Player::act(Auth::player()->id, static fn (Player $p): array => CompanyWork::apply($p, (int) $id, input('message')));
        if ($type !== 'good') {
            Flash::keepInput('message');
        }
        flash_to("/bedrijf/{$id}", $type, $text);
    }

    public function cancel(string $id): void
    {
        $this->run(static fn (Player $p): array => CompanyWork::cancelApplication($p, (int) $id), '/bedrijf');
    }

    public function rob(string $id): void
    {
        $this->run(static fn (Player $p): array => CompanyWork::rob($p, (int) $id), '/bedrijf/' . (int) $id);
    }

    public function deposit(): void
    {
        $this->run(static fn (Player $p): array => CompanyWork::deposit($p, amount('amount')), '/bedrijf');
    }

    public function leave(): void
    {
        $this->run(CompanyWork::leave(...), '/bedrijf');
    }

    public function perks(): void
    {
        View::page('werk/company-perks', ['title' => 'Bedrijfspunten', 'company' => Company::of(Auth::player()->id)]);
    }

    public function redeem(): void
    {
        $this->run(static fn (Player $p): array => CompanyWork::redeem($p, input('perk')), '/bedrijf/punten');
    }
}
