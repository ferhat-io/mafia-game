<?php

/**
 * Straffen geven en opheffen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game\Admin;

use App\Core\Db;
use App\Game\{Player, Role};

final class Punishment
{
    /** Straf => eigenschap van de speler met de einddatum en die met de reden. */
    private const array FIELDS = [
        'cel' => ['jailUntil', 'jailReason'],
        'federaal' => ['fedJailUntil', 'fedJailReason'],
        'post' => ['mailBanUntil', null],
        'forum' => ['forumBanUntil', null],
    ];

    /** @return array<string, array{until: string, reason: string}> straffen die nu lopen */
    public static function running(Player $player): array
    {
        $ban = Db::row('SELECT banned_until, ban_reason FROM users WHERE id = ?', [$player->id]);
        $list = ['blokkade' => [$ban['banned_until'], $ban['ban_reason']]];
        foreach (self::FIELDS as $kind => [$until, $reason]) {
            $list[$kind] = [$player->$until, $reason === null ? '' : (string) $player->$reason];
        }
        $running = [];
        foreach ($list as $kind => [$until, $reason]) {
            if ($until !== null && strtotime($until) > time()) {
                $running[$kind] = ['until' => $until, 'reason' => $reason];
            }
        }

        return $running;
    }

    public static function give(Player $actor, int $targetId, string $kind, int $hours, string $reason): string
    {
        $rule = self::rule($actor, $kind);
        $term = config('beheer.terms')[$hours] ?? throw new Refusal('Kies hoe lang de straf duurt.');
        if ($hours === 0 && $kind !== 'blokkade') {
            throw new Refusal('Voor altijd kan alleen bij een spelverbod.');
        }
        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 150) {
            throw new Refusal('Schrijf waarom, in 3 tot 150 tekens. De speler krijgt dit te lezen.');
        }
        $until = $hours === 0 ? Gate::FOREVER : date('Y-m-d H:i:s', time() + $hours * 3600);
        $term = lcfirst($term);

        return Player::act($targetId, static function (Player $target) use ($actor, $kind, $rule, $until, $term, $reason): string {
            self::allowed($actor, $target);
            if ($kind === 'blokkade') {
                Db::run('UPDATE users SET banned_until = ?, ban_reason = ? WHERE id = ?', [$until, $reason, $target->id]);
            } else {
                [$date, $why] = self::FIELDS[$kind];
                $target->$date = $until;
                if ($why !== null) {
                    $target->$why = $reason;
                }
            }
            $long = $term === 'voor altijd' ? $term : "{$term} lang";
            Player::event($target->id, $rule['icon'], mb_substr("{$rule['told']}, {$long}. Reden: {$reason}", 0, 255));
            StaffLog::add($actor, 'straf', "gaf {$target->name} een straf: " . lcfirst($rule['label']) . ", {$term}. Reden: {$reason}", $target);

            return "{$target->name} kreeg een straf: " . lcfirst($rule['label']) . ", {$term}.";
        });
    }

    public static function lift(Player $actor, int $targetId, string $kind): string
    {
        $rule = self::rule($actor, $kind);

        return Player::act($targetId, static function (Player $target) use ($actor, $kind, $rule): string {
            self::allowed($actor, $target);
            if (!isset(self::running($target)[$kind])) {
                throw new Refusal("{$target->name} heeft die straf niet.");
            }
            if ($kind === 'blokkade') {
                Db::run("UPDATE users SET banned_until = NULL, ban_reason = '' WHERE id = ?", [$target->id]);
            } else {
                $target->{self::FIELDS[$kind][0]} = null;
            }
            Player::event($target->id, 'lock-open', "De crew heeft je straf opgeheven: {$rule['label']}.");
            StaffLog::add($actor, 'straf', "hief een straf van {$target->name} op: " . lcfirst($rule['label']), $target);

            return "{$rule['label']} van {$target->name} is opgeheven.";
        });
    }

    /** Zet iedereen die ooit vanaf een adres speelde in de federale gevangenis. */
    public static function address(Player $actor, string $ip, int $hours, string $reason): string
    {
        $targets = array_filter(Dossier::usedBy($ip), static fn (array $r): bool => (int) $r['id'] !== $actor->id && Rights::over($actor, (int) $r['id'], Role::from($r['role'])));
        if ($targets === []) {
            throw new Refusal('Er is niemand van dit adres die je kan straffen.');
        }
        foreach ($targets as $row) {
            self::give($actor, (int) $row['id'], 'federaal', $hours, $reason);
        }

        return 'In de federale gevangenis: ' . implode(', ', array_column($targets, 'username')) . '.';
    }

    /** Meldt de speler op alle toestellen af. */
    public static function logout(Player $actor, int $targetId): string
    {
        Rights::need($actor, 'ban');

        return Player::act($targetId, static function (Player $target) use ($actor): string {
            self::allowed($actor, $target);
            Db::run('UPDATE users SET logout_at = NOW() WHERE id = ?', [$target->id]);
            StaffLog::add($actor, 'straf', "logde {$target->name} overal uit", $target);

            return "{$target->name} is overal uitgelogd en moet opnieuw inloggen.";
        });
    }

    private static function rule(Player $actor, string $kind): array
    {
        $rule = config('beheer.punishments')[$kind] ?? throw new Refusal('Kies een straf.');
        Rights::need($actor, $rule['right']);

        return $rule;
    }

    private static function allowed(Player $actor, Player $target): void
    {
        if ($target->id === $actor->id) {
            throw new Refusal('Jezelf straffen kan niet.');
        }
        Rights::needOver($actor, $target);
    }
}
