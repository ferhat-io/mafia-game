<?php

/**
 * Rol van een account.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

enum Role: string
{
    case Npc = 'npc';
    case Member = 'member';
    case Assistant = 'assistant';
    case Secretary = 'secretary';
    case Admin = 'admin';

    public function isStaff(): bool
    {
        return in_array($this, [self::Assistant, self::Secretary, self::Admin], true);
    }
}
