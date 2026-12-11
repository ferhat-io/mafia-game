<?php

/**
 * Bedrijf van een speler, met zijn mensen, kas en logboek.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\{Db, Pager};

final readonly class Company
{
    private const string SELECT = 'SELECT c.*, t.name AS type, t.icon, t.price, u.username AS director,
            (SELECT COUNT(*) FROM company_members m WHERE m.company_id = c.id) AS staff,
            (SELECT COALESCE(SUM(m.owed), 0) FROM company_members m WHERE m.company_id = c.id) AS owed
        FROM companies c
        JOIN company_types t ON t.id = c.type_id
        JOIN users u ON u.id = c.director_id';

    /** Aantal sterren, 1 tot 5. */
    public int $stars;

    /** Wat een overval hoger maken kost. */
    public int $securityPrice;
    public int $spotPrice;

    private function __construct(
        public int $id,
        public int $typeId,
        public string $type,
        public string $icon,
        public int $price,
        public string $name,
        public string $description,
        public bool $isHiring,
        public int $directorId,
        public string $director,
        public int $spots,
        public int $staff,
        public int $cash,
        public int $owed,
        public int $security,
        public int $rating,
        public int $customers,
        public int $profit,
        public int $customersBefore,
        public int $profitBefore,
        public int $days,
    ) {
        $this->stars = 1 + count(array_filter(config('werk.company.stars'), static fn (int $from): bool => $rating >= $from));
        $this->spotPrice = $spots * (int) config('werk.company.spot_price');
        $this->securityPrice = $spots * (int) config('werk.company.security_price');
    }

    public static function find(int $id): ?self
    {
        return self::one('c.id = ?', [$id]);
    }

    /** Bedrijf waar de speler directeur of werknemer is. */
    public static function of(int $playerId): ?self
    {
        $id = Work::companyId($playerId);

        return $id === null ? null : self::find($id);
    }

    /** Bedrijf dat de speler leidt, met de rij op slot. */
    public static function ledBy(int $playerId): ?self
    {
        Db::run('SELECT id FROM companies WHERE director_id = ? FOR UPDATE', [$playerId]);

        return self::one('c.director_id = ?', [$playerId]);
    }

    /** @return list<self> */
    public static function ranking(Pager $pager, int $typeId = 0): array
    {
        $rows = Db::all(self::SELECT . ($typeId > 0 ? ' WHERE c.type_id = ?' : '') . ' ORDER BY c.rating DESC, c.profit DESC, c.id ' . $pager->limit(), $typeId > 0 ? [$typeId] : []);

        return array_map(self::make(...), $rows);
    }

    public static function count(int $typeId = 0): int
    {
        return (int) ($typeId > 0 ? Db::value('SELECT COUNT(*) FROM companies WHERE type_id = ?', [$typeId]) : Db::value('SELECT COUNT(*) FROM companies'));
    }

    /** @return list<array> Soorten bedrijven met hun aantal. */
    public static function types(): array
    {
        return Db::all('SELECT t.*, (SELECT COUNT(*) FROM companies c WHERE c.type_id = t.id) AS total FROM company_types t ORDER BY t.price, t.id');
    }

    /** @return list<array{id: int, name: string, wage: int, gains: array<string, float>}> rangen van laag naar hoog loon */
    public static function ranksOf(int $typeId): array
    {
        return array_map(
            static fn (array $r): array => ['id' => (int) $r['id'], 'name' => $r['name'], 'wage' => (int) $r['wage'], 'gains' => self::gains($r)],
            Db::all('SELECT * FROM company_ranks WHERE type_id = ? ORDER BY wage, id', [$typeId]),
        );
    }

    /** @return array<string, float> Winst per dag uit een rij van company_ranks. */
    public static function gains(array $row): array
    {
        return array_filter(['strength' => (float) $row['strength_gain'], 'labour' => (float) $row['labour_gain'], 'iq' => (float) $row['iq_gain']]);
    }

    public function isLedBy(int $playerId): bool
    {
        return $this->directorId === $playerId;
    }

    /** @return list<array> Werknemers met rang, loon en laatste bezoek. */
    public function members(): array
    {
        return Db::all(
            'SELECT m.user_id, m.rank_id, m.wage, m.owed, m.joined_at, u.username, u.last_seen_at, p.level, r.name AS rank_name, r.strength_gain, r.labour_gain, r.iq_gain
             FROM company_members m
             JOIN users u ON u.id = m.user_id
             JOIN players p ON p.user_id = m.user_id
             JOIN company_ranks r ON r.id = m.rank_id
             WHERE m.company_id = ? ORDER BY m.wage DESC, m.joined_at',
            [$this->id],
        );
    }

    /** Rij van een werknemer van dit bedrijf, op slot, of null. */
    public function member(int $playerId): ?array
    {
        return Db::row('SELECT * FROM company_members WHERE user_id = ? AND company_id = ? FOR UPDATE', [$playerId, $this->id]);
    }

    /** @return list<array> Sollicitaties, oudste eerst. */
    public function applications(): array
    {
        return Db::all(
            'SELECT a.id, a.user_id, a.message, a.created_at, u.username, p.level, p.strength, p.labour, p.iq
             FROM company_applications a JOIN users u ON u.id = a.user_id JOIN players p ON p.user_id = a.user_id
             WHERE a.company_id = ? ORDER BY a.id',
            [$this->id],
        );
    }

    /** @return list<array> */
    public function logs(int $limit = 12): array
    {
        return Db::all("SELECT message, created_at FROM company_logs WHERE company_id = ? ORDER BY id DESC LIMIT {$limit}", [$this->id]);
    }

    public function log(string $message): void
    {
        Db::run('INSERT INTO company_logs (company_id, message, created_at) VALUES (?, ?, NOW())', [$this->id, $message]);
    }

    /** Zet geld in de kas. */
    public function fill(int $amount): void
    {
        Db::run('UPDATE companies SET cash = cash + ? WHERE id = ?', [$amount, $this->id]);
    }

    /** Haalt geld uit de kas; false als er niet genoeg in zit. */
    #[\NoDiscard]
    public function take(int $amount): bool
    {
        return $amount === 0 || ($amount > 0 && Db::run('UPDATE companies SET cash = cash - ? WHERE id = ? AND cash >= ?', [$amount, $this->id, $amount])->rowCount() === 1);
    }

    /** Betaalt achterstallig loon zover de kas het toelaat. */
    public function settle(Player $member): int
    {
        $owed = (int) ($this->member($member->id)['owed'] ?? 0);
        $paid = min($owed, (int) Db::value('SELECT cash FROM companies WHERE id = ? FOR UPDATE', [$this->id]));
        if ($paid < 1 || !$this->take($paid)) {
            return 0;
        }
        Db::run('UPDATE company_members SET owed = owed - ? WHERE user_id = ?', [$paid, $member->id]);
        $member->cash += $paid;
        Player::event($member->id, 'banknote', "{$this->name} betaalde je " . cash($paid) . ' achterstallig loon.');

        return $paid;
    }

    private static function one(string $where, array $params): ?self
    {
        $row = Db::row(self::SELECT . " WHERE {$where}", $params);

        return $row === null ? null : self::make($row);
    }

    private static function make(array $r): self
    {
        return new self(
            (int) $r['id'], (int) $r['type_id'], $r['type'], $r['icon'], (int) $r['price'], $r['name'], $r['description'], (bool) $r['is_hiring'],
            (int) $r['director_id'], $r['director'], (int) $r['spots'], (int) $r['staff'], (int) $r['cash'], (int) $r['owed'], (int) $r['security'],
            (int) $r['rating'], (int) $r['customers'], (int) $r['profit'], (int) $r['customers_before'], (int) $r['profit_before'],
            max(0, intdiv(time() - strtotime($r['created_at']), 86400)),
        );
    }
}
