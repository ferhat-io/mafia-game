<?php

/**
 * Blackjack tegen de bank, met een vers spel kaarten per hand.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game\Casino;

use App\Core\Db;
use App\Game\Player;

final class Blackjack
{
    private const array SUITS = ['S' => 'spade', 'H' => 'heart', 'D' => 'diamond', 'C' => 'club'];

    /** @return array{bet: int, deck: list<string>, hand: list<string>, dealer: list<string>}|null de lopende hand */
    public static function hand(int $playerId): ?array
    {
        $row = Db::row('SELECT * FROM casino_hands WHERE user_id = ?', [$playerId]);

        return $row === null ? null : self::read($row);
    }

    /** Punten van een hand; een aas telt voor 11 zolang dat past. */
    public static function points(array $cards): int
    {
        $points = 0;
        $aces = 0;
        foreach ($cards as $card) {
            $rank = substr($card, 0, -1);
            $points += match ($rank) {
                'A' => 11,
                'K', 'Q', 'J' => 10,
                default => (int) $rank,
            };
            $aces += $rank === 'A' ? 1 : 0;
        }
        while ($points > 21 && $aces-- > 0) {
            $points -= 10;
        }

        return $points;
    }

    /** @return array{string, string, bool} waarde, icoon en of de kaart rood is */
    public static function face(string $card): array
    {
        $suit = substr($card, -1);

        return [['J' => 'B', 'Q' => 'V', 'K' => 'H'][substr($card, 0, -1)] ?? substr($card, 0, -1), self::SUITS[$suit], $suit === 'H' || $suit === 'D'];
    }

    /** @return array{type: string, text: string} */
    public static function deal(int $playerId, int $bet): array
    {
        return Player::act($playerId, static function (Player $player) use ($bet): array {
            if (self::hand($player->id) !== null) {
                return ['type' => 'info', 'text' => 'Speel eerst je hand uit.'];
            }
            $no = House::refuses($player, 'blackjack', $bet);
            if ($no !== null) {
                return ['type' => 'info', 'text' => $no];
            }
            $deck = self::shuffled();
            $hand = [array_pop($deck), array_pop($deck)];
            $dealer = [array_pop($deck), array_pop($deck)];
            $made = Db::run('INSERT IGNORE INTO casino_hands (user_id, bet, deck, hand, dealer, created_at) VALUES (?, ?, ?, ?, ?, NOW())', [$player->id, $bet, implode(' ', $deck), implode(' ', $hand), implode(' ', $dealer)])->rowCount();
            if ($made === 0 || !$player->pay($bet)) {
                return ['type' => 'info', 'text' => 'Speel eerst je hand uit.'];
            }
            if (self::points($hand) === 21 || self::points($dealer) === 21) {
                return self::finish($player, ['bet' => $bet, 'deck' => $deck, 'hand' => $hand, 'dealer' => $dealer]);
            }

            return ['type' => 'info', 'text' => 'Je hebt ' . self::points($hand) . '. Nog een kaart of passen?'];
        });
    }

    /**
     * Speelt verder: nog een kaart, passen of verdubbelen.
     *
     * @return array{type: string, text: string}
     */
    public static function move(int $playerId, string $move): array
    {
        if (!in_array($move, ['kaart', 'passen', 'verdubbelen'], true)) {
            return ['type' => 'info', 'text' => 'Kies een kaart of pas.'];
        }

        return Player::act($playerId, static function (Player $player) use ($move): array {
            $row = Db::row('SELECT * FROM casino_hands WHERE user_id = ? FOR UPDATE', [$player->id]);
            if ($row === null) {
                return ['type' => 'info', 'text' => 'Je hebt geen kaarten. Zet eerst in.'];
            }
            $game = self::read($row);
            if ($move === 'verdubbelen') {
                if (count($game['hand']) !== 2 || !$player->pay($game['bet'])) {
                    return ['type' => 'info', 'text' => count($game['hand']) !== 2 ? 'Verdubbelen kan alleen met je eerste twee kaarten.' : 'Je hebt niet genoeg geld om te verdubbelen.'];
                }
                $game['bet'] *= 2;
            }
            if ($move !== 'passen') {
                $game['hand'][] = array_pop($game['deck']);
            }
            if ($move !== 'kaart' || self::points($game['hand']) >= 21) {
                return self::finish($player, $game);
            }
            Db::run('UPDATE casino_hands SET deck = ?, hand = ? WHERE user_id = ?', [implode(' ', $game['deck']), implode(' ', $game['hand']), $player->id]);

            return ['type' => 'info', 'text' => 'Je hebt ' . self::points($game['hand']) . '. Nog een kaart of passen?'];
        });
    }

    /** De bank speelt uit en er wordt afgerekend. */
    private static function finish(Player $player, array $game): array
    {
        ['bet' => $bet, 'deck' => $deck, 'hand' => $hand, 'dealer' => $dealer] = $game;
        $mine = self::points($hand);
        $natural = $mine === 21 && count($hand) === 2;
        if ($mine <= 21 && !$natural) {
            while (self::points($dealer) < (int) config('casino.blackjack.stand_on')) {
                $dealer[] = array_pop($deck);
            }
        }
        $bank = self::points($dealer);
        $bankNatural = $bank === 21 && count($dealer) === 2;

        [$type, $payout, $text] = match (true) {
            $mine > 21 => ['info', 0, "{$mine}, te veel. Je verliest " . cash($bet) . '.'],
            $natural && $bankNatural => ['info', $bet, 'Jullie hebben allebei blackjack. Je krijgt je inzet terug.'],
            $natural => ['good', $bet + (int) floor($bet * config('casino.blackjack.natural')), 'Blackjack! Je wint ' . cash(floor($bet * config('casino.blackjack.natural'))) . '.'],
            $bankNatural => ['info', 0, 'De bank heeft blackjack. Je verliest ' . cash($bet) . '.'],
            $bank > 21 => ['good', $bet * 2, "De bank heeft er {$bank}, te veel. Je wint " . cash($bet) . '.'],
            $mine > $bank => ['good', $bet * 2, "{$mine} tegen {$bank}. Je wint " . cash($bet) . '.'],
            $mine === $bank => ['info', $bet, "Allebei {$mine}. Je krijgt je inzet terug."],
            default => ['info', 0, "{$mine} tegen {$bank}. Je verliest " . cash($bet) . '.'],
        };
        $player->cash += $payout;
        Db::run('DELETE FROM casino_hands WHERE user_id = ?', [$player->id]);
        House::log($player->id, 'blackjack', $bet, $payout);

        return ['type' => $type, 'text' => $text, 'hand' => $hand, 'dealer' => $dealer, 'won' => $payout, 'bet' => $bet];
    }

    /** @return list<string> een geschud spel van 52 kaarten */
    private static function shuffled(): array
    {
        $deck = [];
        foreach (array_keys(self::SUITS) as $suit) {
            foreach (['A', '2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K'] as $rank) {
                $deck[] = $rank . $suit;
            }
        }
        for ($i = count($deck) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$deck[$i], $deck[$j]] = [$deck[$j], $deck[$i]];
        }

        return $deck;
    }

    private static function read(array $row): array
    {
        return ['bet' => (int) $row['bet'], 'deck' => explode(' ', $row['deck']), 'hand' => explode(' ', $row['hand']), 'dealer' => explode(' ', $row['dealer'])];
    }
}
