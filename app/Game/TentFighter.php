<?php

/**
 * Een tegenstander in de vechttent.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final readonly class TentFighter
{
    private function __construct(
        public int $id,
        public string $name,
        public string $description,
        public int $level,
        public string $weapon,
        public int $reward,
        public bool $isBeaten,
        private array $row,
    ) {
    }

    /** @return list<self> van zwak naar sterk */
    public static function all(int $playerId): array
    {
        return array_map(self::make(...), Db::all(self::sql('1') . ' ORDER BY t.level', [$playerId]));
    }

    public static function find(int $id, int $playerId): ?self
    {
        $row = Db::row(self::sql('t.id = ?'), [$playerId, $id]);

        return $row === null ? null : self::make($row);
    }

    public function fighter(): Fighter
    {
        $r = $this->row;

        return new Fighter(
            $this->name, (float) $r['strength'], (float) $r['agility'], (float) $r['guard_skill'], [ucfirst($this->weapon)],
            (float) $r['weapon_power'], '', (float) $r['armor_power'], (int) $r['health'], (int) $r['health'],
        );
    }

    /** Ervaring voor wie wint. */
    public function xp(): int
    {
        return max(5, intdiv($this->level ** 3, 2));
    }

    private static function sql(string $where): string
    {
        return "SELECT t.*, w.user_id IS NOT NULL AS is_beaten FROM tent_fighters t LEFT JOIN tent_wins w ON w.fighter_id = t.id AND w.user_id = ? WHERE {$where}";
    }

    private static function make(array $row): self
    {
        return new self(
            (int) $row['id'], $row['name'], $row['description'], (int) $row['level'], $row['weapon_name'], (int) $row['reward'], (bool) $row['is_beaten'], $row,
        );
    }
}
