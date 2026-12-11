<?php

/**
 * De wapenkamer van een bende: voorwerpen schenken, uitlenen en terughalen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class GangArmory
{
    /** @return list<array{item: Item, quantity: int}> */
    public static function stock(int $gangId): array
    {
        return self::withItems(Db::all('SELECT item_id, quantity FROM gang_items WHERE gang_id = ?', [$gangId]));
    }

    /** @return list<array> Wat uitgeleend is: voorwerp, aantal, lid en sinds wanneer. */
    public static function loans(int $gangId): array
    {
        return self::withItems(Db::all('SELECT l.item_id, l.quantity, l.user_id, l.lent_at, u.username FROM gang_loans l JOIN users u ON u.id = l.user_id WHERE l.gang_id = ? ORDER BY l.lent_at', [$gangId]));
    }

    public static function donate(Player $actor, int $itemId, int $quantity): string
    {
        $item = Item::find($itemId);
        if ($item === null || $quantity < 1) {
            throw new GangRefusal('Kies wat je wil geven, en hoeveel.');
        }

        return Gang::act($actor, null, static fn (Gang $gang): string => Player::act($actor->id, static function (Player $player) use ($gang, $item, $quantity): string {
            if (self::lent($gang->id, $player->id, $item->id) > 0) {
                throw new GangRefusal("Je leent al {$item->name} van de bende. Geef dat eerst terug.");
            }
            if (!Inventory::remove($player->id, $item->id, $quantity)) {
                throw new GangRefusal("Zoveel {$item->name} heb je niet.");
            }
            self::stockUp($gang->id, $item->id, $quantity);
            $what = self::count($quantity, $item->name);
            Gang::log($gang->id, 'armory', 'package', "{$player->name} gaf {$what} aan de wapenkamer.");

            return "{$what} ligt nu in de wapenkamer van {$gang->name}.";
        }));
    }

    public static function lend(Player $actor, int $itemId, int $targetId): string
    {
        $item = Item::find($itemId) ?? throw new GangRefusal('Kies een voorwerp uit de wapenkamer.');

        return Gang::act($actor, GangRight::Armory, static function (Gang $gang) use ($actor, $item, $targetId): string {
            if (!$gang->has($targetId)) {
                throw new GangRefusal('Uitlenen kan alleen aan een lid van je bende.');
            }
            if (Db::run('UPDATE gang_items SET quantity = quantity - 1 WHERE gang_id = ? AND item_id = ? AND quantity > 0', [$gang->id, $item->id])->rowCount() === 0) {
                throw new GangRefusal("Er ligt geen {$item->name} meer in de wapenkamer.");
            }
            Db::run('DELETE FROM gang_items WHERE gang_id = ? AND item_id = ? AND quantity = 0', [$gang->id, $item->id]);

            return Player::act($targetId, static function (Player $player) use ($gang, $actor, $item): string {
                Inventory::add($player->id, $item->id);
                Db::run('INSERT INTO gang_loans (gang_id, user_id, item_id, quantity, lent_at) VALUES (?, ?, ?, 1, NOW()) ON DUPLICATE KEY UPDATE quantity = quantity + 1', [$gang->id, $player->id, $item->id]);
                $self = $player->id === $actor->id;
                Gang::log($gang->id, 'armory', 'package-open', $self ? "{$player->name} leent {$item->name}." : "{$actor->name} leende {$item->name} uit aan {$player->name}.");
                if ($self) {
                    return "Je leent nu {$item->name} van de bende.";
                }
                Player::event($player->id, 'package-open', "Je leent {$item->name} van {$gang->name}. Het ligt in je inventaris.");

                return "{$player->name} leent nu {$item->name}.";
            });
        });
    }

    /** Het lid geeft zelf terug; wat weg is, betaalt het aan de kas. */
    public static function giveBack(Player $actor, int $itemId): string
    {
        $item = Item::find($itemId) ?? throw new GangRefusal('Dat leen je niet.');

        return Gang::act($actor, null, static fn (Gang $gang): string => Player::act($actor->id, static function (Player $player) use ($gang, $item): string {
            $lent = self::lent($gang->id, $player->id, $item->id);
            if ($lent === 0) {
                throw new GangRefusal("Je leent geen {$item->name}.");
            }
            $back = self::collect($player, $item->id, $lent);
            $bill = ($lent - $back) * self::value($item);
            if (!$player->pay($bill)) {
                throw new GangRefusal("Je hebt {$item->name} niet meer. Vergoeden kost " . cash($bill) . ', en je hebt ' . cash($player->cash) . ' op zak.');
            }
            self::close($gang->id, $player->id, $item->id, $back);
            GangVault::add($gang->id, $bill);
            Gang::log($gang->id, 'armory', 'undo-2', "{$player->name} gaf {$item->name} terug" . ($bill > 0 ? ' en betaalde ' . cash($bill) . ' voor wat weg was.' : '.'));

            return $bill > 0 ? 'Je had niet alles meer en betaalde ' . cash($bill) . ' aan de kas.' : "{$item->name} ligt weer in de wapenkamer.";
        }));
    }

    /** De leiding haalt een geleend voorwerp terug. */
    public static function takeBack(Player $actor, int $targetId, int $itemId): string
    {
        $item = Item::find($itemId) ?? throw new GangRefusal('Dat is niet uitgeleend.');

        return Gang::act($actor, GangRight::Armory, static function (Gang $gang) use ($actor, $targetId, $item): string {
            if (!$gang->has($targetId) || self::lent($gang->id, $targetId, $item->id) === 0) {
                throw new GangRefusal('Dat is niet uitgeleend aan dat lid.');
            }

            return Player::act($targetId, static function (Player $player) use ($gang, $actor, $item): string {
                $lent = self::lent($gang->id, $player->id, $item->id);
                $back = self::collect($player, $item->id, $lent);
                if ($back === 0) {
                    throw new GangRefusal("{$player->name} heeft {$item->name} niet meer. Bij het verlaten van de bende wordt de waarde aangerekend.");
                }
                self::stockUp($gang->id, $item->id, $back);
                self::shrink($gang->id, $player->id, $item->id, $back);
                Gang::log($gang->id, 'armory', 'undo-2', "{$actor->name} haalde {$item->name} terug bij {$player->name}.");
                if ($player->id !== $actor->id) {
                    Player::event($player->id, 'undo-2', "{$actor->name} haalde {$item->name} terug voor de wapenkamer.");
                }

                return "{$item->name} ligt weer in de wapenkamer.";
            });
        });
    }

    /**
     * Rekent alles af van een lid dat vertrekt: wat er nog is gaat terug, de rest wordt betaald.
     *
     * @param bool $force ook als het lid niet genoeg geld heeft
     */
    public static function settle(Gang $gang, Player $player, bool $force): int
    {
        $bill = 0;
        $missing = [];
        foreach (self::withItems(Db::all('SELECT item_id, quantity FROM gang_loans WHERE gang_id = ? AND user_id = ?', [$gang->id, $player->id])) as ['item' => $item, 'quantity' => $lent]) {
            $back = self::collect($player, $item->id, $lent);
            self::stockUp($gang->id, $item->id, $back);
            if ($back < $lent) {
                $bill += ($lent - $back) * self::value($item);
                $missing[] = $item->name;
            }
        }
        if ($force) {
            $bill = min($bill, $player->cash);
        }
        if (!$player->pay($bill)) {
            throw new GangRefusal('Je hebt niet alles meer wat je leende (' . implode(', ', $missing) . '). Vergoeden kost ' . cash($bill) . ', en je hebt ' . cash($player->cash) . ' op zak.');
        }
        GangVault::add($gang->id, $bill);
        Db::run('DELETE FROM gang_loans WHERE gang_id = ? AND user_id = ?', [$gang->id, $player->id]);

        return $bill;
    }

    /** "3 x Katana" of "Katana". */
    public static function count(int $quantity, string $name): string
    {
        return $quantity === 1 ? $name : num($quantity) . " x {$name}";
    }

    /** Wat een verloren voorwerp kost. */
    public static function value(Item $item): int
    {
        return max($item->buyPrice, $item->sellPrice);
    }

    private static function lent(int $gangId, int $userId, int $itemId): int
    {
        return (int) Db::value('SELECT quantity FROM gang_loans WHERE gang_id = ? AND user_id = ? AND item_id = ?', [$gangId, $userId, $itemId]);
    }

    /** Haalt voorwerpen bij een speler weg, eerst uit de inventaris en dan van zijn lijf. */
    private static function collect(Player $player, int $itemId, int $quantity): int
    {
        $got = 0;
        while ($got < $quantity && Inventory::remove($player->id, $itemId)) {
            $got++;
        }
        foreach (['weaponId', 'secondWeaponId', 'armorId'] as $slot) {
            if ($got < $quantity && $player->$slot === $itemId) {
                $player->$slot = null;
                $got++;
            }
        }

        return $got;
    }

    private static function stockUp(int $gangId, int $itemId, int $quantity): void
    {
        if ($quantity > 0) {
            Db::run('INSERT INTO gang_items (gang_id, item_id, quantity) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)', [$gangId, $itemId, $quantity]);
        }
    }

    private static function shrink(int $gangId, int $userId, int $itemId, int $quantity): void
    {
        Db::run('UPDATE gang_loans SET quantity = quantity - LEAST(quantity, ?) WHERE gang_id = ? AND user_id = ? AND item_id = ?', [$quantity, $gangId, $userId, $itemId]);
        Db::run('DELETE FROM gang_loans WHERE gang_id = ? AND user_id = ? AND quantity = 0', [$gangId, $userId]);
    }

    /** Sluit een lening af en legt terug wat er nog was. */
    private static function close(int $gangId, int $userId, int $itemId, int $back): void
    {
        self::stockUp($gangId, $itemId, $back);
        Db::run('DELETE FROM gang_loans WHERE gang_id = ? AND user_id = ? AND item_id = ?', [$gangId, $userId, $itemId]);
    }

    /** Vult rijen aan met hun voorwerp. */
    private static function withItems(array $rows): array
    {
        if ($rows === []) {
            return [];
        }
        $items = Item::where('i.id IN (' . implode(',', array_unique(array_map(intval(...), array_column($rows, 'item_id')))) . ')');
        $byId = array_combine(array_column($items, 'id'), $items);

        return array_map(static fn (array $r): array => ['item' => $byId[$r['item_id']], 'quantity' => (int) $r['quantity']] + $r, $rows);
    }
}
