<?php

/**
 * Geld, kristallen en voorwerpen geven of afnemen, aan een speler of aan iedereen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game\Admin;

use App\Core\Db;
use App\Game\{GangVault, Inventory, Item, Player, Trade};

final class Credit
{
    public const int MAX_CASH = 1_000_000_000_000;
    public const int MAX_CRYSTALS = 10_000_000;
    public const int MAX_ITEMS = 100_000;

    /** Aan wie iets voor iedereen gaat: sleutel => [label, voorwaarde]. */
    public const array GROUPS = [
        'alle' => ['Alle spelers', "u.role <> 'npc'"],
        'actief' => ['Wie de laatste 7 dagen speelde', "u.role <> 'npc' AND u.last_seen_at > NOW() - INTERVAL 7 DAY"],
        'crew' => ['Alleen de crew', "u.role IN ('assistant', 'secretary', 'admin')"],
    ];

    /** Geeft geld en kristallen, of neemt ze af. */
    public static function money(Player $actor, int $targetId, bool $take, int $cash, int $crystals, string $reason): string
    {
        Rights::need($actor, 'credit');
        self::amounts($cash, $crystals);
        $reason = self::reason($reason);

        return Player::act($targetId, static function (Player $target) use ($actor, $take, $cash, $crystals, $reason): string {
            Rights::needOver($actor, $target);
            if ($take && ($cash > $target->cash || $crystals > $target->crystals)) {
                throw new Refusal("{$target->name} heeft maar " . GangVault::text($target->cash, $target->crystals, 'niets') . ' op zak.');
            }
            $sign = $take ? -1 : 1;
            $target->cash += $sign * $cash;
            $target->crystals += $sign * $crystals;
            $what = GangVault::text($cash, $crystals);
            self::done($actor, $target, $take, $what, $reason);

            return $take ? "Je nam {$what} af van {$target->name}." : "{$target->name} kreeg {$what}.";
        });
    }

    /** Geeft een voorwerp, of neemt het af uit de inventaris. */
    public static function item(Player $actor, int $targetId, bool $take, int $itemId, int $quantity, string $reason): string
    {
        Rights::need($actor, 'credit');
        $item = Item::find($itemId) ?? throw new Refusal('Kies een voorwerp.');
        if ($quantity < 1 || $quantity > self::MAX_ITEMS) {
            throw new Refusal('Kies een aantal van 1 tot ' . num(self::MAX_ITEMS) . '.');
        }
        $reason = self::reason($reason);

        return Player::act($targetId, static function (Player $target) use ($actor, $take, $item, $quantity, $reason): string {
            Rights::needOver($actor, $target);
            if (!$take) {
                Inventory::add($target->id, $item->id, $quantity);
            } elseif (!Inventory::remove($target->id, $item->id, $quantity)) {
                throw new Refusal("{$target->name} heeft zoveel {$item->name} niet in de inventaris. Wat hij draagt, telt niet mee.");
            }
            $what = Trade::count($quantity, $item->name);
            self::done($actor, $target, $take, $what, $reason);

            return $take ? "Je nam {$what} af van {$target->name}." : "{$target->name} kreeg {$what}.";
        });
    }

    /** Geeft iedereen hetzelfde bedrag. */
    public static function everyone(Player $actor, string $group, int $cash, int $crystals, string $reason): string
    {
        Rights::need($actor, 'mass');
        self::amounts($cash, $crystals);
        $reason = self::reason($reason);
        [$label, $where] = self::group($group);

        return Db::transaction(static function () use ($actor, $label, $where, $cash, $crystals, $reason): string {
            $what = GangVault::text($cash, $crystals);
            Db::run("UPDATE players p JOIN users u ON u.id = p.user_id SET p.cash = p.cash + ?, p.crystals = p.crystals + ? WHERE {$where}", [$cash, $crystals]);
            $count = Db::run("INSERT INTO player_events (user_id, icon, message, created_at) SELECT u.id, 'gift', ?, NOW() FROM users u JOIN players p ON p.user_id = u.id WHERE {$where}", [mb_substr("De crew gaf je {$what}. {$reason}", 0, 255)])->rowCount();
            StaffLog::add($actor, 'iedereen', "gaf {$what} aan " . lcfirst($label) . ' (' . num($count) . "). Reden: {$reason}");

            return num($count) . ($count === 1 ? ' speler kreeg ' : ' spelers kregen ') . "{$what}.";
        });
    }

    /** Stuurt iedereen een gebeurtenis of een bericht in het postvak. */
    public static function message(Player $actor, string $group, bool $mail, string $subject, string $body): string
    {
        Rights::need($actor, 'mass');
        $max = $mail ? (int) config('spelers.message.body_max') : 240;
        if (mb_strlen($body) < 3 || mb_strlen($body) > $max) {
            throw new Refusal("Schrijf een bericht van 3 tot {$max} tekens.");
        }
        if ($mail && mb_strlen($subject) < 2) {
            throw new Refusal('Vul een onderwerp in.');
        }
        [$label, $where] = self::group($group);

        return Db::transaction(static function () use ($actor, $label, $where, $mail, $subject, $body): string {
            // Bij de afzender staat het bericht niet honderd keer tussen de verzonden post.
            $count = $mail
                ? Db::run("INSERT INTO messages (sender_id, receiver_id, subject, body, sender_deleted, created_at) SELECT ?, u.id, ?, ?, 1, NOW() FROM users u WHERE {$where} AND u.id <> ?", [$actor->id, $subject, $body, $actor->id])->rowCount()
                : Db::run("INSERT INTO player_events (user_id, icon, message, created_at) SELECT u.id, 'megaphone', ?, NOW() FROM users u WHERE {$where}", [$body])->rowCount();
            StaffLog::add($actor, 'iedereen', 'stuurde een ' . ($mail ? "bericht ({$subject})" : 'gebeurtenis') . ' naar ' . lcfirst($label) . ' (' . num($count) . "): {$body}");

            return 'Verstuurd naar ' . num($count) . ($count === 1 ? ' speler.' : ' spelers.');
        });
    }

    public static function size(string $group): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM users u WHERE ' . self::group($group)[1]);
    }

    private static function group(string $group): array
    {
        return self::GROUPS[$group] ?? throw new Refusal('Kies voor wie het is.');
    }

    private static function done(Player $actor, Player $target, bool $take, string $what, string $reason): void
    {
        Player::event($target->id, $take ? 'hand-coins' : 'gift', mb_substr('De crew ' . ($take ? 'nam je ' . $what . ' af' : 'gaf je ' . $what) . ". Reden: {$reason}", 0, 255));
        StaffLog::add($actor, 'krediet', ($take ? "nam {$what} af van {$target->name}" : "gaf {$target->name} {$what}") . ". Reden: {$reason}", $target);
    }

    private static function amounts(int $cash, int $crystals): void
    {
        if ($cash < 1 && $crystals < 1) {
            throw new Refusal('Vul een bedrag of een aantal kristallen in.');
        }
        if ($cash > self::MAX_CASH || $crystals > self::MAX_CRYSTALS) {
            throw new Refusal('Dat is te veel. Hoogstens ' . cash(self::MAX_CASH) . ' en ' . num(self::MAX_CRYSTALS) . ' kristallen tegelijk.');
        }
    }

    private static function reason(string $reason): string
    {
        return mb_strlen($reason) >= 3 && mb_strlen($reason) <= 150 ? $reason : throw new Refusal('Schrijf een reden van 3 tot 150 tekens. De speler krijgt dit te lezen.');
    }
}
