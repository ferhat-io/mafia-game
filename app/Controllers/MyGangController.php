<?php

/**
 * De tabbladen van je eigen bende.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Pager, View};
use App\Game\{Gang, GangArmory, GangCrime, GangMembers, GangRight, GangVault, GangWall, GangWar, Inventory};

final class MyGangController extends GangBaseController
{
    public function index(): void
    {
        $gang = $this->gangOrNull();
        if ($gang === null) {
            View::page('bendes/geen', [
                'title' => 'Bende',
                'applications' => GangMembers::applicationsOf($this->me()->id),
                'gangs' => Gang::where('1', [], 'LIMIT 5'),
            ]);

            return;
        }
        $pager = new Pager(GangWall::total($gang->id), 6);
        $this->tab('overzicht', $gang->name, $gang, [
            'job' => GangCrime::current($gang->id),
            'wars' => GangWar::of($gang->id),
            'posts' => GangWall::posts($gang->id, $pager->limit()),
            'pager' => $pager,
            'events' => $gang->events('', 7),
        ]);
    }

    public function members(): void
    {
        $gang = $this->gang();
        $this->tab('leden', 'Leden van de bende', $gang, ['members' => $gang->members()]);
    }

    public function kick(string $id): void
    {
        $this->attempt('/bende/leden', fn (): string => GangMembers::kick($this->me(), (int) $id));
    }

    public function leave(): void
    {
        $this->attempt('/bende', fn (): string => GangMembers::leave($this->me()));
    }

    public function vault(): void
    {
        $gang = $this->gang();
        $this->tab('kas', 'Kas van de bende', $gang, ['members' => $gang->members(), 'events' => $gang->events('vault', 12)]);
    }

    public function donate(): void
    {
        $this->attempt('/bende/kas', fn (): string => GangVault::donate($this->me(), amount('cash'), amount('crystals')));
    }

    public function payOut(): void
    {
        $this->attempt('/bende/kas', fn (): string => GangVault::payOut($this->me(), (int) input('member'), amount('cash'), amount('crystals')));
    }

    public function share(): void
    {
        $this->attempt('/bende/kas', fn (): string => GangVault::share($this->me(), amount('cash'), amount('crystals')));
    }

    public function armory(): void
    {
        $gang = $this->gang();
        $this->tab('wapens', 'Wapenkamer', $gang, [
            'stock' => GangArmory::stock($gang->id),
            'loans' => GangArmory::loans($gang->id),
            'own' => Inventory::of($this->me()->id),
            'members' => $gang->members(),
            'events' => $gang->events('armory', 8),
        ]);
    }

    public function giveItem(): void
    {
        $this->attempt('/bende/wapens', fn (): string => GangArmory::donate($this->me(), (int) input('item'), amount('quantity')));
    }

    public function lendItem(): void
    {
        $this->attempt('/bende/wapens', fn (): string => GangArmory::lend($this->me(), (int) input('item'), (int) input('member')));
    }

    public function returnItem(): void
    {
        $this->attempt('/bende/wapens', fn (): string => GangArmory::giveBack($this->me(), (int) input('item')));
    }

    public function takeItem(): void
    {
        $this->attempt('/bende/wapens', fn (): string => GangArmory::takeBack($this->me(), (int) input('member'), (int) input('item')));
    }

    public function crimes(): void
    {
        $gang = $this->gang();
        $this->tab('misdaad', 'Misdaad met de bende', $gang, [
            'job' => GangCrime::current($gang->id),
            'crimes' => GangCrime::all(),
            'history' => GangCrime::history($gang->id),
        ]);
    }

    public function crimeReport(string $id): void
    {
        $gang = $this->gang();
        $job = GangCrime::report($gang->id, (int) $id);
        if ($job === null) {
            redirect('/bende/misdaad');
        }
        $this->tab('verslag', $job['name'], $gang, ['job' => $job]);
    }

    public function startCrime(): void
    {
        $this->attempt('/bende/misdaad', fn (): string => GangCrime::start($this->me(), (int) input('crime')));
    }

    public function cancelCrime(): void
    {
        $this->attempt('/bende/misdaad', fn (): string => GangCrime::cancel($this->me()));
    }

    public function war(): void
    {
        $gang = $this->gang();
        $this->tab('oorlog', 'Oorlog', $gang, [
            'wars' => GangWar::of($gang->id),
            'targets' => in_array(GangRight::War, $gang->rights($this->me()->id), true) ? GangWar::targets($gang->id) : [],
            'fights' => GangWar::fights($gang->id),
            'against' => (int) ($_GET['tegen'] ?? 0),
        ]);
    }

    public function declareWar(): void
    {
        $this->attempt('/bende/oorlog', fn (): string => GangWar::declare($this->me(), (int) input('gang')));
    }

    public function surrender(string $id): void
    {
        $this->attempt('/bende/oorlog', fn (): string => GangWar::offer($this->me(), (int) $id, input('message')));
    }

    public function revokeSurrender(string $id): void
    {
        $this->attempt('/bende/oorlog', fn (): string => GangWar::revoke($this->me(), (int) $id));
    }

    public function acceptSurrender(string $id): void
    {
        $this->attempt('/bende/oorlog', fn (): string => GangWar::accept($this->me(), (int) $id));
    }

    public function declineSurrender(string $id): void
    {
        $this->attempt('/bende/oorlog', fn (): string => GangWar::decline($this->me(), (int) $id));
    }

    public function post(): void
    {
        $this->attempt('/bende', fn (): string => GangWall::add($this->me(), input('body')));
    }

    public function editPost(string $id): void
    {
        $this->attempt('/bende', fn (): string => GangWall::edit($this->me(), (int) $id, input('body')));
    }

    public function deletePost(string $id): void
    {
        $this->attempt('/bende', fn (): string => GangWall::delete($this->me(), (int) $id));
    }
}
