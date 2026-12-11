<?php

/**
 * Marktplaats: spelers verkopen voorwerpen voor geld of kristallen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\{Db, Pager};

final class Market
{
    private const string FROM = 'market_listings m JOIN items i ON i.id = m.item_id JOIN item_types t ON t.id = i.type_id JOIN users u ON u.id = m.seller_id';

    /** Aantal aanbiedingen voor een filter. */
    public static function count(array $filter): int
    {
        [$where, $params] = self::where($filter);

        return (int) Db::value('SELECT COUNT(*) FROM ' . self::FROM . " WHERE {$where}", $params);
    }

    /** @return list<array> aanbiedingen met hun voorwerp */
    public static function page(array $filter, Pager $pager): array
    {
        [$where, $params] = self::where($filter);
        $order = match ($filter['sort'] ?? '') {
            'goedkoop' => 'm.currency, m.price, m.id',
            'duur' => 'm.currency, m.price DESC, m.id',
            default => 'm.id DESC',
        };

        return self::withItems(Db::all('SELECT m.*, u.username AS seller FROM ' . self::FROM . " WHERE {$where} ORDER BY {$order} " . $pager->limit(), $params));
    }

    /** @return list<array> wat een speler zelf te koop heeft */
    public static function of(int $playerId): array
    {
        return self::withItems(Db::all('SELECT m.*, u.username AS seller FROM ' . self::FROM . ' WHERE m.seller_id = ? ORDER BY m.id DESC', [$playerId]));
    }

    /** Goedkoopste aanbod van een voorwerp in geld, of null. */
    public static function cheapest(int $itemId): ?array
    {
        return Db::row("SELECT m.price, u.username AS seller FROM market_listings m JOIN users u ON u.id = m.seller_id WHERE m.item_id = ? AND m.currency = 'cash' ORDER BY m.price LIMIT 1", [$itemId]);
    }

    /** @return array{string, string} soort melding en tekst */
    public static function add(int $playerId, int $itemId, int $quantity, int $price, string $currency): array
    {
        $item = Item::find($itemId);
        $max = (int) config("voorwerpen.market.max_price.{$currency}", 0);
        if ($item === null || $max === 0) {
            return ['info', 'Kies een voorwerp en een prijs.'];
        }
        if ($price < 1 || $price > $max) {
            return ['info', 'Vraag tussen ' . Trade::price(1, $currency) . ' en ' . Trade::price($max, $currency) . ' per stuk.'];
        }

        return Player::act($playerId, static function (Player $player) use ($item, $quantity, $price, $currency): array {
            $limit = (int) config('voorwerpen.market.max_listings');
            if ((int) Db::value('SELECT COUNT(*) FROM market_listings WHERE seller_id = ?', [$player->id]) >= $limit) {
                return ['info', "Je hebt al {$limit} aanbiedingen. Haal er eerst een terug."];
            }
            if (!Inventory::remove($player->id, $item->id, $quantity)) {
                return ['info', "Zoveel {$item->name} heb je niet."];
            }
            Db::run('INSERT INTO market_listings (seller_id, item_id, quantity, price, currency, created_at) VALUES (?, ?, ?, ?, ?, NOW())', [$player->id, $item->id, $quantity, $price, $currency]);
            Trade::log($player->id, 'market_add', $item->id, $quantity, $price, $currency);

            return ['good', Trade::count($quantity, $item->name) . ' staat te koop voor ' . Trade::price($price, $currency) . ($quantity > 1 ? ' per stuk.' : '.')];
        });
    }

    /** @return array{string, string} */
    public static function takeBack(int $playerId, int $listingId): array
    {
        return Player::act($playerId, static function (Player $player) use ($listingId): array {
            Db::run('SELECT 1 FROM market_listings WHERE id = ? FOR UPDATE', [$listingId]);
            $row = Db::row('SELECT m.*, i.name FROM market_listings m JOIN items i ON i.id = m.item_id WHERE m.id = ? AND m.seller_id = ?', [$listingId, $player->id]);
            if ($row === null) {
                return ['info', 'Dat staat niet meer te koop.'];
            }
            Db::run('DELETE FROM market_listings WHERE id = ?', [$listingId]);
            Inventory::add($player->id, (int) $row['item_id'], (int) $row['quantity']);
            Trade::log($player->id, 'market_remove', (int) $row['item_id'], (int) $row['quantity'], (int) $row['price'], $row['currency']);

            return ['good', Trade::count((int) $row['quantity'], $row['name']) . ' zit weer in je inventaris.'];
        });
    }

    /**
     * Koopt een aanbieding, eventueel als cadeau.
     *
     * @return array{string, string}
     */
    public static function buy(int $playerId, int $listingId, int $quantity, string $giftFor = ''): array
    {
        $sellerId = Db::value('SELECT seller_id FROM market_listings WHERE id = ?', [$listingId]);
        if ($sellerId === null) {
            return ['info', 'Dat is al verkocht.'];
        }
        if ((int) $sellerId === $playerId) {
            return ['info', 'Dat is van jezelf. Je kan het gratis terughalen.'];
        }
        $gift = $giftFor === '' ? null : Db::row("SELECT id, username FROM users WHERE username = ? AND role <> 'npc'", [$giftFor]);
        if ($giftFor !== '' && $gift === null) {
            return ['info', "Geen speler gevonden met de naam {$giftFor}."];
        }

        return Player::actBoth($playerId, (int) $sellerId, static function (Player $buyer, Player $seller) use ($listingId, $quantity, $gift): array {
            Db::run('SELECT 1 FROM market_listings WHERE id = ? FOR UPDATE', [$listingId]);
            $row = Db::row('SELECT m.*, i.name FROM market_listings m JOIN items i ON i.id = m.item_id WHERE m.id = ?', [$listingId]);
            if ($row === null || $quantity < 1 || $quantity > (int) $row['quantity']) {
                return ['info', $row === null ? 'Dat is al verkocht.' : 'Zoveel zijn er niet te koop.'];
            }
            $currency = $row['currency'];
            $total = (int) $row['price'] * $quantity;
            if (!Trade::charge($buyer, $total, $currency)) {
                return ['bad', "Te weinig voor {$row['name']}. " . Trade::short($buyer, $total, $currency) . '.'];
            }
            if ($currency === 'cash') {
                $seller->cash += $total;
            } else {
                $seller->crystals += $total;
            }
            Db::run('UPDATE market_listings SET quantity = quantity - ? WHERE id = ?', [$quantity, $listingId]);
            Db::run('DELETE FROM market_listings WHERE id = ? AND quantity = 0', [$listingId]);

            $itemId = (int) $row['item_id'];
            $what = Trade::count($quantity, $row['name']);
            $paid = Trade::price($total, $currency);
            $ownerId = (int) ($gift['id'] ?? $buyer->id);
            Inventory::add($ownerId, $itemId, $quantity);
            Trade::transfer($currency, $buyer->id, $seller->id, $total);
            Trade::transfer('item', $seller->id, $ownerId, $quantity, $itemId);
            Trade::log($buyer->id, 'market_buy', $itemId, $quantity, $total, $currency);
            Player::event($seller->id, 'tag', "{$buyer->name} kocht {$what} van je op de marktplaats voor {$paid}.");
            if ($gift === null || $ownerId === $buyer->id) {
                return ['good', "{$what} gekocht voor {$paid}."];
            }
            Player::event($ownerId, 'gift', "{$buyer->name} gaf je {$what} als cadeau.");

            return ['good', "{$what} gekocht voor {$paid} en aan {$gift['username']} gegeven."];
        });
    }

    /** @return array{string, list<mixed>} voorwaarde en waarden */
    private static function where(array $filter): array
    {
        $where = ['1 = 1'];
        $params = [];
        if (($filter['name'] ?? '') !== '') {
            $where[] = 'i.name LIKE ?';
            $params[] = '%' . addcslashes($filter['name'], '%_\\') . '%';
        }
        if (($filter['type'] ?? 0) > 0) {
            $where[] = 'i.type_id = ?';
            $params[] = $filter['type'];
        }
        if (in_array($filter['currency'] ?? '', ['cash', 'crystals'], true)) {
            $where[] = 'm.currency = ?';
            $params[] = $filter['currency'];
        }

        return [implode(' AND ', $where), $params];
    }

    private static function withItems(array $rows): array
    {
        $ids = array_unique(array_map(intval(...), array_column($rows, 'item_id')));
        $items = $ids === [] ? [] : array_column(array_map(static fn (Item $i): array => [$i->id, $i], Item::where('i.id IN (' . implode(',', $ids) . ')')), 1, 0);

        return array_map(static fn (array $r): array => ['item' => $items[$r['item_id']], 'price' => (int) $r['price'], 'quantity' => (int) $r['quantity']] + $r, $rows);
    }
}
