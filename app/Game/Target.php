<?php

/**
 * Een speler zoals een ander hem ziet: kan je hem nu aanvallen of niet.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\{Db, Pager};

final readonly class Target
{
    private const string FROM = "FROM players p
        JOIN users u ON u.id = p.user_id
        JOIN cities c ON c.id = p.city_id
        JOIN houses h ON h.id = p.house_id
        LEFT JOIN gangs g ON g.id = p.gang_id
        WHERE u.role <> 'npc' AND ";

    public int $id, $level, $cityId, $healthPercent, $won, $lost;
    public ?int $gangId;
    public string $name, $city, $house;
    public ?string $avatar, $gang;
    public bool $isOnline;
    /** Waarom hij niet vrij rondloopt, of null. */
    public ?string $away;
    /** Seconden dat een nieuwe speler nog beschermd is. */
    public int $newbieSeconds;
    /** Seconden tot jij hem weer mag aanvallen, tot een volgende huurmoord en tot een volgende brand. */
    public int $restSeconds, $hitSeconds, $arsonSeconds;

    private function __construct(array $row)
    {
        $this->id = (int) $row['user_id'];
        $this->name = $row['username'];
        $this->avatar = $row['avatar'];
        $this->level = (int) $row['level'];
        $this->cityId = (int) $row['city_id'];
        $this->city = $row['city'];
        $this->house = $row['house'];
        $this->gangId = $row['gang_id'] === null ? null : (int) $row['gang_id'];
        $this->gang = $row['gang'];
        $this->won = (int) $row['fights_won'];
        $this->lost = (int) $row['fights_lost'];
        $this->isOnline = $row['last_seen_at'] !== null && time() - strtotime($row['last_seen_at']) < (int) config('online_minutes') * 60;
        $this->healthPercent = self::health($row);
        $this->away = match (true) {
            self::left($row['fed_jail_until']) > 0 => 'Zit in de federale gevangenis',
            self::left($row['hospital_until']) > 0 => 'Ligt in het ziekenhuis',
            self::left($row['jail_until']) > 0 => 'Zit in de cel',
            self::left($row['travel_until']) > 0 => 'Is op reis',
            default => null,
        };
        $this->newbieSeconds = $row['is_aggressor'] ? 0 : self::left($row['created_at'], (int) config('straat.fight.newbie_hours') * 3600);
        $this->restSeconds = self::left($row['last_fight'], (int) config('straat.fight.repeat_minutes') * 60);
        $this->hitSeconds = self::left($row['last_hit'], (int) config('straat.hit.rest_hours') * 3600);
        $this->arsonSeconds = self::left($row['last_arson'], (int) config('straat.arson.rest_hours') * 3600);
    }

    public static function named(string $name, Player $viewer): ?self
    {
        return array_first(self::select('u.username = ?', [$name], $viewer));
    }

    /** Leest binnen Player::act de rij die op slot staat. */
    public static function locked(int $id, Player $viewer): ?self
    {
        Db::run('SELECT user_id FROM players WHERE user_id = ? FOR UPDATE', [$id]);

        return array_first(self::select('p.user_id = ?', [$id], $viewer));
    }

    /** @return array{list<self>, Pager} spelers in dezelfde stad, wie het laatst online was eerst */
    public static function inCity(Player $viewer): array
    {
        $where = 'p.city_id = ? AND p.user_id <> ?';
        $pager = new Pager((int) Db::value('SELECT COUNT(*) ' . self::FROM . $where, [$viewer->cityId, $viewer->id]), 20);

        return [self::select($where, [$viewer->cityId, $viewer->id], $viewer, 'ORDER BY u.last_seen_at DESC, p.level DESC ' . $pager->limit()), $pager];
    }

    /** Waarom deze speler nu niet aan te vallen is, of null als het kan. */
    public function attackLock(Player $me): ?string
    {
        return match (true) {
            $this->id === $me->id => 'Dat ben jij zelf',
            $this->away !== null => $this->away,
            $this->cityId !== $me->cityId => "Zit in {$this->city}",
            $this->gangId !== null && $this->gangId === $me->gangId => 'Zit in jouw bende',
            $this->newbieSeconds > 0 => 'Nieuw, nog ' . Duration::text($this->newbieSeconds) . ' beschermd',
            $this->restSeconds > 0 => 'Weer mogelijk over ' . Duration::text($this->restSeconds),
            $this->healthPercent < config('straat.fight.target_health') * 100 => "Te zwak, nog maar {$this->healthPercent}% leven",
            default => Fight::unfit($me),
        };
    }

    /** Waarom je nu geen huurmoordenaar kan sturen, of null. */
    public function hitLock(Player $me): ?string
    {
        return match (true) {
            $this->id === $me->id => 'Dat ben jij zelf',
            $this->away !== null && $this->away !== 'Is op reis' => $this->away,
            $this->newbieSeconds > 0 => 'Nieuw, nog ' . Duration::text($this->newbieSeconds) . ' beschermd',
            $this->hitSeconds > 0 => 'Was pas nog een doelwit, wacht ' . Duration::text($this->hitSeconds),
            default => null,
        };
    }

    /** Waarom je dit huis nu niet in brand kan steken, of null. */
    public function arsonLock(Player $me): ?string
    {
        $cost = Arson::cost($this->level);

        return match (true) {
            $this->id === $me->id => 'Dat is je eigen huis',
            $me->blocked !== null => $me->blocked['text'],
            $this->away === 'Zit in de federale gevangenis' => $this->away,
            $this->gangId !== null && $this->gangId === $me->gangId => 'Zit in jouw bende',
            $this->newbieSeconds > 0 => 'Nieuw, nog ' . Duration::text($this->newbieSeconds) . ' beschermd',
            $this->arsonSeconds > 0 => 'De brandweer staat er nog ' . Duration::text($this->arsonSeconds),
            $me->energy < config('straat.arson.energy') => 'Nog ' . (config('straat.arson.energy') - $me->energy) . ' energie nodig',
            $me->cash < $cost => 'Nog ' . cash($cost - $me->cash) . ' nodig',
            default => null,
        };
    }

    /** @return list<self> */
    private static function select(string $where, array $params, Player $viewer, string $tail = ''): array
    {
        $rows = Db::all(
            'SELECT p.user_id, u.username, u.avatar, u.last_seen_at, u.created_at, p.level, p.city_id, c.name AS city, h.name AS house, p.gang_id, g.name AS gang,
                p.health, p.health_max, p.regen_at, p.vip_until, p.jail_until, p.hospital_until, p.travel_until, p.fed_jail_until, p.fights_won, p.fights_lost,
                (SELECT MAX(f.created_at) FROM fights f WHERE f.attacker_id = ? AND f.defender_id = p.user_id) AS last_fight,
                (SELECT MAX(j.created_at) FROM hit_jobs j WHERE j.target_id = p.user_id) AS last_hit,
                (SELECT MAX(a.created_at) FROM arsons a WHERE a.target_id = p.user_id) AS last_arson,
                (EXISTS (SELECT 1 FROM fights f WHERE f.attacker_id = p.user_id AND f.defender_id IS NOT NULL)
                    OR EXISTS (SELECT 1 FROM hit_jobs j WHERE j.user_id = p.user_id)
                    OR EXISTS (SELECT 1 FROM arsons a WHERE a.user_id = p.user_id)) AS is_aggressor '
            . self::FROM . $where . ' ' . $tail,
            [$viewer->id, ...$params],
        );

        return array_map(static fn (array $row): self => new self($row), $rows);
    }

    /** Leven in procent, met het herstel dat nog niet bijgeschreven is. */
    private static function health(array $row): int
    {
        $ticks = intdiv(max(0, time() - strtotime($row['regen_at'])), (int) config('regen.seconds'));
        $rate = config('regen.' . (self::left($row['vip_until']) > 0 ? 'vip' : 'normal') . '.health');
        $health = min((int) $row['health_max'], (int) $row['health'] + (int) round($row['health_max'] * $rate) * $ticks);

        return (int) floor($health / max(1, (int) $row['health_max']) * 100);
    }

    /** Seconden tot deze datum plus $extra. */
    private static function left(?string $date, int $extra = 0): int
    {
        return $date === null ? 0 : max(0, strtotime($date) + $extra - time());
    }
}
