<?php

/**
 * Iemand in een gevecht: eigenschappen, wapens en pantser.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

final readonly class Fighter
{
    /** @param list<string> $weapons */
    public function __construct(
        public string $name,
        public float $strength,
        public float $agility,
        public float $guard,
        public array $weapons,
        public float $weaponPower,
        public string $armor,
        public float $armorPower,
        public int $health,
        public int $healthMax,
    ) {
    }

    public static function fromPlayer(Player $player): self
    {
        $ids = array_filter([$player->weaponId, $player->secondWeaponId, $player->armorId]);
        $items = $ids === [] ? [] : array_column(Item::where('i.id IN (' . implode(',', $ids) . ')'), null, 'id');
        $weapons = array_values(array_filter([$items[(int) $player->weaponId] ?? null, $items[(int) $player->secondWeaponId] ?? null]));
        usort($weapons, static fn (Item $a, Item $b): int => $b->weaponPower <=> $a->weaponPower);
        $armor = $items[(int) $player->armorId] ?? null;

        return new self(
            $player->name, $player->strength, $player->agility, $player->guardSkill,
            array_map(static fn (Item $i): string => $i->name, $weapons),
            ($weapons[0]->weaponPower ?? 0) + ($weapons[1]->weaponPower ?? 0) * config('straat.fight.second_weapon'),
            $armor->name ?? 'Geen', $armor->armorPower ?? 0,
            $player->health, $player->healthMax,
        );
    }

    /** Aanvalskracht: kracht maal wapen. */
    public function attack(): float
    {
        return max(1, $this->strength) * (config('straat.fight.bare_power') + $this->weaponPower);
    }

    /** Weerstand: verdediging maal pantser. */
    public function defence(): float
    {
        return max(1, $this->guard) * (config('straat.fight.bare_power') + $this->armorPower);
    }
}
