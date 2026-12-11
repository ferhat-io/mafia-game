<?php

/**
 * VIP: pakketten en wat ze leveren.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class Vip
{
    /** Kan een speler nu bestellen? Alleen met de proefbetaling van de ontwikkelaar. */
    public static function isOpen(): bool
    {
        return config('debug') && config('voorwerpen.payments') === 'test';
    }

    /** @return list<string> wat er in een pakket zit */
    public static function contents(array $pack): array
    {
        $item = $pack['item'] ?? null;

        return array_values(array_filter([
            isset($pack['days']) ? "{$pack['days']} dagen VIP" : null,
            isset($pack['cash']) ? cash($pack['cash']) . ' speelgeld' : null,
            isset($pack['crystals']) ? num($pack['crystals']) . ' kristallen' : null,
            isset($pack['iq']) ? num($pack['iq']) . ' IQ' : null,
            $item !== null ? Trade::count($pack['quantity'] ?? 1, $item) : null,
        ]));
    }

    /** @return array{string, string} soort melding en tekst */
    public static function order(int $playerId, string $key): array
    {
        $pack = config('voorwerpen.vip')[$key] ?? null;
        if ($pack === null) {
            return ['info', 'Dat pakket bestaat niet.'];
        }
        if (!self::isOpen()) {
            return ['info', 'Je kan VIP binnenkort kopen.'];
        }

        return Player::act($playerId, static function (Player $player) use ($key, $pack): array {
            Db::run('INSERT INTO vip_orders (user_id, pack, price_cents, payment, created_at) VALUES (?, ?, ?, ?, NOW())', [$player->id, $key, (int) round($pack['price'] * 100), 'test']);
            self::deliver($player, $pack);
            Player::event($player->id, 'crown', "Je kreeg je pakket {$pack['name']}: " . implode(', ', self::contents($pack)) . '.');

            return ['good', "{$pack['name']} geleverd: " . implode(', ', self::contents($pack)) . '. Dit was een proefbestelling, er is niets betaald.'];
        });
    }

    /** Zet een pakket op de speler (binnen Player::act). */
    public static function deliver(Player $player, array $pack): void
    {
        if (($pack['days'] ?? 0) > 0) {
            $from = $player->isVip ? strtotime((string) $player->vipUntil) : time();
            $player->vipUntil = date('Y-m-d H:i:s', strtotime("+{$pack['days']} days", $from));
        }
        $player->cash += $pack['cash'] ?? 0;
        $player->crystals += $pack['crystals'] ?? 0;
        $player->iq += $pack['iq'] ?? 0;
        if (isset($pack['item'])) {
            $item = array_first(Item::where('i.name = ?', [$pack['item']]));
            if ($item !== null) {
                Inventory::add($player->id, $item->id, $pack['quantity'] ?? 1);
            }
        }
    }

    /** @return list<array{string, string, int, int}> naam, icoon en herstel per vijf minuten, gewoon en met VIP */
    public static function regen(Player $player): array
    {
        $rows = [];
        foreach (['normal', 'vip'] as $kind) {
            $rate = config("regen.{$kind}");
            $rows[$kind] = [round($player->energyMax * $rate['energy']), round($player->braveMax * $rate['brave'] + 0.5), round($player->healthMax * $rate['health']), $rate['will']];
        }

        return array_map(
            static fn (array $label, int $i): array => [...$label, (int) $rows['normal'][$i], (int) $rows['vip'][$i]],
            [['Energie', 'zap'], ['Lef', 'flame'], ['Leven', 'heart'], ['Wil', 'brain']],
            [0, 1, 2, 3],
        );
    }
}
