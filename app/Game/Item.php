<?php

/**
 * Een voorwerp met zijn prijs, kracht en werking.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final readonly class Item
{
    private const array LABELS = [
        'energy' => 'energie', 'brave' => 'lef', 'will' => 'wil', 'health' => 'leven', 'cash' => 'geld', 'crystals' => 'kristallen',
        'strength' => 'kracht', 'agility' => 'snelheid', 'guardSkill' => 'verdediging', 'labour' => 'werkkracht', 'iq' => 'IQ', 'robSkill' => 'roofkunst',
    ];

    /** @param list<array{stat: string, amount: int, unit: string}> $effects */
    private function __construct(
        public int $id,
        public int $typeId,
        public string $type,
        public string $icon,
        public string $name,
        public string $description,
        public int $buyPrice,
        public int $sellPrice,
        public bool $isBuyable,
        public int $weaponPower,
        public int $armorPower,
        public array $effects,
    ) {
    }

    public static function find(int $id): ?self
    {
        return array_first(self::where('i.id = ?', [$id]));
    }

    /** @return list<self> */
    public static function all(): array
    {
        return self::where('1');
    }

    /** @return list<self> Voorwerpen die voldoen aan een SQL-voorwaarde (i = items, t = item_types). */
    public static function where(string $condition, array $params = []): array
    {
        $rows = Db::all("SELECT i.*, t.name AS type_name, t.icon FROM items i JOIN item_types t ON t.id = i.type_id WHERE {$condition} ORDER BY t.id, GREATEST(i.buy_price, i.sell_price), i.name", $params);
        $effects = [];
        foreach (Db::all('SELECT item_id, stat, amount, unit FROM item_effects') as $effect) {
            $effects[$effect['item_id']][] = ['stat' => $effect['stat'], 'amount' => (int) $effect['amount'], 'unit' => $effect['unit']];
        }

        return array_map(static fn (array $r): self => new self(
            (int) $r['id'], (int) $r['type_id'], $r['type_name'], $r['icon'], $r['name'], $r['description'], (int) $r['buy_price'],
            (int) $r['sell_price'], (bool) $r['is_buyable'], (int) $r['weapon_power'], (int) $r['armor_power'], $effects[$r['id']] ?? [],
        ), $rows);
    }

    public function isUsable(): bool
    {
        return $this->effects !== [];
    }

    /** Wat het voorwerp doet, in een korte zin. */
    public function power(): string
    {
        $parts = array_map(static fn (array $f): string => ($f['amount'] > 0 ? '+' : '') . num($f['amount']) . ($f['unit'] === 'percent' ? '% ' : ' ') . (self::LABELS[$f['stat']] ?? $f['stat']), $this->effects);
        if ($this->weaponPower > 0) {
            $parts[] = num($this->weaponPower) . ' aanval';
        }
        if ($this->armorPower > 0) {
            $parts[] = num($this->armorPower) . ' pantser';
        }

        return implode(', ', $parts);
    }

    /** Past de werking toe op de speler (binnen Player::act). */
    public function applyTo(Player $player): void
    {
        $max = ['energy' => 'energyMax', 'brave' => 'braveMax', 'will' => 'willMax', 'health' => 'healthMax'];
        foreach ($this->effects as ['stat' => $stat, 'amount' => $amount, 'unit' => $unit]) {
            if (!isset(self::LABELS[$stat])) {
                continue;
            }
            $cap = isset($max[$stat]) ? $player->{$max[$stat]} : null;
            $change = $unit === 'percent' ? ($cap ?? $player->$stat) * $amount / 100 : $amount;
            $value = max(0, $player->$stat + $change);
            // Nooit boven het maximum, maar ook niet terug als de speler er al boven zat.
            $value = $cap === null ? $value : min($value, max($cap, $player->$stat));
            $player->$stat = is_int($player->$stat) ? (int) round($value) : $value;
        }
    }
}
