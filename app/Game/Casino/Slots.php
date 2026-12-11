<?php

/**
 * Gokkast met drie rollen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game\Casino;

use App\Game\Player;

final class Slots
{
    /** Uitbetaling maal de inzet voor drie tekens. */
    public static function pays(array $reels): int
    {
        $symbols = config('casino.slots.symbols');
        if (count(array_unique($reels)) === 1) {
            return (int) $symbols[$reels[0]]['pays'];
        }

        return (array_count_values($reels)[config('casino.slots.pair')] ?? 0) === 2 ? (int) config('casino.slots.pair_pays') : 0;
    }

    /** @return array{won: float, returned: float} winkans en deel van de inzet dat terugkomt */
    public static function odds(): array
    {
        $symbols = config('casino.slots.symbols');
        $total = array_sum(array_column($symbols, 'weight'));
        $pair = $symbols[config('casino.slots.pair')]['weight'] / $total;
        $won = 3 * $pair ** 2 * (1 - $pair);
        $returned = $won * config('casino.slots.pair_pays');
        foreach ($symbols as $symbol) {
            $chance = ($symbol['weight'] / $total) ** 3;
            $won += $chance;
            $returned += $chance * $symbol['pays'];
        }

        return ['won' => $won, 'returned' => $returned];
    }

    /** @return array{type: string, text: string, reels?: list<string>, won?: int} */
    public static function play(int $playerId, int $bet): array
    {
        return Player::act($playerId, static function (Player $player) use ($bet): array {
            $no = House::refuses($player, 'gokkast', $bet);
            if ($no !== null || !$player->pay($bet)) {
                return ['type' => 'info', 'text' => $no];
            }
            $reels = [self::spin(), self::spin(), self::spin()];
            $won = $bet * self::pays($reels);
            $player->cash += $won;
            House::log($player->id, 'gokkast', $bet, $won);

            return ['type' => $won > 0 ? 'good' : 'info', 'text' => self::say($reels, $won, $bet), 'reels' => $reels, 'won' => $won];
        });
    }

    /** Een teken, volgens hoe vaak het op de rol staat. */
    private static function spin(): string
    {
        return Wheel::pick(array_map(static fn (array $s): int => (int) $s['weight'], config('casino.slots.symbols')));
    }

    private static function say(array $reels, int $won, int $bet): string
    {
        if ($won === 0) {
            return 'Niets. Je verliest ' . cash($bet) . '.';
        }
        $names = config('casino.slots.symbols');

        return (count(array_unique($reels)) === 1 ? 'Drie keer ' . lcfirst($names[$reels[0]]['name']) : 'Twee keer ' . lcfirst($names[config('casino.slots.pair')]['name'])) . '! Je wint ' . cash($won) . '.';
    }
}
