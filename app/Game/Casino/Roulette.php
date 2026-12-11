<?php

/**
 * Roulette met een nul: getal, kleur, even of oneven, helft en dozijn.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game\Casino;

use App\Game\Player;

final class Roulette
{
    /** Volgorde van de vakken op het wiel. */
    public const array POCKETS = [0, 32, 15, 19, 4, 21, 2, 25, 17, 34, 6, 27, 13, 36, 11, 30, 8, 23, 10, 5, 24, 16, 33, 1, 20, 14, 31, 9, 22, 18, 29, 7, 28, 12, 35, 3, 26];

    public const array BETS = ['rood' => 'Rood', 'zwart' => 'Zwart', 'even' => 'Even', 'oneven' => 'Oneven', 'laag' => '1 tot 18', 'hoog' => '19 tot 36', 'dozijn1' => '1 tot 12', 'dozijn2' => '13 tot 24', 'dozijn3' => '25 tot 36'];

    private const array RED = [1, 3, 5, 7, 9, 12, 14, 16, 18, 19, 21, 23, 25, 27, 30, 32, 34, 36];

    public static function color(int $number): string
    {
        return match (true) {
            $number === 0 => 'groen',
            in_array($number, self::RED, true) => 'rood',
            default => 'zwart',
        };
    }

    /** Uitbetaling maal de inzet, met de inzet erbij. */
    public static function pays(string $bet): int
    {
        return (int) config('casino.roulette.' . match (true) {
            ctype_digit($bet) => 'number',
            str_starts_with($bet, 'dozijn') => 'dozen',
            default => 'half',
        });
    }

    public static function isBet(string $bet): bool
    {
        return isset(self::BETS[$bet]) || (preg_match('/^(0|[1-9]\d?)$/', $bet) === 1 && (int) $bet <= 36);
    }

    public static function wins(string $bet, int $number): bool
    {
        return match (true) {
            ctype_digit($bet) => (int) $bet === $number,
            $number === 0 => false,
            default => match ($bet) {
                'rood', 'zwart' => self::color($number) === $bet,
                'even' => $number % 2 === 0,
                'oneven' => $number % 2 === 1,
                'laag' => $number <= 18,
                'hoog' => $number >= 19,
                'dozijn1' => $number <= 12,
                'dozijn2' => $number >= 13 && $number <= 24,
                'dozijn3' => $number >= 25,
                default => false,
            },
        };
    }

    public static function label(string $bet): string
    {
        return ctype_digit($bet) ? "nummer {$bet}" : lcfirst(self::BETS[$bet]);
    }

    /** @return array{type: string, text: string, number?: int, won?: int} */
    public static function play(int $playerId, string $bet, int $stake): array
    {
        if (!self::isBet($bet)) {
            return ['type' => 'info', 'text' => 'Kies eerst waarop je inzet.'];
        }

        return Player::act($playerId, static function (Player $player) use ($bet, $stake): array {
            $no = House::refuses($player, 'roulette', $stake);
            if ($no !== null || !$player->pay($stake)) {
                return ['type' => 'info', 'text' => $no];
            }
            $number = random_int(0, 36);
            $won = self::wins($bet, $number) ? $stake * self::pays($bet) : 0;
            $player->cash += $won;
            House::log($player->id, 'roulette', $stake, $won);
            $fell = "{$number}, " . self::color($number) . '. ';

            return ['type' => $won > 0 ? 'good' : 'info', 'text' => $fell . ($won > 0 ? 'Je wint ' . cash($won) . ' met ' . self::label($bet) . '!' : 'Je verliest ' . cash($stake) . ' op ' . self::label($bet) . '.'), 'number' => $number, 'won' => $won];
        });
    }
}
