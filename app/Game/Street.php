<?php

/**
 * De achterbuurt doorzoeken.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class Street
{
    /** @return array<string, array> plekken met hun risico in procent */
    public static function places(): array
    {
        return array_map(static fn (array $p): array => [...$p, 'risk' => (int) round(($p['odds']['jail'] + $p['odds']['hospital']) / array_sum($p['odds']) * 100)], config('straat.street.places'));
    }

    /**
     * Doorzoekt een plek (binnen Player::act).
     *
     * @return array{string, string} afloop en tekst
     */
    public static function search(Player $player, string $key): array
    {
        $place = config("straat.street.places.{$key}");
        $player->streetTurns--;
        $outcome = self::draw($place['odds']);
        $item = $outcome === 'item' ? self::randomItem() : null;
        if ($outcome === 'item' && $item === null) {
            $outcome = 'nothing';
        }
        $stories = config("straat.street.stories.{$key}.{$outcome}");
        $story = $stories[array_rand($stories)];
        $amount = 0;

        switch ($outcome) {
            case 'cash':
                $amount = random_int(...$place['cash']) + $player->level * config("straat.street.cash_level.{$key}");
                $player->cash += $amount;
                $story .= ' Je vindt ' . cash($amount) . '.';
                break;
            case 'item':
                $amount = 1;
                Inventory::add($player->id, $item->id);
                $story .= " Gevonden: {$item->name}.";
                break;
            case 'crystals':
                $amount = random_int(1, 3);
                $player->crystals += $amount;
                $story .= $amount === 1 ? ' Je vindt een kristal.' : " Je vindt {$amount} kristallen.";
                break;
            case 'jail':
                $amount = random_int(...config('straat.street.jail_minutes'));
                $player->jail($amount, 'Opgepakt in de achterbuurt');
                $story .= " Je zit {$amount} minuten in de cel.";
                break;
            case 'hospital':
                $amount = random_int(...config('straat.street.hospital_minutes'));
                $player->health = max(1, (int) round($player->health * 0.7));
                $player->hospital($amount, 'Gewond in de achterbuurt');
                $story .= " Je ligt {$amount} minuten in het ziekenhuis.";
                break;
        }
        Db::run(
            'INSERT INTO street_searches (user_id, place, outcome, amount, message, created_at) VALUES (?, ?, ?, ?, ?, NOW())',
            [$player->id, $key, $outcome, $amount, $story],
        );

        return [$outcome, $story];
    }

    /** @return array{cash: int, items: int, crystals: int} buit van vandaag */
    public static function today(int $playerId): array
    {
        return array_map(intval(...), Db::row(
            "SELECT COALESCE(SUM(IF(outcome = 'cash', amount, 0)), 0) AS cash, COALESCE(SUM(outcome = 'item'), 0) AS items, COALESCE(SUM(IF(outcome = 'crystals', amount, 0)), 0) AS crystals
             FROM street_searches WHERE user_id = ? AND created_at >= ?",
            [$playerId, date('Y-m-d 00:00:00')],
        ));
    }

    /** @return list<array> */
    public static function recent(int $playerId, int $limit = 6): array
    {
        return Db::all("SELECT * FROM street_searches WHERE user_id = ? ORDER BY id DESC LIMIT {$limit}", [$playerId]);
    }

    /** Geeft iedereen elke nieuwe dag weer zijn beurten. */
    public static function refill(): void
    {
        $last = Db::value("SELECT ran_at FROM cron_runs WHERE name = 'straat.laatste-dag'");
        if ($last !== null && substr($last, 0, 10) === date('Y-m-d')) {
            return;
        }
        Db::run("INSERT INTO cron_runs (name, ran_at) VALUES ('straat.laatste-dag', NOW()) ON DUPLICATE KEY UPDATE ran_at = NOW()");
        Db::run('UPDATE players SET street_turns = ? WHERE street_turns < ?', [config('straat.street.turns'), config('straat.street.turns')]);
        Db::run('DELETE FROM street_searches WHERE created_at < NOW() - INTERVAL 30 DAY');
    }

    private static function randomItem(): ?Item
    {
        return array_first(Item::where('i.name = ?', [self::draw(config('straat.street.items'))]));
    }

    /** Trekt een sleutel naargelang zijn gewicht. */
    private static function draw(array $weights): string
    {
        $roll = random_int(1, array_sum($weights));
        foreach ($weights as $key => $weight) {
            $roll -= $weight;
            if ($roll <= 0) {
                return $key;
            }
        }

        return (string) array_key_last($weights);
    }
}
