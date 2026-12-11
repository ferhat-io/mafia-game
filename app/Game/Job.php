<?php

/**
 * Banen: solliciteren, promotie, ontslag en loon per dag.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final readonly class Job
{
    /** @param list<JobRank> $ranks van laag naar hoog loon */
    private function __construct(
        public int $id,
        public string $name,
        public string $icon,
        public string $boss,
        public string $description,
        public array $ranks,
    ) {
    }

    /** @return list<self> */
    public static function all(): array
    {
        $ranks = [];
        foreach (Db::all('SELECT * FROM job_ranks ORDER BY wage') as $row) {
            $ranks[$row['job_id']][] = JobRank::make($row);
        }

        return array_map(
            static fn (array $r): self => new self((int) $r['id'], $r['name'], $r['icon'], $r['boss'], $r['description'], $ranks[$r['id']]),
            array_filter(Db::all('SELECT * FROM jobs ORDER BY sort_order, id'), static fn (array $r): bool => isset($ranks[$r['id']])) |> array_values(...),
        );
    }

    public static function find(int $id): ?self
    {
        return array_find(self::all(), static fn (self $j): bool => $j->id === $id);
    }

    /** Baan van de speler. */
    public static function of(Player $player): ?self
    {
        return array_find(self::all(), static fn (self $j): bool => $j->rank($player) !== null);
    }

    /** Rang van de speler in deze baan. */
    public function rank(Player $player): ?JobRank
    {
        return array_find($this->ranks, static fn (JobRank $r): bool => $r->id === $player->jobRankId);
    }

    /** Hoogste rang waarvoor de speler goed genoeg is. */
    public function best(Player $player): ?JobRank
    {
        return array_find(array_reverse($this->ranks), static fn (JobRank $r): bool => $r->locked($player) === null);
    }

    /** Wanneer het volgende loon komt. */
    public static function nextPay(Player $player): string
    {
        $paid = Db::value('SELECT paid_at FROM job_contracts WHERE user_id = ?', [$player->id]);

        return date('Y-m-d H:i:s', ($paid === null ? time() : strtotime($paid)) + 86400);
    }

    /** @return array{string, string} */
    public function apply(Player $player): array
    {
        $first = array_first($this->ranks);
        $reason = Work::busy($player) ?? $first->locked($player);
        if ($reason !== null) {
            return ['info', rtrim("Dat lukt niet. {$reason}", '.') . '.'];
        }
        $player->jobRankId = $first->id;
        Db::run('REPLACE INTO job_contracts (user_id, started_at, paid_at) VALUES (?, NOW(), NOW())', [$player->id]);

        return ['good', "Je bent aangenomen bij {$this->name} als " . lcfirst($first->name) . '. Morgen krijg je je eerste loon.'];
    }

    /** @return array{string, string} */
    public static function promote(Player $player): array
    {
        $job = self::of($player);
        if ($job === null) {
            return ['info', 'Je hebt geen baan.'];
        }
        $now = $job->rank($player);
        $best = $job->best($player);
        if ($best === null || $best->wage <= $now->wage) {
            return ['info', 'Je baas vindt je nog niet goed genoeg voor promotie.'];
        }
        $player->jobRankId = $best->id;

        return ['good', 'Proficiat, je bent nu ' . lcfirst($best->name) . ' en verdient ' . cash($best->wage) . ' per dag.'];
    }

    /** @return array{string, string} */
    public static function quit(Player $player): array
    {
        if ($player->jobRankId === null) {
            return ['info', 'Je hebt geen baan.'];
        }
        $player->jobRankId = null;
        Db::run('DELETE FROM job_contracts WHERE user_id = ?', [$player->id]);

        return ['good', 'Je hebt ontslag genomen.'];
    }

    /** Betaalt iedereen die een volle dag gewerkt heeft. */
    public static function payDue(): void
    {
        Db::run('INSERT IGNORE INTO job_contracts (user_id, started_at, paid_at) SELECT user_id, NOW(), NOW() FROM players WHERE job_rank_id IS NOT NULL');
        foreach (Db::all('SELECT user_id FROM job_contracts WHERE paid_at <= NOW() - INTERVAL 1 DAY') as $row) {
            Player::act((int) $row['user_id'], self::pay(...));
        }
    }

    /** Loon voor elke volle dag sinds de vorige keer. */
    public static function pay(Player $player): void
    {
        $paid = Db::value('SELECT paid_at FROM job_contracts WHERE user_id = ? FOR UPDATE', [$player->id]);
        $days = $paid === null ? 0 : intdiv(time() - strtotime($paid), 86400);
        if ($days < 1) {
            return;
        }
        Db::run('UPDATE job_contracts SET paid_at = paid_at + INTERVAL ? DAY WHERE user_id = ?', [$days, $player->id]);
        $rank = self::of($player)?->rank($player);
        if ($rank === null) {
            return;
        }
        $wage = $rank->wage * $days;
        $player->cash += $wage;
        Gains::apply($player, $rank->gains, $days);
        $player->gainXp(max(1, intdiv($wage, (int) config('werk.job_cash_per_xp'))));
        Player::event($player->id, 'briefcase', 'Je kreeg ' . cash($wage) . ' loon en leerde bij: ' . Gains::text($rank->gains, $days) . '.');
    }
}
