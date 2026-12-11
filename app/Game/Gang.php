<?php

/**
 * Een bende met haar kas, respect, leden en rechten.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final readonly class Gang
{
    private const string SELECT = 'SELECT g.*, l.username AS leader, o.username AS underboss,
            (SELECT COUNT(*) FROM players p WHERE p.gang_id = g.id) AS size,
            (SELECT COUNT(*) FROM gang_wars w WHERE w.attacker_id = g.id OR w.defender_id = g.id) AS wars
        FROM gangs g LEFT JOIN users l ON l.id = g.leader_id LEFT JOIN users o ON o.id = g.underboss_id';

    private function __construct(
        public int $id,
        public string $name,
        public string $tag,
        public string $description,
        public string $announcement,
        public int $cash,
        public int $crystals,
        public int $respect,
        public int $capacity,
        public ?int $leaderId,
        public ?int $underbossId,
        public ?string $leader,
        public ?string $underboss,
        public int $size,
        public int $wars,
        public string $createdAt,
    ) {
    }

    public static function find(int $id): ?self
    {
        return array_first(self::where('g.id = ?', [$id]));
    }

    /** @return list<self> Bendes met het meeste respect eerst. */
    public static function where(string $condition, array $params = [], string $limit = ''): array
    {
        return array_map(static fn (array $r): self => new self(
            (int) $r['id'], $r['name'], $r['tag'], (string) $r['description'], (string) $r['announcement'],
            (int) $r['cash'], (int) $r['crystals'], (int) $r['respect'], (int) $r['capacity'],
            $r['leader_id'] === null ? null : (int) $r['leader_id'], $r['underboss_id'] === null ? null : (int) $r['underboss_id'],
            $r['leader'], $r['underboss'], (int) $r['size'], (int) $r['wars'], $r['created_at'],
        ), Db::all(self::SELECT . " WHERE {$condition} ORDER BY g.respect DESC, g.id {$limit}", $params));
    }

    /**
     * Doet iets terwijl de bende op slot staat; pas daarna wordt gelezen, zodat alles klopt.
     *
     * @param callable(self): mixed $fn
     */
    public static function locked(int $id, callable $fn): mixed
    {
        return Db::transaction(static function () use ($id, $fn): mixed {
            Db::row('SELECT id FROM gangs WHERE id = ? FOR UPDATE', [$id]) ?? throw new GangRefusal('Deze bende bestaat niet meer.');

            return $fn(self::find($id));
        });
    }

    /** Zet twee bendes op slot, altijd in dezelfde volgorde. */
    public static function lockedBoth(int $first, int $second, callable $fn): mixed
    {
        return Db::transaction(static function () use ($first, $second, $fn): mixed {
            if (count(Db::all('SELECT id FROM gangs WHERE id IN (?, ?) ORDER BY id FOR UPDATE', [$first, $second])) !== 2) {
                throw new GangRefusal('Deze bende bestaat niet meer.');
            }

            return $fn(self::find($first), self::find($second));
        });
    }

    /**
     * Doet iets met de bende van een lid, als het lid daar het recht voor heeft.
     *
     * @param callable(self): mixed $fn
     */
    public static function act(Player $actor, ?GangRight $right, callable $fn): mixed
    {
        if ($actor->gangId === null) {
            throw new GangRefusal('Je zit niet in een bende.');
        }

        return self::locked($actor->gangId, static function (self $gang) use ($actor, $right, $fn): mixed {
            $gang->gate($actor, $right);

            return $fn($gang);
        });
    }

    /** Weigert wie geen lid is of het recht niet heeft. */
    public function gate(Player $actor, ?GangRight $right = null): void
    {
        if (!$this->has($actor->id)) {
            throw new GangRefusal("Je zit niet meer in {$this->name}.");
        }
        if ($right !== null && !$this->can($actor->id, $right)) {
            throw new GangRefusal('Daar heb je het recht niet voor: ' . lcfirst($right->label()) . '.');
        }
    }

    /** Weigert iedereen behalve de leider. */
    public function leaderOnly(Player $actor): void
    {
        if ($actor->id !== $this->leaderId) {
            throw new GangRefusal('Dat kan alleen de leider.');
        }
    }

    public function has(int $userId): bool
    {
        return (int) Db::value('SELECT gang_id FROM players WHERE user_id = ?', [$userId]) === $this->id;
    }

    public function can(int $userId, GangRight $right): bool
    {
        return $this->isBoss($userId) || in_array($right, $this->rights($userId), true);
    }

    /** Leider of onderbaas. */
    public function isBoss(int $userId): bool
    {
        return $userId === $this->leaderId || $userId === $this->underbossId;
    }

    /** @return list<GangRight> */
    public function rights(int $userId): array
    {
        if ($this->isBoss($userId)) {
            return GangRight::cases();
        }

        return array_values(array_filter(array_map(GangRight::tryFrom(...), array_column(Db::all('SELECT permission FROM gang_rights WHERE gang_id = ? AND user_id = ?', [$this->id, $userId]), 'permission'))));
    }

    public function role(int $userId): string
    {
        return match ($userId) {
            $this->leaderId => 'Leider',
            $this->underbossId => 'Onderbaas',
            default => 'Lid',
        };
    }

    public function full(): bool
    {
        return $this->size >= $this->capacity;
    }

    /** Naam met het teken erbij, als er een is. */
    public function title(): string
    {
        return $this->tag === '' ? $this->name : "{$this->name} [{$this->tag}]";
    }

    /** @return list<array> Leden met de leiding eerst. */
    public function members(): array
    {
        $rows = Db::all(
            'SELECT p.user_id, u.username, u.avatar, u.last_seen_at, p.level, p.gang_joined_at,
                    (SELECT GROUP_CONCAT(r.permission) FROM gang_rights r WHERE r.gang_id = p.gang_id AND r.user_id = p.user_id) AS permissions
             FROM players p JOIN users u ON u.id = p.user_id
             WHERE p.gang_id = ? ORDER BY p.user_id = ? DESC, p.user_id = ? DESC, p.level DESC, u.username',
            [$this->id, $this->leaderId ?? 0, $this->underbossId ?? 0],
        );

        return array_map(fn (array $r): array => [
            'id' => (int) $r['user_id'],
            'name' => $r['username'],
            'avatar' => $r['avatar'],
            'level' => (int) $r['level'],
            'role' => $this->role((int) $r['user_id']),
            'days' => $r['gang_joined_at'] === null ? 0 : max(0, intdiv(time() - strtotime($r['gang_joined_at']), 86400)),
            'online' => $r['last_seen_at'] !== null && time() - strtotime($r['last_seen_at']) < (int) config('online_minutes') * 60,
            'rights' => array_values(array_filter(array_map(GangRight::tryFrom(...), explode(',', (string) $r['permissions'])))),
        ], $rows);
    }

    /** @return list<int> */
    public function memberIds(): array
    {
        return array_map(intval(...), array_column(Db::all('SELECT user_id FROM players WHERE gang_id = ? ORDER BY user_id', [$this->id]), 'user_id'));
    }

    /** Schrijft iets in het logboek van een bende. */
    public static function log(int $gangId, string $kind, string $icon, string $message): void
    {
        Db::run('INSERT INTO gang_events (gang_id, kind, icon, message, created_at) VALUES (?, ?, ?, ?, NOW())', [$gangId, $kind, $icon, mb_substr($message, 0, 255)]);
    }

    /** Stuurt alle leden een gebeurtenis. */
    public function tell(string $icon, string $message, int $except = 0): void
    {
        foreach ($this->memberIds() as $id) {
            if ($id !== $except) {
                Player::event($id, $icon, mb_substr($message, 0, 255));
            }
        }
    }

    /** @return list<array> Laatste gebeurtenissen, van alle soorten of van een soort. */
    public function events(string $kind = '', int $limit = 10): array
    {
        return Db::all(
            'SELECT icon, message, created_at FROM gang_events WHERE gang_id = ?' . ($kind === '' ? '' : ' AND kind = ?') . " ORDER BY id DESC LIMIT {$limit}",
            $kind === '' ? [$this->id] : [$this->id, $kind],
        );
    }
}
