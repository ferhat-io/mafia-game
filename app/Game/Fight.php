<?php

/**
 * Gevechten tussen spelers en tegen de vechters van de tent.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class Fight
{
    public static function energyCost(Player $player): int
    {
        return (int) ceil($player->energyMax * config('straat.fight.energy_part'));
    }

    /** Waarom de speler zelf nu niet kan vechten, of null. */
    public static function unfit(Player $me): ?string
    {
        $short = self::energyCost($me) - $me->energy;

        return match (true) {
            $me->blocked !== null => $me->blocked['text'],
            $me->weaponId === null && $me->secondWeaponId === null => 'Draag eerst een wapen',
            $me->health < $me->healthMax * config('straat.fight.own_health') => 'Je bent te zwak, rust eerst uit',
            $short > 0 => "Nog {$short} energie nodig",
            default => null,
        };
    }

    /**
     * Valt een speler aan (binnen Player::actBoth).
     *
     * @return array{id: int, winner: ?int, loser: ?int}
     */
    public static function attack(Player $me, Player $target): array
    {
        $me->energy -= self::energyCost($me);

        if ($target->bodyguardSeconds > 0) {
            $me->health = 1;
            $me->hospital(random_int(...config('straat.fight.guard_minutes')), "Neergeslagen door de lijfwacht van {$target->name}");
            Player::event($target->id, 'shield', "{$me->name} wou je aanvallen, maar liep tegen je lijfwacht aan.");

            return ['id' => self::store($me->id, $target->id, null, 'guarded', []), 'winner' => null, 'loser' => null];
        }

        ['winner' => $side, 'report' => $report] = Combat::run(Fighter::fromPlayer($me), Fighter::fromPlayer($target));
        $me->health = max(1, $report['left'][0]);
        $target->health = max(1, $report['left'][1]);

        if ($side === null) {
            Player::event($target->id, 'swords', "{$me->name} viel je aan, maar niemand won.");

            return ['id' => self::store($me->id, $target->id, null, 'draw', $report), 'winner' => null, 'loser' => null];
        }

        [$winner, $loser] = $side === 0 ? [$me, $target] : [$target, $me];
        $winner->fightsWon++;
        $loser->fightsLost++;
        $points = Ladder::score($winner->id, $loser->id);
        $ladder = $points > 0 ? ($side === 0 ? " Je verliest {$points} punten op de ladder." : " Je wint {$points} punten op de ladder.") : '';
        $xp = 0;
        if ($side === 0) {
            $target->hospital(random_int(...Finish::Leave->minutes()), "Neergeslagen door {$me->name}");
            Player::event($target->id, 'swords', "{$me->name} viel je aan en won. Je ligt in het ziekenhuis.{$ladder}");
        } else {
            $xp = (int) floor($me->xp * config('straat.fight.lost_xp'));
            $me->xp -= $xp;
            $me->hospital(random_int(...config('straat.fight.lost_minutes')), "Verloor een gevecht van {$target->name}");
            Player::event($target->id, 'swords', "{$me->name} viel je aan, maar jij won.{$ladder}");
        }

        return [
            'id' => self::store($me->id, $target->id, null, $side === 0 ? 'won' : 'lost', $report, $xp, $points),
            'winner' => $winner->id,
            'loser' => $loser->id,
        ];
    }

    /** Vecht tegen iemand van de vechttent (binnen Player::act); geeft het nummer van het gevecht. */
    public static function challenge(Player $me, TentFighter $fighter): int
    {
        $me->energy -= self::energyCost($me);
        ['winner' => $side, 'report' => $report] = Combat::run(Fighter::fromPlayer($me), $fighter->fighter());
        $me->health = max(1, $report['left'][0]);
        $xp = $cash = 0;

        if ($side === 0) {
            $cash = $fighter->reward;
            $xp = $fighter->xp();
            $me->cash += $cash;
            $me->gainXp($xp);
            Db::run('INSERT INTO tent_wins (user_id, fighter_id, created_at) VALUES (?, ?, NOW())', [$me->id, $fighter->id]);
        } elseif ($side === 1) {
            $me->hospital(random_int(...config('straat.tent.lost_minutes')), "Verloor in de vechttent van {$fighter->name}");
        }

        return self::store($me->id, null, $fighter->id, match ($side) { 0 => 'won', 1 => 'lost', default => 'draw' }, $report, $xp, 0, $cash);
    }

    /** Gevecht dat deze speler won en waarbij hij nog moet kiezen, of null. */
    public static function pending(int $playerId): ?array
    {
        return Db::row(
            "SELECT f.id, f.defender_id, f.created_at, u.username AS defender
             FROM fights f JOIN users u ON u.id = f.defender_id
             WHERE f.attacker_id = ? AND f.outcome = 'won' AND f.finish IS NULL AND f.created_at > NOW() - INTERVAL " . (int) config('straat.fight.finish_minutes') . ' MINUTE
             ORDER BY f.id DESC LIMIT 1',
            [$playerId],
        );
    }

    /** De winnaar kiest (binnen Player::actBoth); geeft de tekst voor de speler. */
    public static function finish(Player $me, Player $loser, int $fightId, Finish $finish): string
    {
        $minutes = random_int(...$finish->minutes());
        $cash = $xp = 0;

        switch ($finish) {
            case Finish::Mug:
                $cash = intdiv($loser->cash * random_int(...config('straat.fight.mug_percent')), 100);
                $loser->cash -= $cash;
                $me->cash += $cash;
                if ($cash > 0) {
                    Db::run("INSERT INTO transfers (kind, from_id, to_id, amount, created_at) VALUES ('cash', ?, ?, ?, NOW())", [$loser->id, $me->id, $cash]);
                }
                $loser->hospital($minutes, "Beroofd door {$me->name}");
                Player::event($loser->id, 'hand-coins', "{$me->name} haalde " . cash($cash) . ' uit je zakken.');
                $text = $cash > 0 ? "Je haalt " . cash($cash) . " uit de zakken van {$loser->name} en loopt rustig weg." : "{$loser->name} heeft geen cent op zak. Pech.";
                break;
            case Finish::Beat:
                $loser->hospital($minutes, "In elkaar geslagen door {$me->name}");
                Player::event($loser->id, 'hand-fist', "{$me->name} sloeg je daarna nog in elkaar. Je ligt {$minutes} minuten in het ziekenhuis.");
                $text = "{$loser->name} ligt nog {$minutes} minuten in het ziekenhuis.";
                break;
            case Finish::Leave:
                $most = max(2, $loser->level ** 3);
                $xp = random_int(intdiv($most, 2), $most);
                $me->gainXp($xp);
                $text = "Je legt {$loser->name} voor de deur van het ziekenhuis en wint " . num($xp) . ' ervaring.';
                break;
        }
        Db::run('UPDATE fights SET finish = ?, cash = ?, xp = ? WHERE id = ?', [$finish->value, $cash, $xp, $fightId]);

        return $text;
    }

    /** Een gevecht met namen en verslag, of null. */
    public static function find(int $id): ?array
    {
        return Db::row(
            'SELECT f.*, a.username AS attacker, COALESCE(d.username, t.name) AS defender
             FROM fights f
             JOIN users a ON a.id = f.attacker_id
             LEFT JOIN users d ON d.id = f.defender_id
             LEFT JOIN tent_fighters t ON t.id = f.fighter_id
             WHERE f.id = ?',
            [$id],
        );
    }

    /** @return list<array> laatste gevechten met andere spelers */
    public static function recent(int $playerId, int $limit = 8): array
    {
        return Db::all(
            "SELECT f.id, f.attacker_id, f.outcome, f.finish, f.cash, f.created_at, a.username AS attacker, d.username AS defender
             FROM fights f JOIN users a ON a.id = f.attacker_id JOIN users d ON d.id = f.defender_id
             WHERE f.attacker_id = ? OR f.defender_id = ?
             ORDER BY f.id DESC LIMIT {$limit}",
            [$playerId, $playerId],
        );
    }

    private static function store(int $attackerId, ?int $defenderId, ?int $fighterId, string $outcome, array $report, int $xp = 0, int $points = 0, int $cash = 0): int
    {
        return Db::insert(
            'INSERT INTO fights (attacker_id, defender_id, fighter_id, outcome, cash, xp, ladder_points, report, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())',
            [$attackerId, $defenderId, $fighterId, $outcome, $cash, $xp, $points, json_encode($report, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)],
        );
    }
}
