<?php

/**
 * Het ziekenhuis: wie er ligt, medische voorwerpen en de dokter.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\{Db, Pager};

final class Hospital
{
    /** @return array{list<array>, Pager} */
    public static function patients(): array
    {
        $from = 'FROM players p JOIN users u ON u.id = p.user_id LEFT JOIN gangs g ON g.id = p.gang_id WHERE p.hospital_until > NOW()';
        $pager = new Pager((int) Db::value("SELECT COUNT(*) {$from}"));

        return [Db::all(
            "SELECT p.user_id, p.level, p.hospital_until, p.hospital_reason, u.username, u.avatar, g.name AS gang {$from} ORDER BY p.hospital_until DESC {$pager->limit()}",
        ), $pager];
    }

    /** @return list<array{item: Item, quantity: int}> medische voorwerpen van de speler die leven geven */
    public static function medicine(int $playerId): array
    {
        return array_values(array_filter(Inventory::of($playerId), static fn (array $i): bool => self::heals($i['item'])));
    }

    public static function heals(Item $item): bool
    {
        return array_any($item->effects, static fn (array $e): bool => $e['stat'] === 'health' && $e['amount'] > 0);
    }

    /** Minuten die dit voorwerp van de ziekenhuistijd haalt. */
    public static function minutes(Item $item): int
    {
        $health = array_find($item->effects, static fn (array $e): bool => $e['stat'] === 'health');

        return $health === null ? 0 : (int) round($health['amount'] * config('straat.hospital.minutes_per_percent'));
    }

    /** Gebruikt een voorwerp dat al uit de inventaris is (binnen Player::act). */
    public static function treat(Player $player, Item $item): void
    {
        $item->applyTo($player);
        if ($player->hospitalSeconds > 0) {
            $left = $player->hospitalSeconds - self::minutes($item) * 60;
            $player->hospitalUntil = $left > 0 ? date('Y-m-d H:i:s', time() + $left) : null;
        }
    }

    /** Prijs om meteen buiten te zijn. */
    public static function doctor(Player $player): int
    {
        return (int) ceil($player->hospitalSeconds / 60) * $player->level * config('straat.hospital.doctor_per_minute');
    }
}
