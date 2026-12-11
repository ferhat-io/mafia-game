<?php

/**
 * Geluksdoos van de man in het steegje: een paar per dag.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game\Casino;

use App\Core\Db;
use App\Game\{Inventory, Item, Player, Trade};

final class LuckyBox
{
    /** Hoeveel dozen de speler vandaag nog mag openen. */
    public static function left(int $playerId): int
    {
        return max(0, (int) config('casino.box.per_day') - House::today($playerId, 'geluksdoos')['plays']);
    }

    /** @return array<string, float> soort => kans in procent */
    public static function odds(): array
    {
        $weights = self::weights();

        return array_map(static fn (int $w): float => $w / array_sum($weights) * 100, $weights);
    }

    /** @return array{type: string, text: string, prize?: string} */
    public static function play(int $playerId): array
    {
        return Player::act($playerId, static function (Player $player): array {
            $price = (int) config('casino.box.price');
            if (self::left($player->id) === 0) {
                return ['type' => 'info', 'text' => 'Je dozen voor vandaag zijn op. Kom morgen terug.'];
            }
            if (!$player->pay($price)) {
                return ['type' => 'info', 'text' => 'Een doos kost ' . cash($price) . '. ' . Trade::short($player, $price) . '.'];
            }
            $prize = Wheel::pick(self::weights());
            $cash = $player->cash;
            [$type, $text] = self::give($player, $prize, config("casino.box.prizes.{$prize}"));
            House::log($player->id, 'geluksdoos', $price, max(0, $player->cash - $cash));

            return ['type' => $type, 'text' => $text, 'prize' => $prize];
        });
    }

    /** @return array<string, int> */
    private static function weights(): array
    {
        return array_map(static fn (array $prize): int => (int) $prize['weight'], config('casino.box.prizes'));
    }

    /** @return array{string, string} */
    private static function give(Player $player, string $prize, array $rule): array
    {
        if ($prize === 'cash') {
            $cash = random_int((int) $rule['min'], (int) $rule['max']);
            $player->cash += $cash;

            return ['good', 'Een rol biljetten: ' . cash($cash) . '.'];
        }
        if ($prize === 'crystals') {
            $crystals = random_int((int) $rule['min'], (int) $rule['max']);
            $player->crystals += $crystals;

            return ['good', 'Iets blinkt: ' . Trade::price($crystals, 'crystals') . '.'];
        }
        if ($prize === 'item') {
            $item = array_first(Item::where('i.name = ?', [Wheel::pick(config('casino.box.items'))]));
            if ($item !== null) {
                Inventory::add($player->id, $item->id);

                return ['good', "Een voorwerp: {$item->name}. Het zit in je inventaris."];
            }
        }
        if ($prize === 'thief') {
            $stolen = min(intdiv($player->cash * (int) $rule['percent'], 100), (int) $rule['max']);
            if ($stolen > 0 && $player->pay($stolen)) {
                return ['bad', 'Terwijl je kijkt, rolt de man je zakken. Je verliest nog ' . cash($stolen) . '.'];
            }
        }

        return ['info', 'De doos is leeg.'];
    }
}
