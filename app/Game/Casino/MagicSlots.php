<?php

/**
 * Magische kasten: elke inzet vult een pot die een speler in een keer wint.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game\Casino;

use App\Core\Db;
use App\Game\Player;

final class MagicSlots
{
    /** @return array<string, array> kasten met hun pot en laatste winnaar */
    public static function machines(): array
    {
        $pots = array_column(Db::all('SELECT j.*, u.username AS winner FROM casino_jackpots j LEFT JOIN users u ON u.id = j.winner_id'), null, 'machine');

        $machines = [];
        foreach (config('casino.magic.machines') as $key => $machine) {
            $machines[$key] = $machine + ($pots[$key] ?? ['pot' => self::seed($machine), 'winner' => null, 'won_amount' => 0, 'won_at' => null]);
        }

        return $machines;
    }

    /** Een op hoeveel keer spelen valt de pot. */
    public static function oneIn(): int
    {
        return (int) round(729 / count(config('casino.magic.wins')));
    }

    /** @return array{type: string, text: string, digits?: string, won?: int} */
    public static function play(int $playerId, string $key): array
    {
        $machine = config('casino.magic.machines')[$key] ?? null;
        if ($machine === null) {
            return ['type' => 'info', 'text' => 'Die kast staat er niet.'];
        }

        return Player::act($playerId, static function (Player $player) use ($key, $machine): array {
            $stake = (int) $machine['stake'];
            if (!$player->pay($stake)) {
                return ['type' => 'info', 'text' => 'Je hebt ' . cash($stake) . ' op zak nodig voor deze kast.'];
            }
            $pot = Db::value('SELECT pot FROM casino_jackpots WHERE machine = ? FOR UPDATE', [$key]);
            if ($pot === null) {
                $pot = self::seed($machine);
                Db::run('INSERT INTO casino_jackpots (machine, pot) VALUES (?, ?)', [$key, $pot]);
            }
            $pot = (int) $pot + (int) round($stake * config('casino.magic.pot_share'));
            $digits = random_int(1, 9) . '' . random_int(1, 9) . random_int(1, 9);
            $won = in_array($digits, config('casino.magic.wins'), true) ? $pot : 0;
            House::log($player->id, 'magisch', $stake, $won);

            if ($won === 0) {
                Db::run('UPDATE casino_jackpots SET pot = ? WHERE machine = ?', [$pot, $key]);

                return ['type' => 'info', 'text' => "{$digits}. Je " . cash($stake) . ' zit nu in de pot.', 'digits' => $digits, 'won' => 0];
            }
            $player->cash += $won;
            Db::run('UPDATE casino_jackpots SET pot = ?, winner_id = ?, won_amount = ?, won_at = NOW() WHERE machine = ?', [self::seed($machine), $player->id, $won, $key]);
            Player::event($player->id, 'crown', 'Je won de pot van de ' . lcfirst($machine['name']) . ': ' . cash($won) . '.');

            return ['type' => 'good', 'text' => "{$digits}! De hele pot is voor jou: " . cash($won) . '.', 'digits' => $digits, 'won' => $won];
        });
    }

    private static function seed(array $machine): int
    {
        return (int) $machine['stake'] * (int) config('casino.magic.seed');
    }
}
