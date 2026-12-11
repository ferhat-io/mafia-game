<?php

/**
 * Tellers in het menu, per pad.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class Badges
{
    /** @return array<string, int> pad => aantal */
    public static function for(Player $player): array
    {
        return [
            '/postvak' => Mailbox::unread($player->id),
            '/aankondigingen' => Announcement::unread($player->id),
            '/gebeurtenissen' => (int) Db::value('SELECT COUNT(*) FROM player_events WHERE user_id = ? AND read_at IS NULL', [$player->id]),
        ];
    }
}
