<?php

/**
 * Stemsites met een beloning per dag.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final readonly class VoteSite
{
    private function __construct(
        public string $key,
        public string $name,
        public string $url,
        public array $reward,
    ) {
    }

    /** @return list<self> */
    public static function all(): array
    {
        $sites = [];
        foreach (config('gemeenschap.vote_sites', []) as $key => $site) {
            if (preg_match('#^https?://#', $site['url'] ?? '') === 1) {
                $sites[] = new self((string) $key, $site['name'] ?? (string) $key, $site['url'], $site['reward'] ?? []);
            }
        }

        return $sites;
    }

    public static function find(string $key): ?self
    {
        return array_find(self::all(), static fn (self $s): bool => $s->key === $key);
    }

    /** @return list<string> Sites waar de speler vandaag al stemde. */
    public static function claimedToday(int $playerId): array
    {
        return array_column(Db::all('SELECT site FROM vote_claims WHERE user_id = ? AND claimed_on = ?', [$playerId, date('Y-m-d')]), 'site');
    }

    /** De beloning in woorden, bijvoorbeeld "$300" of "20% energie". */
    public function rewardText(): string
    {
        $parts = [];
        foreach ($this->reward as $kind => $value) {
            $parts[] = match ($kind) {
                'cash' => cash($value),
                'crystals' => num($value) . ((int) $value === 1 ? ' kristal' : ' kristallen'),
                'energy' => "{$value}% energie",
                'brave' => "{$value}% lef",
                'will' => "{$value}% wil",
                'item' => Item::find((int) $value)?->name ?? '',
                default => '',
            };
        }

        return implode(' en ', array_filter($parts)) ?: 'Geen beloning';
    }

    /** Geeft de beloning van vandaag (binnen Player::act); false als die al gegeven is. */
    public function claim(Player $player): bool
    {
        $new = Db::run('INSERT IGNORE INTO vote_claims (user_id, site, claimed_on, created_at) VALUES (?, ?, ?, NOW())', [$player->id, $this->key, date('Y-m-d')])->rowCount() === 1;
        if (!$new) {
            return false;
        }
        foreach ($this->reward as $kind => $value) {
            $value = (int) $value;
            match ($kind) {
                'cash' => $player->cash += $value,
                'crystals' => $player->crystals += $value,
                'energy' => $player->energy = self::refill($player->energy, $player->energyMax, $value),
                'brave' => $player->brave = self::refill($player->brave, $player->braveMax, $value),
                'will' => $player->will = self::refill($player->will, $player->willMax, $value),
                'item' => Item::find($value) !== null ? Inventory::add($player->id, $value) : null,
                default => null,
            };
        }

        return true;
    }

    private static function refill(int $now, int $max, int $percent): int
    {
        return max($now, min($max, $now + (int) round($max * $percent / 100)));
    }
}
