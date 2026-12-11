<?php

/**
 * Geld en kristallen sturen naar een andere speler.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class MoneyTransfer
{
    /**
     * @param string $kind cash of crystals
     * @return array{string, string}
     */
    public static function send(Player $from, Player $to, string $kind, int $amount): array
    {
        if ($amount < 1) {
            return ['info', 'Vul in hoeveel je wil sturen.'];
        }
        if ($amount > $from->$kind) {
            return ['info', $kind === 'cash' ? 'Zoveel geld heb je niet op zak.' : 'Zoveel kristallen heb je niet.'];
        }
        $from->$kind -= $amount;
        $to->$kind += $amount;
        self::log($kind, $from, $to, $amount);
        $what = self::text($kind, $amount);
        Player::event($to->id, $kind === 'cash' ? 'banknote' : 'gem', "{$from->name} stuurde je {$what}.");

        return ['good', "Je stuurde {$what} naar {$to->name}."];
    }

    public static function log(string $kind, Player $from, Player $to, int $amount): void
    {
        Db::run(
            'INSERT INTO transfers (kind, from_id, to_id, amount, from_ip, to_ip, created_at) VALUES (?, ?, ?, ?, ?, (SELECT last_ip FROM users WHERE id = ?), NOW())',
            [$kind, $from->id, $to->id, $amount, $_SERVER['REMOTE_ADDR'] ?? '', $to->id],
        );
    }

    /** @return list<array> Wat deze speler het laatst verstuurde. */
    public static function recent(int $playerId, int $limit = 5): array
    {
        return Db::all(
            "SELECT t.kind, t.amount, t.created_at, u.username FROM transfers t JOIN users u ON u.id = t.to_id
             WHERE t.from_id = ? AND t.kind IN ('cash', 'crystals') ORDER BY t.id DESC LIMIT {$limit}",
            [$playerId],
        );
    }

    /** Bedrag met eenheid: $500 of 3 kristallen. */
    public static function text(string $kind, int $amount): string
    {
        return match (true) {
            $kind !== 'crystals' => cash($amount),
            $amount === 1 => '1 kristal',
            default => num($amount) . ' kristallen',
        };
    }
}
