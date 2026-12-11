<?php

/**
 * De gevangenis: wie vastzit, borg en bevrijden.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\{Db, Pager};

final class Jail
{
    /** @return array{list<array>, Pager} */
    public static function inmates(): array
    {
        $from = 'FROM players p JOIN users u ON u.id = p.user_id LEFT JOIN gangs g ON g.id = p.gang_id WHERE p.jail_until > NOW()';
        $pager = new Pager((int) Db::value("SELECT COUNT(*) {$from}"));

        return [Db::all(
            "SELECT p.user_id, p.level, p.jail_until, p.jail_reason, u.username, u.avatar, g.name AS gang {$from} ORDER BY p.jail_until DESC {$pager->limit()}",
        ), $pager];
    }

    public static function bail(int $level): int
    {
        return $level * (int) config('straat.jail.bail_per_level');
    }

    /** Kans in procent om iemand van dit level te bevrijden: meer misdaadervaring helpt, een hoger level maakt het lastig. */
    public static function chance(Player $me, int $level): int
    {
        return (int) min(config('straat.jail.bust_max_chance'), $me->crimeXp / max(1, $level ** 2) * 50 + 1);
    }

    /** Minuten cel als het bevrijden mislukt. */
    public static function penalty(int $level): int
    {
        return (int) min(config('straat.jail.caught_max'), $level * config('straat.jail.caught_per_level'));
    }

    /** Waarom de speler nu niemand kan bevrijden, of null. */
    public static function bustLock(Player $me): ?string
    {
        $short = config('straat.jail.bust_energy') - $me->energy;

        return match (true) {
            $me->blocked !== null => $me->blocked['text'],
            $short > 0 => "Nog {$short} energie nodig",
            default => null,
        };
    }

    /** Probeert iemand te bevrijden (binnen Player::actBoth). */
    public static function bust(Player $me, Player $inmate): bool
    {
        $me->energy -= config('straat.jail.bust_energy');
        if (random_int(1, 100) <= self::chance($me, $inmate->level)) {
            $me->crimeXp += $inmate->level * config('straat.jail.bust_xp_per_level');
            $inmate->jailUntil = null;
            Player::event($inmate->id, 'lock-open', "{$me->name} heeft je uit de cel bevrijd.");

            return true;
        }
        $me->jail(self::penalty($inmate->level), "Betrapt bij het bevrijden van {$inmate->name}");
        Player::event($inmate->id, 'siren', "{$me->name} werd betrapt bij een poging om je te bevrijden.");

        return false;
    }

    /** @return list<array> spelers in de federale gevangenis */
    public static function federal(): array
    {
        return Db::all('SELECT u.username, p.fed_jail_until AS until_at, p.fed_jail_reason AS reason FROM players p JOIN users u ON u.id = p.user_id WHERE p.fed_jail_until > NOW() ORDER BY p.fed_jail_until');
    }

    /** @return list<array> spelers met een verbod op post of forum */
    public static function silenced(string $kind): array
    {
        $column = $kind === 'mail' ? 'mail_ban_until' : 'forum_ban_until';

        return Db::all("SELECT u.username, p.{$column} AS until_at, '' AS reason FROM players p JOIN users u ON u.id = p.user_id WHERE p.{$column} > NOW() ORDER BY p.{$column}");
    }
}
