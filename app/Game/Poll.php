<?php

/**
 * Een poll met losse antwoorden; elke speler stemt een keer.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final readonly class Poll
{
    /** @param list<array{id: int, label: string, votes: int, percent: int}> $options */
    private function __construct(
        public int $id,
        public string $question,
        public bool $isHidden,
        public string $createdAt,
        public ?string $closedAt,
        public array $options,
        public int $votes,
        public ?int $mine,
    ) {
    }

    /** @return list<self> Polls die nog lopen. */
    public static function running(int $playerId): array
    {
        return self::where('p.closed_at IS NULL', $playerId, 'LIMIT 50');
    }

    public static function countClosed(): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM polls WHERE closed_at IS NOT NULL');
    }

    /** @return list<self> */
    public static function closed(int $playerId, string $limit): array
    {
        return self::where('p.closed_at IS NOT NULL', $playerId, $limit);
    }

    /** Geeft een stem; geeft de reden als het niet kan. */
    public static function vote(int $playerId, int $pollId, int $optionId): ?string
    {
        $poll = Db::row('SELECT id FROM polls WHERE id = ? AND closed_at IS NULL', [$pollId]);
        if ($poll === null) {
            return 'Deze poll is afgelopen';
        }
        if (Db::value('SELECT 1 FROM poll_options WHERE id = ? AND poll_id = ?', [$optionId, $pollId]) === null) {
            return 'Kies eerst een antwoord';
        }
        $new = Db::run('INSERT IGNORE INTO poll_votes (poll_id, user_id, option_id, created_at) VALUES (?, ?, ?, NOW())', [$pollId, $playerId, $optionId])->rowCount() === 1;

        return $new ? null : 'Je hebt hier al gestemd';
    }

    /**
     * @param list<string> $labels
     * @return int|string nummer van de poll, of de reden waarom het niet kan
     */
    public static function create(int $authorId, string $question, array $labels, bool $isHidden): int|string
    {
        $labels = array_values(array_unique(array_filter(array_map(static fn (string $l): string => Markup::clean(str_replace("\n", ' ', $l), 120), $labels), static fn (string $l): bool => $l !== '')));
        if (mb_strlen($question) < 5 || count($labels) < 2) {
            return 'Een poll heeft een vraag en minstens twee antwoorden';
        }

        return Db::transaction(static function () use ($authorId, $question, $labels, $isHidden): int {
            $id = Db::insert('INSERT INTO polls (question, is_hidden, author_id, created_at) VALUES (?, ?, ?, NOW())', [$question, (int) $isHidden, $authorId]);
            foreach (array_slice($labels, 0, 20) as $i => $label) {
                Db::run('INSERT INTO poll_options (poll_id, label, sort_order) VALUES (?, ?, ?)', [$id, $label, $i]);
            }

            return $id;
        });
    }

    public static function close(int $id): bool
    {
        return Db::run('UPDATE polls SET closed_at = NOW() WHERE id = ? AND closed_at IS NULL', [$id])->rowCount() === 1;
    }

    /** Hoogste aantal stemmen, om de winnaar aan te duiden. */
    public function best(): int
    {
        return max(0, ...array_column($this->options, 'votes'));
    }

    public function label(?int $optionId): ?string
    {
        return array_find($this->options, static fn (array $o): bool => $o['id'] === $optionId)['label'] ?? null;
    }

    /** @return list<self> */
    private static function where(string $condition, int $playerId, string $limit): array
    {
        $rows = Db::all(
            "SELECT p.*, (SELECT v.option_id FROM poll_votes v WHERE v.poll_id = p.id AND v.user_id = ?) AS mine
             FROM polls p WHERE {$condition} ORDER BY COALESCE(p.closed_at, p.created_at) DESC, p.id DESC {$limit}",
            [$playerId],
        );
        if ($rows === []) {
            return [];
        }
        $ids = implode(',', array_map(intval(...), array_column($rows, 'id')));
        $options = [];
        foreach (Db::all(
            "SELECT o.id, o.poll_id, o.label, COUNT(v.user_id) AS votes FROM poll_options o LEFT JOIN poll_votes v ON v.option_id = o.id
             WHERE o.poll_id IN ({$ids}) GROUP BY o.id, o.poll_id, o.label, o.sort_order ORDER BY o.sort_order, o.id",
        ) as $option) {
            $options[$option['poll_id']][] = $option;
        }

        return array_map(static function (array $row) use ($options): self {
            $list = $options[$row['id']] ?? [];
            $total = array_sum(array_column($list, 'votes'));

            return new self(
                (int) $row['id'],
                $row['question'],
                (bool) $row['is_hidden'],
                $row['created_at'],
                $row['closed_at'],
                array_map(static fn (array $o): array => [
                    'id' => (int) $o['id'],
                    'label' => $o['label'],
                    'votes' => (int) $o['votes'],
                    'percent' => $total > 0 ? (int) round($o['votes'] / $total * 100) : 0,
                ], $list),
                (int) $total,
                $row['mine'] === null ? null : (int) $row['mine'],
            );
        }, $rows);
    }
}
