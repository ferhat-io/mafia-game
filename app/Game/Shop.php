<?php

/**
 * Een winkel in een stad met zijn aanbod.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final readonly class Shop
{
    private function __construct(
        public int $id,
        public int $cityId,
        public string $city,
        public int $cityLevel,
        public string $name,
        public string $description,
        public string $icon,
    ) {
    }

    /** @return list<self> */
    public static function all(): array
    {
        return array_map(self::make(...), Db::all('SELECT s.*, c.name AS city, c.min_level FROM shops s JOIN cities c ON c.id = s.city_id ORDER BY c.min_level, c.id, s.sort_order, s.id'));
    }

    public static function find(int $id): ?self
    {
        $row = Db::row('SELECT s.*, c.name AS city, c.min_level FROM shops s JOIN cities c ON c.id = s.city_id WHERE s.id = ?', [$id]);

        return $row === null ? null : self::make($row);
    }

    /** @return array<int, list<Item>> winkel => te koop */
    public static function stock(): array
    {
        $items = array_column(array_map(static fn (Item $i): array => [$i->id, $i], Item::where('i.is_buyable = 1')), 1, 0);
        $stock = [];
        foreach (Db::all('SELECT shop_id, item_id FROM shop_items') as $row) {
            if (isset($items[$row['item_id']])) {
                $stock[$row['shop_id']][] = $items[$row['item_id']];
            }
        }
        array_walk($stock, static fn (array &$list) => usort($list, static fn (Item $a, Item $b): int => $a->buyPrice <=> $b->buyPrice));

        return $stock;
    }

    /** @return list<Item> */
    public function items(): array
    {
        return self::stock()[$this->id] ?? [];
    }

    /** @return list<self> Winkels die een voorwerp verkopen. */
    public static function selling(int $itemId): array
    {
        $ids = array_column(Db::all('SELECT si.shop_id FROM shop_items si JOIN items i ON i.id = si.item_id WHERE si.item_id = ? AND i.is_buyable = 1', [$itemId]), 'shop_id');

        return array_values(array_filter(self::all(), static fn (self $s): bool => in_array($s->id, $ids, false)));
    }

    /** Waarom de speler hier nu niet kan kopen, of null. */
    public function locked(Player $player): ?string
    {
        return match (true) {
            $player->cityId !== $this->cityId && $player->level < $this->cityLevel => "{$this->city}, vanaf level {$this->cityLevel}",
            $player->cityId !== $this->cityId => "Reis eerst naar {$this->city}",
            $player->blocked !== null => $player->blocked['text'],
            default => null,
        };
    }

    /** @return array{string, string} soort melding en tekst */
    public static function buy(int $playerId, int $shopId, int $itemId, int $quantity): array
    {
        $shop = self::find($shopId);
        $item = $shop === null ? null : array_find($shop->items(), static fn (Item $i): bool => $i->id === $itemId);
        $max = (int) config('voorwerpen.max_quantity');
        if ($item === null) {
            return ['info', 'Dat wordt hier niet verkocht.'];
        }
        if ($quantity < 1 || $quantity > $max) {
            return ['info', 'Koop minstens 1 en hoogstens ' . num($max) . ' tegelijk.'];
        }

        return Player::act($playerId, static function (Player $player) use ($shop, $item, $quantity): array {
            $reason = $shop->locked($player);
            if ($reason !== null) {
                return ['info', "Je kan hier nu niet kopen. {$reason}."];
            }
            $total = $item->buyPrice * $quantity;
            $what = Trade::count($quantity, $item->name);
            if (!$player->pay($total)) {
                return ['bad', "Te weinig geld voor {$what}. " . Trade::short($player, $total) . '.'];
            }
            Inventory::add($player->id, $item->id, $quantity);
            Trade::log($player->id, 'shop_buy', $item->id, $quantity, $total);

            return ['good', "{$what} gekocht voor " . cash($total) . '.'];
        });
    }

    private static function make(array $row): self
    {
        return new self((int) $row['id'], (int) $row['city_id'], $row['city'], (int) $row['min_level'], $row['name'], $row['description'], $row['icon']);
    }
}
