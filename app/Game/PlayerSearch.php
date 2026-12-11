<?php

/**
 * Spelers zoeken met filters.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\{Db, Pager};

final readonly class PlayerSearch
{
    public const array SORTS = [
        'level' => ['Hoogste level', 'p.level DESC, p.xp DESC'],
        'geld' => ['Meeste geld', 'p.cash DESC'],
        'naam' => ['Naam', 'u.username'],
        'gezien' => ['Laatst gezien', 'u.last_seen_at DESC'],
        'nieuw' => ['Nieuwste speler', 'u.created_at DESC'],
    ];

    /** Kolommen voor een regel in een spelerslijst. */
    public const string ROW = 'u.id, u.username, u.avatar, u.last_seen_at, p.level, p.cash, p.vip_until, c.name AS city, g.tag';
    public const string FROM = 'FROM users u JOIN players p ON p.user_id = u.id JOIN cities c ON c.id = p.city_id LEFT JOIN gangs g ON g.id = p.gang_id';

    private function __construct(
        public string $name,
        public int $levelMin,
        public int $levelMax,
        public int $cashMin,
        public int $daysMin,
        public int $daysMax,
        public int $cityId,
        public bool $online,
        public string $sort,
    ) {
    }

    public static function from(array $in): self
    {
        $number = static fn (string $key): int => is_string($in[$key] ?? null) ? (int) substr((string) preg_replace('/\D/', '', $in[$key]), 0, 12) : 0;
        $sort = is_string($in['sorteer'] ?? null) && isset(self::SORTS[$in['sorteer']]) ? $in['sorteer'] : 'level';

        return new self(
            is_string($in['naam'] ?? null) ? mb_substr(trim($in['naam']), 0, 20) : '',
            $number('van'),
            $number('tot'),
            $number('geld'),
            $number('dagen'),
            $number('dagentot'),
            $number('stad'),
            ($in['online'] ?? '') === '1',
            $sort,
        );
    }

    /** Filters die afwijken van niets, om te bewaren of in een adres te zetten. */
    public function query(): array
    {
        return array_filter([
            'naam' => $this->name,
            'van' => $this->levelMin ?: '',
            'tot' => $this->levelMax ?: '',
            'geld' => $this->cashMin ?: '',
            'dagen' => $this->daysMin ?: '',
            'dagentot' => $this->daysMax ?: '',
            'stad' => $this->cityId ?: '',
            'online' => $this->online ? '1' : '',
            'sorteer' => $this->sort === 'level' ? '' : $this->sort,
        ], static fn (mixed $v): bool => $v !== '');
    }

    /** Aantal filters onder Meer filters. */
    public function extraFilters(): int
    {
        return count(array_diff_key($this->query(), ['naam' => 1, 'online' => 1]));
    }

    public function count(): int
    {
        [$where, $params] = $this->where();

        return (int) Db::value('SELECT COUNT(*) ' . self::FROM . " WHERE {$where}", $params);
    }

    /** @return list<array> */
    public function rows(Pager $pager): array
    {
        [$where, $params] = $this->where();

        return Db::all('SELECT ' . self::ROW . ' ' . self::FROM . " WHERE {$where} ORDER BY " . self::SORTS[$this->sort][1] . ", u.id {$pager->limit()}", $params);
    }

    /** @return list<array> wie de laatste minuten iets deed, met de laatste eerst */
    public static function online(Pager $pager): array
    {
        return Db::all('SELECT ' . self::ROW . ' ' . self::FROM . ' WHERE ' . self::onlineSql() . " AND u.role <> 'npc' ORDER BY u.last_seen_at DESC, u.id {$pager->limit()}");
    }

    public static function onlineCount(): int
    {
        return (int) Db::value("SELECT COUNT(*) FROM users u WHERE u.role <> 'npc' AND " . self::onlineSql());
    }

    public static function isOnline(?string $seen): bool
    {
        return $seen !== null && time() - strtotime($seen) < (int) config('online_minutes') * 60;
    }

    /** Wanneer een speler er laatst was, in gewone taal. */
    public static function seen(?string $seen): string
    {
        return match (true) {
            $seen === null => 'Nog niet gezien',
            self::isOnline($seen) => 'Nu online',
            default => ago($seen) . ' geleden',
        };
    }

    private static function onlineSql(): string
    {
        return 'u.last_seen_at > NOW() - INTERVAL ' . (int) config('online_minutes') . ' MINUTE';
    }

    /** @return array{string, list<mixed>} */
    private function where(): array
    {
        $conditions = ["u.role <> 'npc'"];
        $params = [];
        $add = static function (bool $on, string $sql, mixed $value) use (&$conditions, &$params): void {
            if ($on) {
                $conditions[] = $sql;
                $params[] = $value;
            }
        };
        $add($this->name !== '', 'u.username LIKE ?', '%' . addcslashes($this->name, '%_\\') . '%');
        $add($this->levelMin > 0, 'p.level >= ?', $this->levelMin);
        $add($this->levelMax > 0, 'p.level <= ?', $this->levelMax);
        $add($this->cashMin > 0, 'p.cash >= ?', $this->cashMin);
        $add($this->daysMin > 0, 'DATEDIFF(NOW(), u.created_at) >= ?', $this->daysMin);
        $add($this->daysMax > 0, 'DATEDIFF(NOW(), u.created_at) <= ?', $this->daysMax);
        $add($this->cityId > 0, 'p.city_id = ?', $this->cityId);
        if ($this->online) {
            $conditions[] = self::onlineSql();
        }

        return [implode(' AND ', $conditions), $params];
    }
}
