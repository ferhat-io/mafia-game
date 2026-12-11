<?php

/**
 * Opleiding aan de school, met prijs, duur en winst.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final readonly class School
{
    /** @param array<string, int> $gains */
    private function __construct(
        public int $id,
        public string $name,
        public string $icon,
        public string $description,
        public int $price,
        public int $days,
        public array $gains,
    ) {
    }

    /** @return list<self> */
    public static function all(): array
    {
        return array_map(self::make(...), Db::all('SELECT * FROM courses ORDER BY price, id'));
    }

    public static function find(int $id): ?self
    {
        $row = Db::row('SELECT * FROM courses WHERE id = ?', [$id]);

        return $row === null ? null : self::make($row);
    }

    /** @return list<int> Opleidingen die de speler al heeft. */
    public static function completed(int $playerId): array
    {
        return array_map(intval(...), array_column(Db::all('SELECT course_id FROM course_completions WHERE user_id = ?', [$playerId]), 'course_id'));
    }

    public function duration(): string
    {
        return $this->days === 1 ? '1 dag' : "{$this->days} dagen";
    }

    /** @return array{string, string} */
    public function start(Player $player): array
    {
        if ($player->courseId !== null) {
            return ['info', 'Je volgt al een opleiding. Werk die eerst af.'];
        }
        if (Db::value('SELECT 1 FROM course_completions WHERE user_id = ? AND course_id = ?', [$player->id, $this->id]) !== null) {
            return ['info', "{$this->name} heb je al gevolgd."];
        }
        if (!$player->pay($this->price)) {
            return ['info', 'Je komt nog ' . cash($this->price - $player->cash) . ' tekort.'];
        }
        $player->courseId = $this->id;
        $player->courseUntil = date('Y-m-d H:i:s', time() + $this->days * 86400);

        return ['good', "Je begint aan {$this->name}. Over {$this->duration()} heb je je diploma."];
    }

    /** Geeft iedereen die klaar is zijn diploma. */
    public static function finishDue(): void
    {
        foreach (Db::all('SELECT user_id FROM players WHERE course_until <= NOW()') as $row) {
            Player::act((int) $row['user_id'], self::finish(...));
        }
    }

    public static function finish(Player $player): void
    {
        if ($player->courseUntil === null || strtotime($player->courseUntil) > time()) {
            return;
        }
        $course = $player->courseId === null ? null : self::find($player->courseId);
        $player->courseId = null;
        $player->courseUntil = null;
        if ($course === null) {
            return;
        }
        Gains::apply($player, $course->gains);
        Db::run('INSERT IGNORE INTO course_completions (user_id, course_id, finished_at) VALUES (?, ?, NOW())', [$player->id, $course->id]);
        Player::event($player->id, 'graduation-cap', "Je bent klaar met {$course->name} en wint " . Gains::text($course->gains) . '.');
    }

    private static function make(array $row): self
    {
        return new self((int) $row['id'], $row['name'], $row['icon'], $row['description'], (int) $row['price'], max(1, (int) $row['days']), array_filter([
            'strength' => (int) $row['strength'],
            'agility' => (int) $row['agility'],
            'guardSkill' => (int) $row['guard_skill'],
            'labour' => (int) $row['labour'],
            'iq' => (int) $row['iq'],
            'robSkill' => (int) $row['rob_skill'],
        ]));
    }
}
