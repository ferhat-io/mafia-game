<?php

/**
 * De leiding van een bende: sollicitaties, rollen, teksten en plaatsen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Game\{GangLeadership, GangMembers, Markup};

final class GangStaffController extends GangBaseController
{
    private const string PAGE = '/bende/leiding';

    public function index(): void
    {
        $gang = $this->gang();
        $this->tab('leiding', 'Leiding van de bende', $gang, [
            'members' => $gang->members(),
            'applications' => GangMembers::applicationsFor($gang->id),
        ]);
    }

    public function accept(string $id): void
    {
        $this->attempt(self::PAGE, fn (): string => GangMembers::accept($this->me(), (int) $id));
    }

    public function decline(string $id): void
    {
        $this->attempt(self::PAGE, fn (): string => GangMembers::decline($this->me(), (int) $id));
    }

    public function texts(): void
    {
        $this->attempt(self::PAGE, fn (): string => GangLeadership::texts(
            $this->me(),
            Markup::clean(input('announcement'), (int) config('bendes.announcement_max')),
            Markup::clean(input('description'), (int) config('bendes.description_max')),
        ));
    }

    public function broadcast(): void
    {
        $this->attempt(self::PAGE, fn (): string => GangLeadership::broadcast($this->me(), Markup::clean(input('message'), (int) config('bendes.broadcast_max'))));
    }

    public function rename(): void
    {
        $this->attempt(self::PAGE, fn (): string => GangLeadership::rename($this->me(), input('name'), input('tag')));
    }

    public function expand(): void
    {
        $this->attempt(self::PAGE, fn (): string => GangLeadership::expand($this->me(), amount('slots')));
    }

    public function role(string $id): void
    {
        $rights = is_array($_POST['rights'] ?? null) ? array_filter($_POST['rights'], is_string(...)) : [];
        $this->attempt(self::PAGE, fn (): string => GangLeadership::setRole($this->me(), (int) $id, input('role') === 'underboss', $rights));
    }

    public function transfer(): void
    {
        $this->attempt(self::PAGE, fn (): string => GangLeadership::transfer($this->me(), (int) input('member')));
    }

    public function disband(): void
    {
        $this->attempt('/bende', fn (): string => GangMembers::disband($this->me()));
    }
}
