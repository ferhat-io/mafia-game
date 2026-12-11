<?php

/**
 * Gedeelde regels voor wie werkt: een werkplek tegelijk en taken per nacht.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class Work
{
    /** Waarom de speler geen nieuw werk kan aannemen, of null als hij vrij is. */
    public static function busy(Player $player): ?string
    {
        if ($player->jobRankId !== null) {
            return 'Je hebt al een baan. Neem eerst ontslag.';
        }
        $company = self::companyId($player->id);

        return $company === null ? null : 'Je werkt al bij ' . Db::value('SELECT name FROM companies WHERE id = ?', [$company]) . '.';
    }

    /** Bedrijf waar de speler directeur of werknemer is. */
    public static function companyId(int $playerId): ?int
    {
        $id = Db::value('SELECT id FROM companies WHERE director_id = ? LOCK IN SHARE MODE', [$playerId])
            ?? Db::value('SELECT company_id FROM company_members WHERE user_id = ? LOCK IN SHARE MODE', [$playerId]);

        return $id === null ? null : (int) $id;
    }

    /** Doet een taak hoogstens een keer per nacht. */
    public static function nightly(string $task, callable $fn): void
    {
        if (Db::run('INSERT IGNORE INTO work_nights (task, night) VALUES (?, CURDATE())', [$task])->rowCount() === 1) {
            $fn();
        }
    }

    /**
     * Zet meerdere spelers op slot, altijd van laag naar hoog.
     *
     * @param list<int> $ids
     * @param callable(array<int, Player>): mixed $fn
     */
    public static function withPlayers(array $ids, callable $fn): mixed
    {
        $ids = array_unique($ids);
        sort($ids);

        return self::lockNext($ids, $fn, []);
    }

    private static function lockNext(array $ids, callable $fn, array $players): mixed
    {
        $id = array_shift($ids);

        return $id === null ? $fn($players) : Player::act($id, static fn (Player $p): mixed => self::lockNext($ids, $fn, $players + [$p->id => $p]));
    }
}
