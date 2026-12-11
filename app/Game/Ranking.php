<?php

/**
 * Ranglijsten van spelers en bendes.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class Ranking
{
    /** pad => [label, icoon, SQL om op te sorteren, uitleg, toon het cijfer] */
    public const array LISTS = [
        'level' => ['Level', 'star', 'p.level * 1000000000000 + p.xp', 'De hoogste levels.', true],
        'geld' => ['Geld', 'banknote', 'p.cash', 'Wie het meeste geld op zak heeft. Wat op de bank staat, telt niet mee.', true],
        'kristallen' => ['Kristallen', 'gem', 'p.crystals', 'Wie de meeste kristallen heeft.', true],
        'gevechten' => ['Gevechten', 'swords', 'p.fights_won', 'Wie de meeste gevechten won.', true],
        'totaal' => ['Alles samen', 'trophy', 'p.strength + p.agility + p.guard_skill + p.labour + p.iq', 'Alle eigenschappen opgeteld. Hoeveel iemand heeft, blijft geheim.', false],
        'kracht' => ['Kracht', 'dumbbell', 'p.strength', 'De sterkste spelers. Hoeveel iemand heeft, blijft geheim.', false],
        'snelheid' => ['Snelheid', 'zap', 'p.agility', 'De snelste spelers. Hoeveel iemand heeft, blijft geheim.', false],
        'verdediging' => ['Verdediging', 'shield', 'p.guard_skill', 'Wie het best klappen opvangt. Hoeveel iemand heeft, blijft geheim.', false],
        'werkkracht' => ['Werkkracht', 'hammer', 'p.labour', 'De hardste werkers. Hoeveel iemand heeft, blijft geheim.', false],
        'iq' => ['IQ', 'brain', 'p.iq', 'De slimste koppen. Hoeveel iemand heeft, blijft geheim.', false],
    ];

    /** @return list<array> */
    public static function players(string $list, string $who): array
    {
        $score = self::LISTS[$list][2];

        return Db::all(
            'SELECT ' . PlayerSearch::ROW . ", p.crystals, p.fights_won, p.fights_lost, {$score} AS score " . PlayerSearch::FROM
            . ' WHERE ' . self::who($who) . ' ORDER BY score DESC, u.id LIMIT ' . (int) config('spelers.top_size'),
        );
    }

    /** Plaats van een speler, of null als hij niet in deze lijst hoort. */
    public static function place(string $list, string $who, int $playerId): ?int
    {
        $score = self::LISTS[$list][2];
        $mine = Db::value("SELECT {$score} " . PlayerSearch::FROM . ' WHERE u.id = ? AND ' . self::who($who), [$playerId]);
        if ($mine === null) {
            return null;
        }

        return 1 + (int) Db::value(
            'SELECT COUNT(*) ' . PlayerSearch::FROM . ' WHERE ' . self::who($who) . " AND ({$score} > ? OR ({$score} = ? AND u.id < ?))",
            [$mine, $mine, $playerId],
        );
    }

    public static function total(string $who): int
    {
        return (int) Db::value('SELECT COUNT(*) ' . PlayerSearch::FROM . ' WHERE ' . self::who($who));
    }

    /** @return list<array> bendes met het meeste respect */
    public static function gangs(): array
    {
        return Db::all(
            'SELECT g.id, g.name, g.tag, g.respect, (SELECT COUNT(*) FROM players p WHERE p.gang_id = g.id) AS members
             FROM gangs g ORDER BY g.respect DESC, g.id LIMIT ' . (int) config('spelers.top_size'),
        );
    }

    public static function gangPlace(?int $gangId): ?int
    {
        $respect = $gangId === null ? null : Db::value('SELECT respect FROM gangs WHERE id = ?', [$gangId]);

        return $respect === null ? null : 1 + (int) Db::value('SELECT COUNT(*) FROM gangs WHERE respect > ? OR (respect = ? AND id < ?)', [$respect, $respect, $gangId]);
    }

    /** Cijfer bij een speler in deze lijst, of een lege tekst als het geheim is. */
    public static function value(string $list, array $row): string
    {
        return match ($list) {
            'level' => 'Level ' . num($row['level']),
            'geld' => cash($row['cash']),
            'kristallen' => num($row['crystals']),
            'gevechten' => num($row['fights_won']) . ' gewonnen',
            default => '',
        };
    }

    private static function who(string $who): string
    {
        return "u.role <> 'npc'" . match ($who) {
            'vip' => ' AND p.vip_until > NOW()',
            'gewoon' => ' AND (p.vip_until IS NULL OR p.vip_until <= NOW())',
            default => '',
        };
    }
}
