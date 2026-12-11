<?php

/**
 * Oorlog tussen bendes: verklaren, vechten om respect en vrede sluiten.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class GangWar
{
    private const string SELECT = 'SELECT w.*, a.name AS attacker, a.respect AS attacker_respect, d.name AS defender, d.respect AS defender_respect
        FROM gang_wars w JOIN gangs a ON a.id = w.attacker_id JOIN gangs d ON d.id = w.defender_id';

    /** @return list<array> Alle oorlogen in de stad. */
    public static function all(string $limit = ''): array
    {
        return Db::all(self::SELECT . " ORDER BY w.id DESC {$limit}");
    }

    /** @return list<array> Oorlogen van een bende, gezien vanuit die bende. */
    public static function of(int $gangId): array
    {
        return array_map(static function (array $w) use ($gangId): array {
            [$us, $them] = (int) $w['attacker_id'] === $gangId ? ['attacker', 'defender'] : ['defender', 'attacker'];

            return [
                'id' => (int) $w['id'],
                'enemy_id' => (int) $w["{$them}_id"],
                'enemy' => $w[$them],
                'enemy_respect' => (int) $w["{$them}_respect"],
                'our_wins' => (int) $w["{$us}_wins"],
                'their_wins' => (int) $w["{$them}_wins"],
                'declared' => $us === 'attacker',
                'offer' => $w['surrender_by'] === null ? null : ((int) $w['surrender_by'] === $gangId ? 'ours' : 'theirs'),
                'message' => $w['surrender_message'],
                'started_at' => $w['started_at'],
            ];
        }, Db::all(self::SELECT . ' WHERE ? IN (w.attacker_id, w.defender_id) ORDER BY w.id DESC', [$gangId]));
    }

    /** @return list<array{id: int, name: string}> Bendes waaraan je nog de oorlog kan verklaren. */
    public static function targets(int $gangId): array
    {
        return array_map(static fn (array $r): array => ['id' => (int) $r['id'], 'name' => $r['name']], Db::all(
            'SELECT g.id, g.name FROM gangs g WHERE g.id <> ? AND NOT EXISTS (SELECT 1 FROM gang_wars w WHERE ? IN (w.attacker_id, w.defender_id) AND g.id IN (w.attacker_id, w.defender_id)) ORDER BY g.name',
            [$gangId, $gangId],
        ));
    }

    /** @return list<array> Laatste gevechten van leden. */
    public static function fights(int $gangId, int $limit = 15): array
    {
        return Db::all(
            "SELECT f.*, w.username AS winner, l.username AS loser, a.name AS winner_gang, b.name AS loser_gang
             FROM gang_fights f JOIN users w ON w.id = f.winner_id JOIN users l ON l.id = f.loser_id
             LEFT JOIN gangs a ON a.id = f.winner_gang_id LEFT JOIN gangs b ON b.id = f.loser_gang_id
             WHERE f.winner_gang_id = ? OR f.loser_gang_id = ? ORDER BY f.id DESC LIMIT {$limit}",
            [$gangId, $gangId],
        );
    }

    public static function declare(Player $actor, int $targetId): string
    {
        if ($actor->gangId === null) {
            throw new GangRefusal('Je zit niet in een bende.');
        }
        if ($targetId === $actor->gangId) {
            throw new GangRefusal('Je kan je eigen bende de oorlog niet verklaren.');
        }

        return Gang::lockedBoth($actor->gangId, $targetId, static function (Gang $us, Gang $them) use ($actor): string {
            $us->gate($actor, GangRight::War);
            if (self::between($us->id, $them->id) !== null) {
                throw new GangRefusal("Je bent al in oorlog met {$them->name}.");
            }
            Db::run('INSERT INTO gang_wars (attacker_id, defender_id, started_at) VALUES (?, ?, NOW())', [$us->id, $them->id]);
            Gang::log($us->id, 'war', 'swords', "{$actor->name} heeft {$them->name} de oorlog verklaard.");
            Gang::log($them->id, 'war', 'swords', "{$us->name} heeft ons de oorlog verklaard.");
            $us->tell('swords', "We zijn in oorlog met {$them->name}. Elk gewonnen gevecht levert respect op.", $actor->id);
            $them->tell('swords', "{$us->name} heeft {$them->name} de oorlog verklaard.");

            return "Je hebt {$them->name} de oorlog verklaard.";
        });
    }

    /** Biedt de overgave aan. */
    public static function offer(Player $actor, int $warId, string $message): string
    {
        return self::during($actor, $warId, static function (array $war, Gang $us, Gang $them) use ($actor, $message): string {
            if ($war['surrender_by'] !== null) {
                throw new GangRefusal((int) $war['surrender_by'] === $us->id ? 'Je hebt je overgave al aangeboden.' : "{$them->name} biedt zelf al een overgave aan. Aanvaard die.");
            }
            Db::run('UPDATE gang_wars SET surrender_by = ?, surrender_message = ? WHERE id = ?', [$us->id, mb_substr($message, 0, 200), $war['id']]);
            Gang::log($us->id, 'war', 'flag', "{$actor->name} bood {$them->name} onze overgave aan.");
            Gang::log($them->id, 'war', 'flag', "{$us->name} wil zich overgeven.");
            foreach ($them->members() as $member) {
                if ($them->can($member['id'], GangRight::War)) {
                    Player::event($member['id'], 'flag', "{$us->name} wil zich overgeven. Aanvaard je dat?");
                }
            }

            return "Je overgave ligt bij de leiding van {$them->name}.";
        });
    }

    /** Trekt de eigen overgave in. */
    public static function revoke(Player $actor, int $warId): string
    {
        return self::during($actor, $warId, static function (array $war, Gang $us, Gang $them): string {
            if ((int) $war['surrender_by'] !== $us->id) {
                throw new GangRefusal('Je hebt geen overgave aangeboden.');
            }
            self::clearOffer((int) $war['id']);
            Gang::log($them->id, 'war', 'swords', "{$us->name} trok de overgave weer in.");

            return 'Je overgave is ingetrokken. De oorlog gaat door.';
        });
    }

    public static function accept(Player $actor, int $warId): string
    {
        return self::during($actor, $warId, static function (array $war, Gang $us, Gang $them) use ($actor): string {
            if ((int) $war['surrender_by'] !== $them->id) {
                throw new GangRefusal("{$them->name} heeft geen overgave aangeboden.");
            }
            Db::run('DELETE FROM gang_wars WHERE id = ?', [$war['id']]);
            Gang::log($us->id, 'war', 'trophy', "{$actor->name} aanvaardde de overgave van {$them->name}. De oorlog is gewonnen.");
            Gang::log($them->id, 'war', 'flag', "{$us->name} aanvaardde onze overgave. De oorlog is voorbij.");
            $us->tell('trophy', "{$them->name} heeft zich overgegeven. De oorlog is gewonnen.", $actor->id);
            $them->tell('flag', "De oorlog met {$us->name} is voorbij. Jullie hebben je overgegeven.");

            return "De oorlog met {$them->name} is voorbij. Jullie hebben gewonnen.";
        });
    }

    public static function decline(Player $actor, int $warId): string
    {
        return self::during($actor, $warId, static function (array $war, Gang $us, Gang $them) use ($actor): string {
            if ((int) $war['surrender_by'] !== $them->id) {
                throw new GangRefusal("{$them->name} heeft geen overgave aangeboden.");
            }
            self::clearOffer((int) $war['id']);
            Gang::log($us->id, 'war', 'swords', "{$actor->name} weigerde de overgave van {$them->name}.");
            Gang::log($them->id, 'war', 'swords', "{$us->name} weigerde onze overgave.");

            return "Je weigert de overgave van {$them->name}. De oorlog gaat door.";
        });
    }

    /** Verwerkt een gevecht: in een oorlog verschuift er respect. */
    public static function fightWon(int $winnerId, int $loserId): void
    {
        $gangOf = static fn (int $id): int => (int) Db::value('SELECT gang_id FROM players WHERE user_id = ?', [$id]);
        [$winGang, $loseGang] = [$gangOf($winnerId), $gangOf($loserId)];
        if ($winGang === $loseGang) {
            return;
        }

        Db::transaction(static function () use ($winnerId, $loserId, $winGang, $loseGang): void {
            $respect = array_column(Db::all('SELECT id, respect FROM gangs WHERE id IN (?, ?) ORDER BY id FOR UPDATE', [$winGang, $loseGang]), 'respect', 'id');
            $war = isset($respect[$winGang], $respect[$loseGang]) ? self::between($winGang, $loseGang) : null;
            $taken = $war === null ? 0 : min((int) config('bendes.respect_per_win'), (int) $respect[$loseGang]);
            Db::run(
                'INSERT INTO gang_fights (winner_id, loser_id, winner_gang_id, loser_gang_id, respect, created_at) VALUES (?, ?, ?, ?, ?, NOW())',
                [$winnerId, $loserId, isset($respect[$winGang]) ? $winGang : null, isset($respect[$loseGang]) ? $loseGang : null, $taken],
            );
            if ($war === null) {
                return;
            }
            Db::run('UPDATE gangs SET respect = respect + ? WHERE id = ?', [$taken, $winGang]);
            Db::run('UPDATE gangs SET respect = respect - ? WHERE id = ?', [$taken, $loseGang]);
            $column = (int) $war['attacker_id'] === $winGang ? 'attacker_wins' : 'defender_wins';
            Db::run("UPDATE gang_wars SET {$column} = {$column} + 1 WHERE id = ?", [$war['id']]);

            [$winners, $losers] = [Gang::find($winGang), Gang::find($loseGang)];
            $names = array_column(Db::all('SELECT id, username FROM users WHERE id IN (?, ?)', [$winnerId, $loserId]), 'username', 'id');
            Gang::log($winGang, 'war', 'swords', "{$names[$winnerId]} versloeg {$names[$loserId]} van {$losers->name}: {$taken} respect erbij.");
            Gang::log($loseGang, 'war', 'swords', "{$names[$loserId]} verloor van {$names[$winnerId]} van {$winners->name}: {$taken} respect kwijt.");
            if ($losers->respect === 0) {
                GangMembers::collapse($losers);
            }
        });
    }

    private static function between(int $a, int $b): ?array
    {
        return Db::row('SELECT * FROM gang_wars WHERE (attacker_id = ? AND defender_id = ?) OR (attacker_id = ? AND defender_id = ?) FOR UPDATE', [$a, $b, $b, $a]);
    }

    private static function clearOffer(int $warId): void
    {
        Db::run("UPDATE gang_wars SET surrender_by = NULL, surrender_message = '' WHERE id = ?", [$warId]);
    }

    /** Zet beide bendes van een oorlog op slot en kijkt na of de speler er iets over te zeggen heeft. */
    private static function during(Player $actor, int $warId, callable $fn): string
    {
        $ids = Db::row('SELECT attacker_id, defender_id FROM gang_wars WHERE id = ? AND ? IN (attacker_id, defender_id)', [$warId, $actor->gangId ?? 0]);
        if ($ids === null) {
            throw new GangRefusal('Die oorlog is al voorbij.');
        }
        $enemy = (int) ((int) $ids['attacker_id'] === $actor->gangId ? $ids['defender_id'] : $ids['attacker_id']);

        return Gang::lockedBoth($actor->gangId, $enemy, static function (Gang $us, Gang $them) use ($actor, $warId, $fn): string {
            $us->gate($actor, GangRight::War);
            $war = Db::row('SELECT * FROM gang_wars WHERE id = ? FOR UPDATE', [$warId]) ?? throw new GangRefusal('Die oorlog is al voorbij.');

            return $fn($war, $us, $them);
        });
    }
}
