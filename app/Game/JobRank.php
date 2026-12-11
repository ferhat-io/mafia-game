<?php

/**
 * Rang binnen een baan: loon, winst per dag en eisen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

final readonly class JobRank
{
    /**
     * @param array<string, int> $gains winst per dag
     * @param array<string, int> $needs wat je minstens moet hebben
     */
    private function __construct(
        public int $id,
        public int $jobId,
        public string $name,
        public int $wage,
        public array $gains,
        public array $needs,
    ) {
    }

    public static function make(array $row): self
    {
        $pick = static fn (string $suffix): array => [
            'strength' => (int) $row["strength_{$suffix}"],
            'labour' => (int) $row["labour_{$suffix}"],
            'iq' => (int) $row["iq_{$suffix}"],
        ];

        return new self((int) $row['id'], (int) $row['job_id'], $row['name'], (int) $row['wage'], $pick('gain'), $pick('min'));
    }

    /** Wat de speler nog mist, als tekst, of null als hij goed genoeg is. */
    public function locked(Player $player): ?string
    {
        $missing = [];
        foreach ($this->needs as $stat => $need) {
            if ($player->$stat < $need) {
                $missing[$stat] = (int) ceil($need - $player->$stat);
            }
        }

        return $missing === [] ? null : 'Nog ' . Gains::text($missing) . ' nodig';
    }
}
