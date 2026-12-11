<?php

/**
 * Een speler met zijn stand, herstel en levels.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class Player
{
    private const array NUMBERS = [
        'level' => 'level', 'xp' => 'xp', 'crimeXp' => 'crime_xp', 'cash' => 'cash', 'crystals' => 'crystals',
        'energy' => 'energy', 'energyMax' => 'energy_max', 'will' => 'will', 'willMax' => 'will_max',
        'brave' => 'brave', 'braveMax' => 'brave_max', 'health' => 'health', 'healthMax' => 'health_max',
        'cityId' => 'city_id', 'houseId' => 'house_id', 'companyPoints' => 'company_points', 'streetTurns' => 'street_turns',
        'fightsWon' => 'fights_won', 'fightsLost' => 'fights_lost',
    ];
    private const array OPTIONAL = [
        'bank' => 'bank', 'cyberBank' => 'cyber_bank', 'weaponId' => 'weapon_id', 'secondWeaponId' => 'second_weapon_id', 'armorId' => 'armor_id',
        'jobRankId' => 'job_rank_id', 'courseId' => 'course_id', 'gangId' => 'gang_id',
    ];
    private const array SKILLS = [
        'strength' => 'strength', 'agility' => 'agility', 'guardSkill' => 'guard_skill',
        'labour' => 'labour', 'iq' => 'iq', 'robSkill' => 'rob_skill',
    ];
    private const array TEXTS = [
        'vipUntil' => 'vip_until', 'jailUntil' => 'jail_until', 'jailReason' => 'jail_reason',
        'hospitalUntil' => 'hospital_until', 'hospitalReason' => 'hospital_reason', 'regenAt' => 'regen_at', 'notepad' => 'notepad',
        'travelUntil' => 'travel_until', 'bodyguardUntil' => 'bodyguard_until', 'fedJailUntil' => 'fed_jail_until', 'fedJailReason' => 'fed_jail_reason',
        'mailBanUntil' => 'mail_ban_until', 'forumBanUntil' => 'forum_ban_until', 'courseUntil' => 'course_until', 'gangJoinedAt' => 'gang_joined_at',
    ];
    private const array COLUMNS = self::NUMBERS + self::OPTIONAL + self::SKILLS + self::TEXTS;

    public readonly int $id;
    public readonly string $name;
    public readonly Role $role;
    public readonly string $city;
    public readonly string $house;
    public readonly string $gender;
    public readonly ?string $avatar;
    public readonly ?string $lastSeen;
    public readonly int $days;

    public int $level, $xp, $crimeXp, $cash, $crystals;
    public int $energy, $energyMax, $will, $willMax, $brave, $braveMax, $health, $healthMax;
    public int $cityId, $houseId, $companyPoints, $streetTurns, $fightsWon, $fightsLost;
    public ?int $bank, $cyberBank, $weaponId, $secondWeaponId, $armorId, $jobRankId, $courseId, $gangId;
    public float $strength, $agility, $guardSkill, $labour, $iq, $robSkill;
    public ?string $vipUntil, $jailUntil, $jailReason, $hospitalUntil, $hospitalReason, $regenAt, $notepad;
    public ?string $travelUntil, $bodyguardUntil, $fedJailUntil, $fedJailReason, $mailBanUntil, $forumBanUntil, $courseUntil, $gangJoinedAt;

    /** Stand uit de databank, om alleen wijzigingen te bewaren. */
    private array $saved = [];

    public int $xpNeeded {
        get => (int) (($this->level + 1) ** 3 * 2.2);
    }

    public bool $isVip {
        get => self::secondsTo($this->vipUntil) > 0;
    }

    public int $jailSeconds {
        get => self::secondsTo($this->jailUntil);
    }

    public int $hospitalSeconds {
        get => self::secondsTo($this->hospitalUntil);
    }

    public int $travelSeconds {
        get => self::secondsTo($this->travelUntil);
    }

    public int $bodyguardSeconds {
        get => self::secondsTo($this->bodyguardUntil);
    }

    public int $fedSeconds {
        get => self::secondsTo($this->fedJailUntil);
    }

    public bool $isOnline {
        get => $this->lastSeen !== null && time() - strtotime($this->lastSeen) < (int) config('online_minutes') * 60;
    }

    /** Waarom de speler nu niet vrij kan rondlopen: tekst, uitleg, icoon en seconden, of null. */
    public ?array $blocked {
        get => match (true) {
            $this->hospitalSeconds > 0 => ['text' => 'Je ligt in het ziekenhuis', 'reason' => $this->hospitalReason, 'icon' => 'cross', 'seconds' => $this->hospitalSeconds],
            $this->jailSeconds > 0 => ['text' => 'Je zit in de cel', 'reason' => $this->jailReason, 'icon' => 'lock', 'seconds' => $this->jailSeconds],
            $this->travelSeconds > 0 => ['text' => 'Je bent op reis', 'reason' => "Op weg naar {$this->city}", 'icon' => 'plane', 'seconds' => $this->travelSeconds],
            default => null,
        };
    }

    /** Seconden tot het volgende herstel. */
    public int $regenSeconds {
        get => max(1, (int) config('regen.seconds') - (time() - strtotime((string) $this->regenAt)));
    }

    /** Balken voor de HUD: naam => [nu, max, icoon, kleur]. */
    public array $meters {
        get => [
            'Energie' => [$this->energy, $this->energyMax, 'zap', 'energy'],
            'Lef' => [$this->brave, $this->braveMax, 'flame', 'brave'],
            'Wil' => [$this->will, $this->willMax, 'brain', 'will'],
            'Leven' => [$this->health, $this->healthMax, 'heart', 'health'],
            'Ervaring' => [$this->xp, $this->xpNeeded, 'star', 'xp'],
        ];
    }

    private function __construct(array $row)
    {
        $this->id = (int) $row['user_id'];
        $this->name = $row['username'];
        $this->role = Role::from($row['role']);
        $this->city = $row['city'];
        $this->house = $row['house'];
        $this->gender = $row['gender'];
        $this->avatar = $row['avatar'];
        $this->lastSeen = $row['last_seen_at'];
        $this->days = max(0, intdiv(time() - strtotime($row['created_at']), 86400));
        foreach (self::NUMBERS as $property => $column) {
            $this->$property = (int) $row[$column];
        }
        foreach (self::OPTIONAL as $property => $column) {
            $this->$property = $row[$column] === null ? null : (int) $row[$column];
        }
        foreach (self::SKILLS as $property => $column) {
            $this->$property = (float) $row[$column];
        }
        foreach (self::TEXTS as $property => $column) {
            $this->$property = $row[$column];
        }
        foreach (self::COLUMNS as $property => $column) {
            $this->saved[$column] = $this->$property;
        }
    }

    public static function load(int $id): ?self
    {
        $player = self::fetch($id);
        if ($player !== null && $player->ticksDue() > 0) {
            return self::act($id, static fn (self $p): self => $p);
        }

        return $player;
    }

    /** Doet iets met de speler terwijl zijn rij op slot staat, en bewaart hem daarna. */
    public static function act(int $id, callable $fn): mixed
    {
        return Db::transaction(static function () use ($id, $fn): mixed {
            $player = self::fetch($id, lock: true) ?? throw new \RuntimeException("Speler {$id} bestaat niet.");
            $player->regenerate();
            $result = $fn($player);
            $player->save();

            return $result;
        });
    }

    /**
     * Doet iets met twee spelers tegelijk; de rijen gaan altijd in dezelfde volgorde op slot.
     *
     * @param callable(self, self): mixed $fn
     */
    public static function actBoth(int $firstId, int $secondId, callable $fn): mixed
    {
        return Db::transaction(static function () use ($firstId, $secondId, $fn): mixed {
            $low = min($firstId, $secondId);
            $high = max($firstId, $secondId);

            return self::act($low, static fn (self $a): mixed => self::act($high, static fn (self $b): mixed => $low === $firstId ? $fn($a, $b) : $fn($b, $a)));
        });
    }

    /** Speler met deze naam, of null. */
    public static function named(string $name): ?self
    {
        $id = Db::value('SELECT id FROM users WHERE username = ?', [$name]);

        return $id === null ? null : self::load((int) $id);
    }

    public static function create(string $name, string $email, string $password, string $gender, Role $role = Role::Member): int
    {
        return Db::transaction(static function () use ($name, $email, $password, $gender, $role): int {
            $id = Db::insert(
                'INSERT INTO users (username, email, password_hash, role, gender, created_at) VALUES (?, ?, ?, ?, ?, NOW())',
                [$name, $email, password_hash($password, PASSWORD_DEFAULT), $role->value, $gender],
            );
            Db::run('INSERT INTO players (user_id, city_id, house_id, regen_at) VALUES (?, 1, 1, NOW())', [$id]);
            self::event($id, 'hand', 'Welkom in de stad. Begin met een misdaad en train je spieren.');

            return $id;
        });
    }

    public static function event(int $id, string $icon, string $message): void
    {
        Db::run('INSERT INTO player_events (user_id, icon, message, created_at) VALUES (?, ?, ?, NOW())', [$id, $icon, $message]);
    }

    /** Geeft ervaring en verhoogt het level zolang er genoeg is. */
    public function gainXp(int $amount): void
    {
        $this->xp += $amount;
        while ($this->xp >= $this->xpNeeded) {
            $this->xp -= $this->xpNeeded;
            $this->level++;
            $this->energyMax += 2;
            $this->braveMax += 2;
            $this->healthMax += 50;
            $this->energy += 2;
            $this->brave += 2;
            $this->health += 50;
            self::event($this->id, 'trophy', "Je bent nu level {$this->level}. Je energie, lef en leven zijn gestegen.");
        }
    }

    /** Betaalt als er genoeg geld is. */
    #[\NoDiscard]
    public function pay(int $amount): bool
    {
        if ($amount < 0 || $amount > $this->cash) {
            return false;
        }
        $this->cash -= $amount;

        return true;
    }

    public function hospital(int $minutes, string $reason): void
    {
        $this->hospitalUntil = date('Y-m-d H:i:s', time() + $minutes * 60);
        $this->hospitalReason = $reason;
    }

    public function jail(int $minutes, string $reason): void
    {
        $this->jailUntil = date('Y-m-d H:i:s', time() + $minutes * 60);
        $this->jailReason = $reason;
    }

    /** Plaats in de ranglijst voor een eigenschap. */
    public function rank(string $property): int
    {
        $column = self::SKILLS[$property];

        return 1 + (int) Db::value(
            "SELECT COUNT(*) FROM players p JOIN users u ON u.id = p.user_id WHERE u.role <> 'npc' AND p.user_id <> ? AND p.{$column} > ?",
            [$this->id, $this->$property],
        );
    }

    private static function fetch(int $id, bool $lock = false): ?self
    {
        if ($lock) {
            Db::run('SELECT user_id FROM players WHERE user_id = ? FOR UPDATE', [$id]);
        }
        $row = Db::row(
            'SELECT p.*, u.username, u.role, u.gender, u.avatar, u.last_seen_at, u.created_at, c.name AS city, h.name AS house
             FROM players p
             JOIN users u ON u.id = p.user_id
             JOIN cities c ON c.id = p.city_id
             JOIN houses h ON h.id = p.house_id
             WHERE p.user_id = ?',
            [$id],
        );

        return $row === null ? null : new self($row);
    }

    private function ticksDue(): int
    {
        return intdiv(max(0, time() - strtotime((string) $this->regenAt)), (int) config('regen.seconds'));
    }

    private function regenerate(): void
    {
        $ticks = $this->ticksDue();
        if ($ticks === 0) {
            return;
        }
        $rate = config('regen.' . ($this->isVip ? 'vip' : 'normal'));
        $grow = static fn (int $now, int $max, float $perTick): int => min($max, (int) ($now + round($perTick) * $ticks)) |> (fn (int $v): int => max($now, $v));
        $this->energy = $grow($this->energy, $this->energyMax, $this->energyMax * $rate['energy']);
        $this->brave = $grow($this->brave, $this->braveMax, $this->braveMax * $rate['brave'] + 0.5);
        $this->health = $grow($this->health, $this->healthMax, $this->healthMax * $rate['health']);
        $this->will = $grow($this->will, $this->willMax, $rate['will']);
        $this->regenAt = date('Y-m-d H:i:s', strtotime((string) $this->regenAt) + $ticks * (int) config('regen.seconds'));
    }

    private function save(): void
    {
        $values = [];
        foreach (self::COLUMNS as $property => $column) {
            if ($this->$property !== $this->saved[$column]) {
                $values[$column] = $this->saved[$column] = $this->$property;
            }
        }
        if ($values === []) {
            return;
        }
        $set = implode(', ', array_map(static fn (string $column): string => "{$column} = ?", array_keys($values)));
        Db::run("UPDATE players SET {$set} WHERE user_id = ?", [...array_values($values), $this->id]);
    }

    private static function secondsTo(?string $date): int
    {
        return $date === null ? 0 : max(0, strtotime($date) - time());
    }
}
