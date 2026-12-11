<?php

/**
 * Reizen tussen steden met het vliegtuig, de trein of de auto.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class Travel
{
    /** Manier => [naam, icoon, zo reis je]. */
    public const array WAYS = [
        'plane' => ['Vliegtuig', 'plane', 'met het vliegtuig'],
        'train' => ['Trein', 'train-front', 'met de trein'],
        'car' => ['Auto', 'car', 'met de auto'],
    ];

    /** @return list<array{id: int, name: string, description: string, level: int, minutes: int, people: int}> */
    public static function cities(): array
    {
        return array_map(
            static fn (array $r): array => ['id' => (int) $r['id'], 'name' => $r['name'], 'description' => $r['description'], 'level' => (int) $r['min_level'], 'minutes' => (int) $r['travel_minutes'], 'people' => (int) $r['people']],
            Db::all("SELECT c.*, (SELECT COUNT(*) FROM players p JOIN users u ON u.id = p.user_id WHERE p.city_id = c.id AND u.role <> 'npc') AS people FROM cities c ORDER BY c.min_level, c.id"),
        );
    }

    public static function price(string $way): int
    {
        return (int) config("werk.travel.{$way}.price");
    }

    /** Reistijd in minuten; de terugweg duurt even lang als de heenweg. */
    public static function minutes(array $from, array $to, string $way): int
    {
        return max(1, $from['minutes'], $to['minutes']) * (int) config("werk.travel.{$way}.time");
    }

    /** @return array{string, string} */
    public static function go(Player $player, int $cityId, string $way): array
    {
        $cities = array_column(self::cities(), null, 'id');
        $to = $cities[$cityId] ?? null;
        if ($to === null || !isset(self::WAYS[$way])) {
            return ['info', 'Kies een stad en hoe je wil reizen.'];
        }
        if ($player->blocked !== null) {
            return ['info', $player->blocked['text'] . '. Je kan nu niet weg.'];
        }
        if ($to['id'] === $player->cityId) {
            return ['info', "Je bent al in {$to['name']}."];
        }
        if ($player->level < $to['level']) {
            return ['info', "{$to['name']} kan pas vanaf level {$to['level']}."];
        }
        if (!$player->pay(self::price($way))) {
            return ['info', 'Je komt nog ' . cash(self::price($way) - $player->cash) . ' tekort voor een ticket.'];
        }
        $minutes = self::minutes($cities[$player->cityId], $to, $way);
        $player->cityId = $to['id'];
        $player->travelUntil = date('Y-m-d H:i:s', time() + $minutes * 60);

        return ['good', "Je vertrekt naar {$to['name']} " . self::WAYS[$way][2] . ". Over {$minutes} " . ($minutes === 1 ? 'minuut' : 'minuten') . ' ben je er.'];
    }
}
