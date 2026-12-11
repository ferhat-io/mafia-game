<?php

/**
 * Schrijft op wie wat kocht, verkocht of kreeg.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class Trade
{
    /** Geld, kristallen of voorwerpen die van de ene speler naar de andere gaan. */
    public static function transfer(string $kind, int $fromId, int $toId, int $amount, ?int $itemId = null): void
    {
        $ips = array_column(Db::all('SELECT id, last_ip FROM users WHERE id IN (?, ?)', [$fromId, $toId]), 'last_ip', 'id');
        Db::run(
            'INSERT INTO transfers (kind, from_id, to_id, item_id, amount, from_ip, to_ip, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
            [$kind, $fromId, $toId, $itemId, $amount, $ips[$fromId] ?? '', $ips[$toId] ?? ''],
        );
    }

    /** Koop of verkoop in het logboek van het beheer. */
    public static function log(int $playerId, string $kind, int $itemId, int $quantity, int $amount, string $currency = 'cash'): void
    {
        Db::run(
            'INSERT INTO item_logs (user_id, kind, item_id, quantity, amount, currency, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())',
            [$playerId, $kind, $itemId, $quantity, $amount, $currency],
        );
    }

    /** Prijs met zijn munt: $500 of 12 kristallen. */
    public static function price(int $amount, string $currency): string
    {
        return $currency === 'cash' ? cash($amount) : num($amount) . ($amount === 1 ? ' kristal' : ' kristallen');
    }

    /** Aantal en naam: "Katana" of "3 x Katana". */
    public static function count(int $quantity, string $name): string
    {
        return $quantity === 1 ? $name : num($quantity) . " x {$name}";
    }

    /** Waarom een speler iets nu niet kan betalen, of null. */
    public static function short(Player $player, int $price, string $currency = 'cash'): ?string
    {
        $missing = $price - ($currency === 'cash' ? $player->cash : $player->crystals);

        return $missing > 0 ? 'Nog ' . self::price($missing, $currency) . ' nodig' : null;
    }

    /** Trekt een prijs af in geld of kristallen; false als het er niet is. */
    #[\NoDiscard]
    public static function charge(Player $player, int $price, string $currency): bool
    {
        if ($currency === 'cash') {
            return $player->pay($price);
        }
        if ($price < 0 || $price > $player->crystals) {
            return false;
        }
        $player->crystals -= $price;

        return true;
    }
}
