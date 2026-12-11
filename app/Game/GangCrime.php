<?php

/**
 * Een misdaad die de hele bende samen voorbereidt.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final readonly class GangCrime
{
    private function __construct(
        public int $id,
        public string $name,
        public string $description,
        public string $icon,
        public int $members,
        public int $cashMin,
        public int $cashMax,
        public int $chance,
        private array $row,
    ) {
    }

    /** @return list<self> */
    public static function all(): array
    {
        return array_map(self::make(...), Db::all('SELECT * FROM gang_crimes ORDER BY members_needed, id'));
    }

    public static function find(int $id): ?self
    {
        $row = Db::row('SELECT * FROM gang_crimes WHERE id = ?', [$id]);

        return $row === null ? null : self::make($row);
    }

    /** Waarom de bende dit nu niet kan, of null als het wel kan. */
    public function locked(Gang $gang): ?string
    {
        $short = $this->members - $gang->size;

        return $short > 0 ? 'Nog ' . ($short === 1 ? '1 lid' : "{$short} leden") . ' nodig' : null;
    }

    /** De klus die de bende nu voorbereidt, of null. */
    public static function current(int $gangId): ?array
    {
        $row = Db::row("SELECT j.*, c.name, c.icon, c.members_needed, u.username AS starter FROM gang_jobs j JOIN gang_crimes c ON c.id = j.crime_id LEFT JOIN users u ON u.id = j.starter_id WHERE j.gang_id = ? AND j.outcome = 'busy'", [$gangId]);

        return $row === null ? null : ['seconds' => max(0, strtotime($row['ready_at']) - time())] + $row;
    }

    public static function start(Player $actor, int $crimeId): string
    {
        $crime = self::find($crimeId) ?? throw new GangRefusal('Kies eerst een misdaad.');

        return Gang::act($actor, GangRight::Crime, static function (Gang $gang) use ($actor, $crime): string {
            $busy = self::current($gang->id);
            if ($busy !== null) {
                throw new GangRefusal("Je bende bereidt al een klus voor: {$busy['name']}.");
            }
            $reason = $crime->locked($gang);
            if ($reason !== null) {
                throw new GangRefusal("{$crime->name} kan nu niet: " . lcfirst($reason) . '.');
            }
            $hours = (int) config('bendes.crime_hours');
            Db::run(
                'INSERT INTO gang_jobs (gang_id, crime_id, starter_id, started_at, ready_at) VALUES (?, ?, ?, ?, ?)',
                [$gang->id, $crime->id, $actor->id, date('Y-m-d H:i:s'), date('Y-m-d H:i:s', time() + $hours * 3600)],
            );
            Gang::log($gang->id, 'crime', $crime->icon, "{$actor->name} koos een misdaad: {$crime->name}.");
            $gang->tell($crime->icon, "{$gang->name} bereidt een misdaad voor: {$crime->name}. Over {$hours} uur is het zover.", $actor->id);

            return "De voorbereiding van {$crime->name} is begonnen. Over {$hours} uur weet je of het gelukt is.";
        });
    }

    public static function cancel(Player $actor): string
    {
        return Gang::act($actor, GangRight::Crime, static function (Gang $gang) use ($actor): string {
            $busy = self::current($gang->id) ?? throw new GangRefusal('Je bende is geen misdaad aan het voorbereiden.');
            Db::run("UPDATE gang_jobs SET outcome = 'cancelled', finished_at = NOW() WHERE id = ?", [$busy['id']]);
            Gang::log($gang->id, 'crime', 'x', "{$actor->name} heeft {$busy['name']} afgeblazen.");

            return "{$busy['name']} gaat niet door.";
        });
    }

    /** Voert klussen uit waarvan de tijd om is, van een bende of van allemaal. */
    public static function settle(?int $gangId = null): void
    {
        $due = Db::all(
            "SELECT id, gang_id FROM gang_jobs WHERE outcome = 'busy' AND ready_at <= ?" . ($gangId === null ? '' : ' AND gang_id = ?'),
            $gangId === null ? [date('Y-m-d H:i:s')] : [date('Y-m-d H:i:s'), $gangId],
        );
        foreach ($due as $job) {
            Gang::locked((int) $job['gang_id'], static function (Gang $gang) use ($job): void {
                $crimeId = Db::value("SELECT crime_id FROM gang_jobs WHERE id = ? AND outcome = 'busy'", [$job['id']]);
                if ($crimeId !== null) {
                    self::find((int) $crimeId)->finish($gang, (int) $job['id']);
                }
            });
        }
    }

    /** @return list<array> Afgelopen klussen, de laatste eerst. */
    public static function history(int $gangId, int $limit = 10): array
    {
        return Db::all("SELECT j.*, c.name, c.icon FROM gang_jobs j JOIN gang_crimes c ON c.id = j.crime_id WHERE j.gang_id = ? AND j.outcome <> 'busy' ORDER BY j.id DESC LIMIT {$limit}", [$gangId]);
    }

    public static function report(int $gangId, int $jobId): ?array
    {
        return Db::row("SELECT j.*, c.name, c.icon, c.members_needed, u.username AS starter FROM gang_jobs j JOIN gang_crimes c ON c.id = j.crime_id LEFT JOIN users u ON u.id = j.starter_id WHERE j.id = ? AND j.gang_id = ? AND j.outcome IN ('success', 'failed')", [$jobId, $gangId]);
    }

    private function finish(Gang $gang, int $jobId): void
    {
        $enough = $this->locked($gang) === null;
        $won = $enough && random_int(1, 100) <= $this->chance;
        $cash = $won ? random_int($this->cashMin, $this->cashMax) : 0;
        $end = $enough ? $this->row[$won ? 'success_text' : 'fail_text'] : "Er waren nog maar {$gang->size} van de {$this->members} leden over. Te weinig om eraan te beginnen.";
        Db::run(
            'UPDATE gang_jobs SET outcome = ?, cash = ?, report = ?, finished_at = NOW() WHERE id = ?',
            [$won ? 'success' : 'failed', $cash, ($enough ? $this->row['start_text'] . ' ' : '') . $end, $jobId],
        );
        GangVault::add($gang->id, $cash);
        $text = $won ? "{$this->name} is gelukt: " . cash($cash) . ' in de kas.' : "{$this->name} is mislukt.";
        Gang::log($gang->id, 'crime', $this->icon, $text);
        $gang->tell($this->icon, "Bendemisdaad: {$text}");
    }

    private static function make(array $row): self
    {
        return new self(
            (int) $row['id'], $row['name'], $row['description'], $row['icon'], (int) $row['members_needed'],
            (int) $row['cash_min'], (int) $row['cash_max'], (int) $row['success_chance'], $row,
        );
    }
}
