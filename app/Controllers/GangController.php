<?php

/**
 * Alle bendes, hun profiel, oprichten en solliciteren.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Db, Flash, Pager, View};
use App\Game\{Gang, GangMembers, GangRight, GangWar, Markup};

final class GangController extends GangBaseController
{
    public function index(): void
    {
        $search = is_string($_GET['zoek'] ?? null) ? trim($_GET['zoek']) : '';
        $like = '%' . addcslashes($search, '%_\\') . '%';
        $pager = new Pager((int) Db::value('SELECT COUNT(*) FROM gangs WHERE name LIKE ? OR tag LIKE ?', [$like, $like]), 20);
        View::page('bendes/lijst', [
            'title' => 'Alle bendes',
            'gangs' => Gang::where('g.name LIKE ? OR g.tag LIKE ?', [$like, $like], $pager->limit()),
            'own' => Db::value('SELECT name FROM gangs WHERE id = ?', [$this->me()->gangId ?? 0]),
            'search' => $search,
            'pager' => $pager,
            'applied' => array_column(GangMembers::applicationsOf($this->me()->id), 'gang_id'),
        ]);
    }

    public function wars(): void
    {
        $pager = new Pager((int) Db::value('SELECT COUNT(*) FROM gang_wars'), 20);
        View::page('bendes/oorlogen', ['title' => 'Bendeoorlogen', 'wars' => GangWar::all($pager->limit()), 'pager' => $pager]);
    }

    public function show(string $id): void
    {
        $gang = ctype_digit($id) ? Gang::find((int) $id) : null;
        if ($gang === null) {
            http_response_code(404);
            View::page('not-found', ['title' => 'Niet gevonden']);

            return;
        }
        $me = $this->me();
        $mine = $me->gangId === null || $me->gangId === $gang->id ? null : Gang::find($me->gangId);
        $wars = GangWar::of($gang->id);
        View::page('bendes/profiel', [
            'title' => $gang->name,
            'gang' => $gang,
            'members' => $gang->members(),
            'wars' => $wars,
            'application' => array_find(GangMembers::applicationsOf($me->id), static fn (array $a): bool => $a['gang_id'] === $gang->id),
            'mine' => $mine,
            'atWar' => $mine !== null && in_array($mine->id, array_column($wars, 'enemy_id'), true),
            'canDeclare' => $mine !== null && $mine->can($me->id, GangRight::War),
        ]);
    }

    public function found(): void
    {
        Flash::keepInput('name', 'tag', 'description');
        $this->attempt('/bende', fn (): string => GangMembers::found($this->me(), input('name'), input('tag'), Markup::clean(input('description'), (int) config('bendes.description_max'))));
    }

    public function apply(string $id): void
    {
        $this->attempt('/bende/' . (int) $id, fn (): string => GangMembers::apply($this->me(), (int) $id, Markup::clean(input('motivation'), (int) config('bendes.motivation_max'))));
    }

    public function withdraw(string $id): void
    {
        $this->attempt('/bende', fn (): string => GangMembers::withdraw($this->me(), (int) $id));
    }
}
