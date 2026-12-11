<?php

/**
 * Contacten, vrienden en zwarte lijst.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Flash, Pager, View};
use App\Game\{ContactKind, Contacts, PlainText, Player};

final class ContactListController
{
    public function contacts(): void
    {
        $this->show(ContactKind::Contact);
    }

    public function friends(): void
    {
        $this->show(ContactKind::Friend);
    }

    public function blocked(): void
    {
        $this->show(ContactKind::Blocked);
    }

    public function add(): void
    {
        [$me, $kind, $other] = $this->target();
        if ($other->id === $me->id) {
            flash_to($kind->path(), 'info', 'Jezelf toevoegen heeft weinig zin.');
        }
        Contacts::add($me->id, $other->id, $kind, $this->note())
            ? Flash::add('good', $kind->added($other->name))
            : Flash::add('info', "{$other->name} staat al op deze lijst.");
        $this->back($kind, $other);
    }

    public function remove(): void
    {
        [$me, $kind, $other] = $this->target();
        if (Contacts::remove($me->id, $other->id, $kind)) {
            Flash::add('good', $kind->removed($other->name));
        }
        $this->back($kind, $other);
    }

    public function saveNote(): void
    {
        [$me, $kind, $other] = $this->target();
        Contacts::note($me->id, $other->id, $kind, $this->note());
        Flash::add('good', "Je notitie bij {$other->name} is bewaard.");
        $this->back($kind, $other);
    }

    private function show(ContactKind $kind): void
    {
        $me = Auth::player();
        $pager = new Pager(Contacts::count($me->id, $kind));
        View::page('spelers/contacts', [
            'title' => 'Contacten',
            'kind' => $kind,
            'rows' => Contacts::list($me->id, $kind, $pager),
            'pager' => $pager,
            'top' => $kind === ContactKind::Contact ? [] : Contacts::top($kind),
            'tiles' => [
                ['Contacten', num(Contacts::count($me->id, ContactKind::Contact)), 'contact'],
                ['Vrienden', num(Contacts::count($me->id, ContactKind::Friend)), 'handshake'],
                ['Hebben jou als vriend', num(Contacts::countAdded($me->id, ContactKind::Friend)), 'heart'],
                ['Hebben jou op de zwarte lijst', num(Contacts::countAdded($me->id, ContactKind::Blocked)), 'skull'],
            ],
        ]);
    }

    /** @return array{Player, ContactKind, Player} */
    private function target(): array
    {
        $kind = ContactKind::tryFrom(input('lijst')) ?? redirect('/contacten');
        $name = input('naam');
        $other = $name === '' ? null : Player::named($name);
        if ($other === null) {
            Flash::keepInput('naam', 'notitie');
            flash_to($kind->path(), 'info', $name === '' ? 'Vul de naam van een speler in.' : "Er is geen speler die {$name} heet.");
        }

        return [Auth::player(), $kind, $other];
    }

    private function note(): string
    {
        return mb_substr(PlainText::clean(strtr(input('notitie'), "\r\n", '  ')), 0, (int) config('spelers.note_max'));
    }

    private function back(ContactKind $kind, Player $other): never
    {
        redirect(input('terug') === 'profiel' ? profile_url($other->name) : $kind->path());
    }
}
