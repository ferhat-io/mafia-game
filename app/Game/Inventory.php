<?php

/**
 * Voorwerpen van een speler.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class Inventory
{
    public static function add(int $playerId, int $itemId, int $quantity = 1): void
    {
        Db::run(
            'INSERT INTO inventory (user_id, item_id, quantity) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)',
            [$playerId, $itemId, $quantity],
        );
    }

    /** Neemt voorwerpen weg; false als de speler er niet genoeg heeft. */
    #[\NoDiscard]
    public static function remove(int $playerId, int $itemId, int $quantity = 1): bool
    {
        if ($quantity < 1) {
            return false;
        }
        $taken = Db::run('UPDATE inventory SET quantity = quantity - ? WHERE user_id = ? AND item_id = ? AND quantity >= ?', [$quantity, $playerId, $itemId, $quantity])->rowCount() === 1;
        Db::run('DELETE FROM inventory WHERE user_id = ? AND item_id = ? AND quantity = 0', [$playerId, $itemId]);

        return $taken;
    }

    public static function quantity(int $playerId, int $itemId): int
    {
        return (int) Db::value('SELECT quantity FROM inventory WHERE user_id = ? AND item_id = ?', [$playerId, $itemId]);
    }

    /** @return list<array{item: Item, quantity: int}> */
    public static function of(int $playerId): array
    {
        $quantities = array_column(Db::all('SELECT item_id, quantity FROM inventory WHERE user_id = ?', [$playerId]), 'quantity', 'item_id');
        if ($quantities === []) {
            return [];
        }
        $items = Item::where('i.id IN (' . implode(',', array_map(intval(...), array_keys($quantities))) . ')');

        return array_map(static fn (Item $i): array => ['item' => $i, 'quantity' => (int) $quantities[$i->id]], $items);
    }
}
