<?php

/**
 * Wat een speler draagt en met zijn voorwerpen doet.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class Gear
{
    /** Plek op het lichaam => kolom, label en icoon. */
    public const array SLOTS = [
        'wapen1' => ['weaponId', 'Wapen 1', 'sword'],
        'wapen2' => ['secondWeaponId', 'Wapen 2', 'swords'],
        'pantser' => ['armorId', 'Pantser', 'shield'],
    ];

    private const array STATS = [
        'energy' => 'energie', 'brave' => 'lef', 'will' => 'wil', 'health' => 'leven', 'cash' => 'geld', 'crystals' => 'kristallen',
        'strength' => 'kracht', 'agility' => 'snelheid', 'guardSkill' => 'verdediging', 'labour' => 'werkkracht', 'iq' => 'IQ', 'robSkill' => 'roofkunst',
    ];

    /** @return array<string, ?Item> plek => voorwerp */
    public static function worn(Player $player): array
    {
        return array_map(static fn (array $slot): ?Item => $player->{$slot[0]} === null ? null : Item::find($player->{$slot[0]}), self::SLOTS);
    }

    /**
     * Kracht van een voorwerp tegenover wat de speler draagt.
     *
     * @param array<string, ?Item> $worn
     *
     * @return array{int, string}|null verschil en uitleg
     */
    public static function compare(Item $item, array $worn): ?array
    {
        if ($item->armorPower > 0) {
            $now = $worn['pantser'];
            $diff = $item->armorPower - ($now->armorPower ?? 0);
        } elseif ($item->weaponPower > 0) {
            $weapons = array_filter([$worn['wapen1'], $worn['wapen2']]);
            usort($weapons, static fn (Item $a, Item $b): int => $b->weaponPower <=> $a->weaponPower);
            $now = $weapons[0] ?? null;
            $diff = $item->weaponPower - ($now->weaponPower ?? 0);
        } else {
            return null;
        }

        return [$diff, match (true) {
            $now === null => 'je draagt nu niets',
            $now->id === $item->id => 'dit draag je al',
            $diff === 0 => "even sterk als je {$now->name}",
            $diff > 0 => num($diff) . " sterker dan je {$now->name}",
            default => num(-$diff) . " zwakker dan je {$now->name}",
        }];
    }

    /** @return array{string, string} soort melding en tekst */
    public static function wear(int $playerId, int $itemId, string $slot): array
    {
        $item = Item::find($itemId);
        if ($item === null || !isset(self::SLOTS[$slot])) {
            return ['info', 'Kies eerst wat je wil aandoen.'];
        }
        if (($slot === 'pantser' ? $item->armorPower : $item->weaponPower) === 0) {
            return ['info', "{$item->name} kan je daar niet dragen."];
        }
        [$property, $label] = self::SLOTS[$slot];

        return Player::act($playerId, static function (Player $player) use ($item, $property, $label): array {
            if (!Inventory::remove($player->id, $item->id)) {
                return ['info', "Je hebt geen {$item->name} in je inventaris."];
            }
            if ($player->$property !== null) {
                Inventory::add($player->id, $player->$property);
            }
            $player->$property = $item->id;

            return ['good', "Je draagt nu {$item->name} als " . lcfirst($label) . '.'];
        });
    }

    /** @return array{string, string} */
    public static function takeOff(int $playerId, string $slot): array
    {
        if (!isset(self::SLOTS[$slot])) {
            return ['info', 'Kies eerst wat je wil uitdoen.'];
        }
        $property = self::SLOTS[$slot][0];

        return Player::act($playerId, static function (Player $player) use ($property): array {
            if ($player->$property === null) {
                return ['info', 'Daar draag je niets.'];
            }
            $item = Item::find($player->$property);
            Inventory::add($player->id, $player->$property);
            $player->$property = null;

            return ['good', "{$item->name} zit weer in je inventaris."];
        });
    }

    /** @return array{string, string} */
    public static function use(int $playerId, int $itemId): array
    {
        $item = Item::find($itemId);
        if ($item === null || !$item->isUsable()) {
            return ['info', 'Dat kan je niet gebruiken.'];
        }

        return Player::act($playerId, static function (Player $player) use ($item): array {
            $after = clone $player;
            $item->applyTo($after);
            $gains = [];
            foreach (array_unique(array_column($item->effects, 'stat')) as $stat) {
                $change = isset(self::STATS[$stat]) ? round($after->$stat - $player->$stat, 2) : 0;
                if ($change != 0) {
                    $gains[] = ($change > 0 ? '+' : '') . num($change) . ' ' . self::STATS[$stat];
                }
            }
            if ($gains === []) {
                return ['info', "{$item->name} helpt je nu niet: " . (self::STATS[$item->effects[0]['stat']] ?? 'dat') . ' is al vol.'];
            }
            if (!Inventory::remove($player->id, $item->id)) {
                return ['info', "Je hebt geen {$item->name} in je inventaris."];
            }
            $item->applyTo($player);

            return ['good', "{$item->name} gebruikt: " . implode(', ', $gains) . '.'];
        });
    }

    /** @return array{string, string} */
    public static function sell(int $playerId, int $itemId, int $quantity): array
    {
        $item = Item::find($itemId);
        if ($item === null || $quantity < 1) {
            return ['info', 'Kies hoeveel je wil verkopen.'];
        }
        if ($item->sellPrice === 0) {
            return ['info', "Geen enkele winkel koopt {$item->name}. Probeer de marktplaats."];
        }

        return Player::act($playerId, static function (Player $player) use ($item, $quantity): array {
            if (!Inventory::remove($player->id, $item->id, $quantity)) {
                return ['info', "Zoveel {$item->name} heb je niet."];
            }
            $total = $item->sellPrice * $quantity;
            $player->cash += $total;
            Trade::log($player->id, 'shop_sell', $item->id, $quantity, $total);

            return ['good', Trade::count($quantity, $item->name) . ' verkocht voor ' . cash($total) . '.'];
        });
    }

    /** @return array{string, string} */
    public static function give(int $playerId, int $itemId, int $quantity, string $name): array
    {
        $item = Item::find($itemId);
        $to = Db::row('SELECT id, username, role FROM users WHERE username = ?', [$name]);
        if ($item === null || $quantity < 1) {
            return ['info', 'Kies hoeveel je wil weggeven.'];
        }
        if ($to === null || $to['role'] === 'npc') {
            return ['info', $name === '' ? 'Aan wie wil je het geven?' : "Geen speler gevonden met de naam {$name}."];
        }
        if ((int) $to['id'] === $playerId) {
            return ['info', 'Dat heb je zelf al.'];
        }

        return Player::actBoth($playerId, (int) $to['id'], static function (Player $from, Player $to) use ($item, $quantity): array {
            if (!Inventory::remove($from->id, $item->id, $quantity)) {
                return ['info', "Zoveel {$item->name} heb je niet."];
            }
            $what = Trade::count($quantity, $item->name);
            Inventory::add($to->id, $item->id, $quantity);
            Trade::transfer('item', $from->id, $to->id, $quantity, $item->id);
            Player::event($to->id, 'gift', "{$from->name} gaf je {$what}.");

            return ['good', "Je gaf {$what} aan {$to->name}."];
        });
    }
}
