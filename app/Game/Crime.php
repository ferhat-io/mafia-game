<?php

/**
 * Een misdaad met zijn kans, opbrengst en risico.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final readonly class Crime
{
    private function __construct(
        public int $id,
        public int $groupId,
        public string $group,
        public string $icon,
        public string $name,
        public string $description,
        public int $brave,
        public int $cash,
        public ?string $loot,
        public int $jailMinutes,
        private array $row,
    ) {
    }

    /** @return list<self> */
    public static function all(): array
    {
        return array_map(self::make(...), Db::all(
            'SELECT c.*, g.name AS group_name, g.icon FROM crimes c JOIN crime_groups g ON g.id = c.group_id ORDER BY g.sort_order, c.brave_cost, c.id',
        ));
    }

    public static function find(int $id): ?self
    {
        $row = Db::row('SELECT c.*, g.name AS group_name, g.icon FROM crimes c JOIN crime_groups g ON g.id = c.group_id WHERE c.id = ?', [$id]);

        return $row === null ? null : self::make($row);
    }

    /** Slaagkans in procent. */
    public function chance(Player $player): int
    {
        return $player->will * (float) $this->row['will_factor'] + $player->level / (float) $this->row['level_divisor']
            |> floor(...)
            |> (static fn (float $v): int => (int) max(0, min(100, $v)));
    }

    public function reward(): string
    {
        return $this->loot ?? cash($this->cash);
    }

    /** Waarom de speler dit nu niet kan, of null als het wel kan. */
    public function locked(Player $player): ?string
    {
        return match (true) {
            $player->blocked !== null => $player->blocked['text'],
            $this->brave > $player->braveMax => 'Vanaf level ' . ($player->level + (int) ceil(($this->brave - $player->braveMax) / 2)),
            $this->brave > $player->brave => 'Nog ' . ($this->brave - $player->brave) . ' lef nodig',
            $this->chance($player) === 0 => 'Te weinig wil',
            default => null,
        };
    }

    /**
     * Pleegt de misdaad.
     *
     * @return array{Outcome, string}
     */
    public function commit(Player $player): array
    {
        $player->brave -= $this->brave;
        $roll = random_int(1, 100);

        if ($roll <= $this->chance($player)) {
            $outcome = Outcome::Success;
            $player->cash += $this->cash;
            $player->crimeXp += (int) $this->row['crime_xp'];
            $player->gainXp(max(1, intdiv($this->cash, 8)));
            if ($this->loot !== null) {
                Inventory::add($player->id, (int) $this->row['loot_item_id']);
            }
            $text = $this->row['success_text'];
        } elseif (random_int(1, 2) === 1) {
            $outcome = Outcome::Failed;
            $text = $this->row['fail_text'];
        } else {
            $outcome = Outcome::Jailed;
            $player->jail($this->jailMinutes, 'Opgepakt bij ' . $this->name);
            $text = $this->row['jail_text'];
        }

        Db::run(
            'INSERT INTO crime_attempts (user_id, crime_id, outcome, cash, created_at) VALUES (?, ?, ?, ?, NOW())',
            [$player->id, $this->id, $outcome->value, $outcome === Outcome::Success ? $this->cash : 0],
        );

        return [$outcome, $text];
    }

    private static function make(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['group_id'],
            $row['group_name'],
            $row['icon'],
            $row['name'],
            $row['description'],
            (int) $row['brave_cost'],
            (int) $row['cash_reward'],
            $row['loot'],
            (int) $row['jail_minutes'],
            $row,
        );
    }
}
