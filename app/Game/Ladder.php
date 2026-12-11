<?php

/**
 * Vechtladders: elke week strijden spelers van hetzelfde level om de prijs.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class Ladder
{
    /** @return array<int, array> alle ladders met hun aantal spelers */
    public static function all(): array
    {
        return array_column(Db::all(
            'SELECT l.*, (SELECT COUNT(*) FROM ladder_members m WHERE m.ladder_id = l.id) AS members FROM ladders l ORDER BY l.min_level',
        ), null, 'id');
    }

    public static function fits(array $ladder, int $level): bool
    {
        return $level >= $ladder['min_level'] && ($ladder['max_level'] === null || $level <= $ladder['max_level']);
    }

    /** De ladder waar deze speler nu in zit, met zijn plaats, of null. */
    public static function membership(int $playerId): ?array
    {
        return Db::row(
            'SELECT m.*, l.name, 1 + (SELECT COUNT(*) FROM ladder_members o WHERE o.ladder_id = m.ladder_id AND (o.score > m.score OR (o.score = m.score AND o.wins > m.wins))) AS place
             FROM ladder_members m JOIN ladders l ON l.id = m.ladder_id WHERE m.user_id = ?',
            [$playerId],
        );
    }

    /** @return list<array> */
    public static function ranking(int $ladderId): array
    {
        return Db::all(
            'SELECT m.*, u.username, u.avatar, p.level FROM ladder_members m JOIN users u ON u.id = m.user_id JOIN players p ON p.user_id = m.user_id
             WHERE m.ladder_id = ? ORDER BY m.score DESC, m.wins DESC, m.joined_at LIMIT 50',
            [$ladderId],
        );
    }

    /** @return list<array> uitslag van de laatste afgelopen week */
    public static function lastResults(int $ladderId): array
    {
        return Db::all(
            'SELECT r.*, u.username FROM ladder_results r JOIN users u ON u.id = r.user_id
             WHERE r.ladder_id = ? AND r.ended_on = (SELECT MAX(ended_on) FROM ladder_results WHERE ladder_id = ?) ORDER BY r.place',
            [$ladderId, $ladderId],
        );
    }

    /** Schrijft de speler in (binnen Player::act); geeft de reden als het niet kan. */
    public static function join(Player $player, array $ladder): ?string
    {
        if (!self::fits($ladder, $player->level)) {
            return "De {$ladder['name']} zijn niet voor jouw level.";
        }
        $added = Db::run(
            'INSERT IGNORE INTO ladder_members (user_id, ladder_id, score, joined_at) VALUES (?, ?, ?, NOW())',
            [$player->id, $ladder['id'], config('straat.ladder.start_score')],
        )->rowCount();

        return $added === 1 ? null : 'Je doet deze week al mee met een ladder.';
    }

    /** Geeft de winnaar punten als beide spelers in dezelfde ladder zitten. */
    public static function score(int $winnerId, int $loserId): int
    {
        $ladders = array_column(Db::all('SELECT user_id, ladder_id FROM ladder_members WHERE user_id IN (?, ?)', [$winnerId, $loserId]), 'ladder_id');
        if (count($ladders) !== 2 || $ladders[0] !== $ladders[1]) {
            return 0;
        }
        $points = random_int(...config('straat.ladder.points'));
        Db::run('UPDATE ladder_members SET score = score + ?, wins = wins + 1 WHERE user_id = ?', [$points, $winnerId]);
        Db::run('UPDATE ladder_members SET score = score - LEAST(score, ?), losses = losses + 1 WHERE user_id = ?', [$points, $loserId]);

        return $points;
    }

    public static function secondsLeft(): int
    {
        return strtotime('next monday') - time();
    }

    /** Prijs voor een plaats: de tweede krijgt de helft, de derde een derde. */
    public static function prize(array $ladder, int $place): array
    {
        return [intdiv((int) $ladder['prize_cash'], $place), max(1, intdiv((int) $ladder['prize_crystals'], $place))];
    }

    /** Betaalt de prijzen van de voorbije week en maakt de ladders leeg. */
    public static function settle(): void
    {
        $monday = date('Y-m-d 00:00:00', strtotime('monday this week'));
        Db::transaction(static function () use ($monday): void {
            foreach (self::all() as $ladder) {
                $rows = Db::all('SELECT * FROM ladder_members WHERE ladder_id = ? AND joined_at < ? ORDER BY score DESC, wins DESC, joined_at FOR UPDATE', [$ladder['id'], $monday]);
                foreach ($rows as $i => $row) {
                    $place = $i + 1;
                    // Wie niets won, krijgt ook geen prijs.
                    if ($place <= config('straat.ladder.winners') && $row['wins'] > 0) {
                        [$cash, $crystals] = self::prize($ladder, $place);
                        Player::act((int) $row['user_id'], static function (Player $p) use ($cash, $crystals): void {
                            $p->cash += $cash;
                            $p->crystals += $crystals;
                        });
                        Db::run(
                            'INSERT INTO ladder_results (ladder_id, user_id, ended_on, place, score, cash, crystals) VALUES (?, ?, ?, ?, ?, ?, ?)',
                            [$ladder['id'], $row['user_id'], substr($monday, 0, 10), $place, $row['score'], $cash, $crystals],
                        );
                        Player::event((int) $row['user_id'], 'trophy', "Je eindigt op plaats {$place} bij de {$ladder['name']} en wint " . cash($cash) . ' en ' . num($crystals) . ($crystals === 1 ? ' kristal.' : ' kristallen.'));
                    }
                    Db::run('DELETE FROM ladder_members WHERE user_id = ?', [$row['user_id']]);
                }
            }
        });
    }
}
