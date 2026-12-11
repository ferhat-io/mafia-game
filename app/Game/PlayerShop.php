<?php

/**
 * Winkel van een speler: voorraad, kas en verkoop.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\{Db, Pager};

final class PlayerShop
{
    public static function find(int $id): ?array
    {
        return Db::row('SELECT s.*, u.username AS owner FROM player_shops s JOIN users u ON u.id = s.user_id WHERE s.id = ?', [$id]);
    }

    public static function of(int $playerId): ?array
    {
        return Db::row('SELECT * FROM player_shops WHERE user_id = ?', [$playerId]);
    }

    public static function count(): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM player_shops');
    }

    /** Aantal voorwerpen dat in alle winkels samen ligt. */
    public static function total(): int
    {
        return (int) Db::value('SELECT COALESCE(SUM(quantity), 0) FROM player_shop_items');
    }

    /** Wat een winkel al opbracht. */
    public static function earned(int $shopId): int
    {
        return (int) Db::value('SELECT COALESCE(SUM(total), 0) FROM player_shop_sales WHERE shop_id = ?', [$shopId]);
    }

    /** @return list<array> winkels met de meeste voorraad eerst */
    public static function page(Pager $pager): array
    {
        return Db::all(
            'SELECT s.*, u.username AS owner, (SELECT COALESCE(SUM(quantity), 0) FROM player_shop_items WHERE shop_id = s.id) AS stock
             FROM player_shops s JOIN users u ON u.id = s.user_id ORDER BY stock DESC, s.sold DESC, s.id ' . $pager->limit(),
        );
    }

    /** @return list<array> voorraad van een winkel met het voorwerp erbij */
    public static function stock(int $shopId): array
    {
        $items = array_column(array_map(static fn (Item $i): array => [$i->id, $i], Item::where('i.id IN (SELECT item_id FROM player_shop_items WHERE shop_id = ?)', [$shopId])), 1, 0);
        $rows = array_column(Db::all('SELECT * FROM player_shop_items WHERE shop_id = ?', [$shopId]), null, 'item_id');

        return array_values(array_map(static fn (Item $i): array => ['item' => $i, 'quantity' => (int) $rows[$i->id]['quantity'], 'price' => (int) $rows[$i->id]['price']], array_filter($items, static fn (Item $i): bool => isset($rows[$i->id]))));
    }

    /** @return list<array> aanbod in alle winkels, goedkoopste eerst */
    public static function search(string $name): array
    {
        return Db::all(
            'SELECT p.*, i.name, t.icon, s.name AS shop, u.username AS owner
             FROM player_shop_items p JOIN items i ON i.id = p.item_id JOIN item_types t ON t.id = i.type_id
             JOIN player_shops s ON s.id = p.shop_id JOIN users u ON u.id = s.user_id
             WHERE i.name LIKE ? ORDER BY p.price, p.shop_id LIMIT 40',
            ['%' . addcslashes($name, '%_\\') . '%'],
        );
    }

    /** Goedkoopste aanbod van een voorwerp, of null. */
    public static function cheapest(int $itemId): ?array
    {
        return Db::row('SELECT p.shop_id, p.price, s.name AS shop FROM player_shop_items p JOIN player_shops s ON s.id = p.shop_id WHERE p.item_id = ? ORDER BY p.price LIMIT 1', [$itemId]);
    }

    /** @return list<array> laatste verkopen */
    public static function sales(int $shopId, int $limit = 10): array
    {
        return Db::all("SELECT v.*, u.username AS buyer, i.name FROM player_shop_sales v JOIN users u ON u.id = v.buyer_id JOIN items i ON i.id = v.item_id WHERE v.shop_id = ? ORDER BY v.id DESC LIMIT {$limit}", [$shopId]);
    }

    /** Wat een nieuwe winkel nu kost. */
    public static function openPrice(): int
    {
        return (int) config('voorwerpen.player_shop.open_price') + self::count() * (int) config('voorwerpen.player_shop.open_step');
    }

    /** Wat extra plaats kost. */
    public static function growPrice(int $size): int
    {
        $step = (int) config('voorwerpen.player_shop.grow_step');
        $price = 0;
        for ($i = 0, $n = (int) config('voorwerpen.player_shop.grow_by'); $i < $n; $i++) {
            $price += ($size + $i + 1) * $step;
        }

        return $price;
    }

    /** @return array{string, string} soort melding en tekst */
    public static function open(int $playerId, string $name, string $description, string $sign): array
    {
        $error = self::invalid($name, $description, $sign);
        if ($error !== null) {
            return ['info', $error];
        }

        return Player::act($playerId, static function (Player $player) use ($name, $description, $sign): array {
            $price = self::openPrice();
            if (Trade::short($player, $price) !== null) {
                return ['bad', 'Te weinig geld om een winkel te openen. ' . Trade::short($player, $price) . '.'];
            }
            $made = Db::run(
                'INSERT IGNORE INTO player_shops (user_id, name, description, sign, size, created_at) VALUES (?, ?, ?, ?, ?, NOW())',
                [$player->id, $name, $description, $sign, (int) config('voorwerpen.player_shop.start_size')],
            )->rowCount();
            if ($made === 0 || !$player->pay($price)) {
                return ['info', 'Je hebt al een winkel.'];
            }

            return ['good', "{$name} is open. Leg er nu iets in."];
        });
    }

    /** @return array{string, string} */
    public static function rename(int $playerId, string $name, string $description, string $sign): array
    {
        $error = self::invalid($name, $description, $sign);
        if ($error !== null) {
            return ['info', $error];
        }
        Db::run('UPDATE player_shops SET name = ?, description = ?, sign = ? WHERE user_id = ?', [$name, $description, $sign, $playerId]);

        return ['good', 'Je winkel is aangepast.'];
    }

    /** @return array{string, string} */
    public static function fill(int $playerId, int $itemId, int $quantity, int $price): array
    {
        $item = Item::find($itemId);
        $max = (int) config('voorwerpen.market.max_price.cash');
        if ($item === null || $quantity < 1 || $price < 1 || $price > $max) {
            return ['info', 'Kies een voorwerp, hoeveel en een prijs tot ' . cash($max) . '.'];
        }

        return self::asOwner($playerId, static function (Player $player, array $shop) use ($item, $quantity, $price): array {
            $room = (int) $shop['size'] - self::used((int) $shop['id']);
            if ($quantity > $room) {
                return ['info', $room === 0 ? 'Je winkel is vol. Breid hem eerst uit.' : "Er is nog plaats voor {$room}."];
            }
            if (!Inventory::remove($player->id, $item->id, $quantity)) {
                return ['info', "Zoveel {$item->name} heb je niet."];
            }
            Db::run(
                'INSERT INTO player_shop_items (shop_id, item_id, quantity, price) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity), price = VALUES(price)',
                [$shop['id'], $item->id, $quantity, $price],
            );

            return ['good', Trade::count($quantity, $item->name) . ' ligt in je winkel voor ' . cash($price) . ($quantity > 1 ? ' per stuk.' : '.')];
        });
    }

    /** @return array{string, string} */
    public static function reprice(int $playerId, int $itemId, int $price): array
    {
        $max = (int) config('voorwerpen.market.max_price.cash');
        if ($price < 1 || $price > $max) {
            return ['info', 'Vraag tussen $1 en ' . cash($max) . '.'];
        }

        return self::asOwner($playerId, static function (Player $player, array $shop) use ($itemId, $price): array {
            $name = Db::value('SELECT i.name FROM player_shop_items p JOIN items i ON i.id = p.item_id WHERE p.shop_id = ? AND p.item_id = ?', [$shop['id'], $itemId]);
            if ($name === null) {
                return ['info', 'Dat ligt niet in je winkel.'];
            }
            Db::run('UPDATE player_shop_items SET price = ? WHERE shop_id = ? AND item_id = ?', [$price, $shop['id'], $itemId]);

            return ['good', "{$name} kost nu " . cash($price) . '.'];
        });
    }

    /** @return array{string, string} */
    public static function takeBack(int $playerId, int $itemId): array
    {
        return self::asOwner($playerId, static function (Player $player, array $shop) use ($itemId): array {
            Db::run('SELECT 1 FROM player_shop_items WHERE shop_id = ? AND item_id = ? FOR UPDATE', [$shop['id'], $itemId]);
            $row = Db::row('SELECT p.quantity, i.name FROM player_shop_items p JOIN items i ON i.id = p.item_id WHERE p.shop_id = ? AND p.item_id = ?', [$shop['id'], $itemId]);
            if ($row === null) {
                return ['info', 'Dat ligt niet in je winkel.'];
            }
            Db::run('DELETE FROM player_shop_items WHERE shop_id = ? AND item_id = ?', [$shop['id'], $itemId]);
            Inventory::add($player->id, $itemId, (int) $row['quantity']);

            return ['good', Trade::count((int) $row['quantity'], $row['name']) . ' zit weer in je inventaris.'];
        });
    }

    /** @return array{string, string} */
    public static function withdraw(int $playerId, int $amount): array
    {
        if ($amount < 1) {
            return ['info', 'Vul in hoeveel je uit de kas wil nemen.'];
        }

        return self::asOwner($playerId, static function (Player $player, array $shop) use ($amount): array {
            if ($amount > (int) $shop['cash']) {
                return ['info', 'Er zit maar ' . cash($shop['cash']) . ' in de kas.'];
            }
            Db::run('UPDATE player_shops SET cash = cash - ? WHERE id = ?', [$amount, $shop['id']]);
            $player->cash += $amount;

            return ['good', 'Je neemt ' . cash($amount) . ' uit de kas.'];
        });
    }

    /** @return array{string, string} */
    public static function grow(int $playerId): array
    {
        return self::asOwner($playerId, static function (Player $player, array $shop): array {
            $size = (int) $shop['size'] + (int) config('voorwerpen.player_shop.grow_by');
            $price = self::growPrice((int) $shop['size']);
            if ($size > (int) config('voorwerpen.player_shop.max_size')) {
                return ['info', 'Groter kan je winkel niet worden.'];
            }
            if (!$player->pay($price)) {
                return ['bad', 'Te weinig geld om uit te breiden. ' . Trade::short($player, $price) . '.'];
            }
            Db::run('UPDATE player_shops SET size = ? WHERE id = ?', [$size, $shop['id']]);

            return ['good', "Er is nu plaats voor {$size} voorwerpen."];
        });
    }

    /** @return array{string, string} */
    public static function close(int $playerId): array
    {
        return self::asOwner($playerId, static function (Player $player, array $shop): array {
            foreach (Db::all('SELECT item_id, quantity FROM player_shop_items WHERE shop_id = ? FOR UPDATE', [$shop['id']]) as $row) {
                Inventory::add($player->id, (int) $row['item_id'], (int) $row['quantity']);
            }
            $player->cash += (int) $shop['cash'];
            Db::run('DELETE FROM player_shops WHERE id = ?', [$shop['id']]);

            return ['good', "{$shop['name']} is gesloten. Je voorraad en " . cash($shop['cash']) . ' uit de kas zijn weer van jou.'];
        });
    }

    /** @return array{string, string} */
    public static function buy(int $playerId, int $shopId, int $itemId, int $quantity): array
    {
        return Player::act($playerId, static function (Player $player) use ($shopId, $itemId, $quantity): array {
            $shop = Db::row('SELECT * FROM player_shops WHERE id = ? FOR UPDATE', [$shopId]);
            Db::run('SELECT 1 FROM player_shop_items WHERE shop_id = ? AND item_id = ? FOR UPDATE', [$shopId, $itemId]);
            $row = Db::row('SELECT p.*, i.name FROM player_shop_items p JOIN items i ON i.id = p.item_id WHERE p.shop_id = ? AND p.item_id = ?', [$shopId, $itemId]);
            if ($shop === null || $row === null) {
                return ['info', 'Dat is hier niet meer te koop.'];
            }
            if ((int) $shop['user_id'] === $player->id) {
                return ['info', 'Dit is je eigen winkel. Neem het gratis terug.'];
            }
            if ($quantity < 1 || $quantity > (int) $row['quantity']) {
                return ['info', 'Er liggen er nog ' . num($row['quantity']) . '.'];
            }
            $total = (int) $row['price'] * $quantity;
            $what = Trade::count($quantity, $row['name']);
            if (!$player->pay($total)) {
                return ['bad', "Te weinig geld voor {$what}. " . Trade::short($player, $total) . '.'];
            }
            Db::run('UPDATE player_shop_items SET quantity = quantity - ? WHERE shop_id = ? AND item_id = ?', [$quantity, $shopId, $itemId]);
            Db::run('DELETE FROM player_shop_items WHERE shop_id = ? AND item_id = ? AND quantity = 0', [$shopId, $itemId]);
            Db::run('UPDATE player_shops SET cash = cash + ?, sold = sold + ? WHERE id = ?', [$total, $quantity, $shopId]);
            Db::run('INSERT INTO player_shop_sales (shop_id, buyer_id, item_id, quantity, total, created_at) VALUES (?, ?, ?, ?, ?, NOW())', [$shopId, $player->id, $itemId, $quantity, $total]);
            Inventory::add($player->id, $itemId, $quantity);

            $ownerId = (int) $shop['user_id'];
            Trade::transfer('cash', $player->id, $ownerId, $total);
            Trade::transfer('item', $ownerId, $player->id, $quantity, $itemId);
            Trade::log($player->id, 'player_shop_buy', $itemId, $quantity, $total);
            Player::event($ownerId, 'shopping-bag', "{$player->name} kocht {$what} in je winkel. " . cash($total) . ' ligt in de kas.');

            return ['good', "{$what} gekocht voor " . cash($total) . '.'];
        });
    }

    /** Doet iets met de winkel van een speler, met speler en winkel op slot. */
    private static function asOwner(int $playerId, callable $fn): array
    {
        return Player::act($playerId, static function (Player $player) use ($fn): array {
            $shop = Db::row('SELECT * FROM player_shops WHERE user_id = ? FOR UPDATE', [$player->id]);

            return $shop === null ? ['info', 'Je hebt nog geen winkel.'] : $fn($player, $shop);
        });
    }

    private static function used(int $shopId): int
    {
        return (int) Db::value('SELECT COALESCE(SUM(quantity), 0) FROM player_shop_items WHERE shop_id = ?', [$shopId]);
    }

    private static function invalid(string $name, string $description, string $sign): ?string
    {
        return match (true) {
            mb_strlen($name) < 3 || mb_strlen($name) > 40 => 'Geef je winkel een naam van 3 tot 40 tekens.',
            mb_strlen($description) > 255 => 'De uitleg mag hoogstens 255 tekens lang zijn.',
            !array_key_exists($sign, config('voorwerpen.player_shop.signs')) => 'Kies een uithangbord.',
            default => null,
        };
    }
}
