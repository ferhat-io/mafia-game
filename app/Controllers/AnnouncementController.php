<?php

/**
 * Aankondigingen van de crew.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Flash, Pager, View};
use App\Game\{Announcement, Markup};

final class AnnouncementController
{
    public function index(): void
    {
        $id = Auth::player()->id;
        $pager = new Pager(Announcement::count(), 10);
        $unread = Announcement::unread($id);
        Announcement::markRead($id);
        View::page('gemeenschap/aankondigingen', [
            'title' => 'Aankondigingen',
            'items' => Announcement::all($pager->limit()),
            'pager' => $pager,
            'unread' => $unread,
        ]);
    }

    public function publish(): void
    {
        $result = Announcement::publish(Auth::player()->id, Markup::clean(str_replace("\n", ' ', input('title')), 120), Markup::clean(input('body'), 5000));
        if (is_string($result)) {
            Flash::keepInput('title', 'body');
        }
        flash_to('/aankondigingen', is_string($result) ? 'info' : 'good', is_string($result) ? $result . '.' : 'De aankondiging staat online. Alle spelers krijgen er een teller bij.');
    }

    public function remove(string $id): void
    {
        Announcement::remove((int) $id);
        flash_to('/aankondigingen', 'good', 'De aankondiging is gewist.');
    }
}
