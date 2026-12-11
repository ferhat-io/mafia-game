<?php

/**
 * Gedeeld door alle spelen: inzetlimiet, logboek en de stand van vandaag.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game\Casino;

use App\Core\Db;
use App\Game\Player;

final class House
{
    /** Hoogste inzet voor deze speler. */
    public static function maxBet(Player $player, string $game): int
    {
        return $player->level * (int) config("casino.max_bet.{$game}");
    }

    /** Waarom een inzet niet kan, of null. */
    public static function refuses(Player $player, string $game, int $bet): ?string
    {
        $max = self::maxBet($player, $game);

        return match (true) {
            $bet < 1 => 'Zet minstens $1 in.',
            $bet > $max => 'Je mag op level ' . $player->level . ' hoogstens ' . cash($max) . ' inzetten.',
            $bet > $player->cash => 'Je hebt maar ' . cash($player->cash) . ' op zak.',
            default => null,
        };
    }

    public static function log(int $playerId, string $game, int $bet, int $payout): void
    {
        Db::run('INSERT INTO casino_plays (user_id, game, bet, payout, created_at) VALUES (?, ?, ?, ?, NOW())', [$playerId, $game, $bet, $payout]);
    }

    /** @return array{plays: int, bet: int, payout: int} wat de speler vandaag deed */
    public static function today(int $playerId, ?string $game = null): array
    {
        return array_map(intval(...), Db::row(
            'SELECT COUNT(*) AS plays, COALESCE(SUM(bet), 0) AS bet, COALESCE(SUM(payout), 0) AS payout FROM casino_plays WHERE user_id = ? AND created_at >= CURDATE()' . ($game === null ? '' : ' AND game = ?'),
            $game === null ? [$playerId] : [$playerId, $game],
        ));
    }

    /** Winst of verlies van vandaag, met teken. */
    public static function balance(int $playerId): string
    {
        $today = self::today($playerId);
        $sum = $today['payout'] - $today['bet'];

        return ($sum < 0 ? '-' : ($sum > 0 ? '+' : '')) . cash(abs($sum));
    }

    /** Aandeel van het huis in procent, met een cijfer na de komma. */
    public static function edge(float $returned): string
    {
        return number_format((1 - $returned) * 100, 1, ',', '.') . '%';
    }
}
