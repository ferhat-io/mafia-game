<?php

/**
 * Kristalmarkt: spelers verkopen kristallen voor geld.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\{Db, Pager};

final class CrystalMarket
{
    public static function count(): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM crystal_listings');
    }

    /** @return list<array> goedkoopste eerst */
    public static function page(Pager $pager): array
    {
        return Db::all('SELECT c.*, u.username AS seller FROM crystal_listings c JOIN users u ON u.id = c.seller_id ORDER BY c.price, c.id ' . $pager->limit());
    }

    /** Laagste prijs per kristal, of null als er niets te koop is. */
    public static function cheapest(): ?int
    {
        $price = Db::value('SELECT MIN(price) FROM crystal_listings');

        return $price === null ? null : (int) $price;
    }

    /** @return array{string, string} soort melding en tekst */
    public static function add(int $playerId, int $quantity, int $price): array
    {
        $max = (int) config('voorwerpen.crystal_market.max_price');
        if ($quantity < 1 || $price < 1 || $price > $max) {
            return ['info', 'Vul in hoeveel kristallen je verkoopt en vraag tussen $1 en ' . cash($max) . ' per kristal.'];
        }

        return Player::act($playerId, static function (Player $player) use ($quantity, $price): array {
            $limit = (int) config('voorwerpen.crystal_market.max_listings');
            if ((int) Db::value('SELECT COUNT(*) FROM crystal_listings WHERE seller_id = ?', [$player->id]) >= $limit) {
                return ['info', "Je hebt al {$limit} aanbiedingen. Haal er eerst een terug."];
            }
            if (!Trade::charge($player, $quantity, 'crystals')) {
                return ['info', 'Je hebt maar ' . Trade::price($player->crystals, 'crystals') . '.'];
            }
            Db::run('INSERT INTO crystal_listings (seller_id, quantity, price, created_at) VALUES (?, ?, ?, NOW())', [$player->id, $quantity, $price]);

            return ['good', Trade::price($quantity, 'crystals') . ' te koop gezet voor ' . cash($price) . ' per stuk.'];
        });
    }

    /** @return array{string, string} */
    public static function takeBack(int $playerId, int $listingId): array
    {
        return Player::act($playerId, static function (Player $player) use ($listingId): array {
            $row = Db::row('SELECT * FROM crystal_listings WHERE id = ? AND seller_id = ? FOR UPDATE', [$listingId, $player->id]);
            if ($row === null) {
                return ['info', 'Die kristallen staan niet meer te koop.'];
            }
            Db::run('DELETE FROM crystal_listings WHERE id = ?', [$listingId]);
            $player->crystals += (int) $row['quantity'];

            return ['good', 'Je hebt ' . Trade::price((int) $row['quantity'], 'crystals') . ' terug.'];
        });
    }

    /** @return array{string, string} */
    public static function buy(int $playerId, int $listingId, int $quantity): array
    {
        $sellerId = Db::value('SELECT seller_id FROM crystal_listings WHERE id = ?', [$listingId]);
        if ($sellerId === null) {
            return ['info', 'Die kristallen zijn al verkocht.'];
        }
        if ((int) $sellerId === $playerId) {
            return ['info', 'Die zijn van jezelf. Je kan ze gratis terughalen.'];
        }

        return Player::actBoth($playerId, (int) $sellerId, static function (Player $buyer, Player $seller) use ($listingId, $quantity): array {
            $row = Db::row('SELECT * FROM crystal_listings WHERE id = ? FOR UPDATE', [$listingId]);
            if ($row === null || $quantity < 1 || $quantity > (int) $row['quantity']) {
                return ['info', $row === null ? 'Die kristallen zijn al verkocht.' : 'Zoveel kristallen zijn er niet te koop.'];
            }
            $total = (int) $row['price'] * $quantity;
            $what = Trade::price($quantity, 'crystals');
            if (!$buyer->pay($total)) {
                return ['bad', "Te weinig geld voor {$what}. " . Trade::short($buyer, $total) . '.'];
            }
            $seller->cash += $total;
            $buyer->crystals += $quantity;
            Db::run('UPDATE crystal_listings SET quantity = quantity - ? WHERE id = ?', [$quantity, $listingId]);
            Db::run('DELETE FROM crystal_listings WHERE id = ? AND quantity = 0', [$listingId]);
            Trade::transfer('cash', $buyer->id, $seller->id, $total);
            Trade::transfer('crystals', $seller->id, $buyer->id, $quantity);
            Player::event($seller->id, 'gem', "{$buyer->name} kocht {$what} van je voor " . cash($total) . '.');

            return ['good', "{$what} gekocht voor " . cash($total) . '.'];
        });
    }
}
