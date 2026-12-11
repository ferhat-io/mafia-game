<?php

/**
 * Logboek van de crew: wie deed wat, met wie en wanneer.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game\Admin;

use App\Core\Db;
use App\Game\Player;

final class StaffLog
{
    public const array KINDS = [
        'speler' => ['Spelers aangepast', 'user-cog'],
        'krediet' => ['Gegeven en afgenomen', 'gift'],
        'straf' => ['Straffen', 'gavel'],
        'melding' => ['Meldingen', 'flag'],
        'nieuws' => ['Aankondigingen, krant en polls', 'megaphone'],
        'forum' => ['Forum en prikborden', 'messages-square'],
        'iedereen' => ['Alle spelers', 'users'],
        'groep' => ['Bendes en bedrijven', 'building-2'],
        'inhoud' => ['Spelinhoud', 'boxes'],
        'instelling' => ['Instellingen en taken', 'settings'],
        'post' => ['Post gelezen', 'mail-open'],
        'notitie' => ['Notities', 'notebook-pen'],
    ];

    /** Schrijft een actie op; de tekst leest als een zin na de naam van het crewlid. */
    public static function add(Player $actor, string $kind, string $message, ?Player $target = null): void
    {
        Db::run(
            'INSERT INTO staff_logs (staff_id, staff_name, kind, message, target_id, target_name, ip, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
            [$actor->id, $actor->name, $kind, mb_substr($message, 0, 500), $target?->id, $target->name ?? '', $_SERVER['REMOTE_ADDR'] ?? ''],
        );
    }

    /** @return list<array> */
    public static function latest(int $limit = 8, ?int $targetId = null): array
    {
        return Db::all('SELECT * FROM staff_logs' . ($targetId === null ? '' : ' WHERE target_id = ?') . " ORDER BY id DESC LIMIT {$limit}", $targetId === null ? [] : [$targetId]);
    }
}
