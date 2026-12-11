<?php

/**
 * Stand, rol, VIP, naam en account van een speler aanpassen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game\Admin;

use App\Core\Db;
use App\Game\{Avatar, Company, CompanyOffice, CompanyWork, Gang, GangArmory, GangMembers, House, Player, Profile, Role, Work};

final class PlayerEdit
{
    private const int MANY = 4_000_000_000;

    /** @return array<string, list<Field>> kop => velden; de naam is de eigenschap van Player */
    public static function fields(): array
    {
        $int = static fn (string $name, string $label, int $max = self::MANY, int $min = 0): Field => new Field($name, $label, 'int', $min, $max);
        $money = static fn (string $name, string $label, bool $optional = false): Field => new Field($name, $label, 'money', 0, 900_000_000_000_000, $optional ? 'Leeg is geen rekening' : '', $optional);
        $skill = static fn (string $name, string $label): Field => new Field($name, $label, 'decimal', 0, 99_999_999_999);

        return [
            'Bezit' => [$money('cash', 'Op zak'), $int('crystals', 'Kristallen'), $money('bank', 'Bank', true), $money('cyberBank', 'Cyberbank', true), $int('companyPoints', 'Bedrijfspunten'), $int('streetTurns', 'Beurten achterbuurt', 10000)],
            'Groei' => [$int('level', 'Level', 10000, 1), new Field('xp', 'Ervaring', 'int', 0, 900_000_000_000_000), $int('crimeXp', 'Misdaadervaring')],
            'Eigenschappen' => [$skill('strength', 'Kracht'), $skill('agility', 'Snelheid'), $skill('guardSkill', 'Verdediging'), $skill('labour', 'Werkkracht'), $skill('iq', 'IQ'), $skill('robSkill', 'Roofkunst')],
            'Meters' => [
                $int('energy', 'Energie'), $int('energyMax', 'Energie, hoogstens', self::MANY, 1), $int('brave', 'Lef'), $int('braveMax', 'Lef, hoogstens', self::MANY, 1),
                $int('will', 'Wil'), $int('willMax', 'Wil, hoogstens', self::MANY, 1), $int('health', 'Leven'), $int('healthMax', 'Leven, hoogstens', self::MANY, 1),
            ],
            'Plaats' => [
                new Field('cityId', 'Stad', 'choice', options: static fn (): array => array_column(Db::all('SELECT id, name FROM cities ORDER BY min_level, id'), 'name', 'id')),
                new Field('houseId', 'Huis', 'choice', help: 'Past ook de hoogste wil aan', options: static fn (): array => array_column(House::all(), 'name', 'id')),
            ],
        ];
    }

    /** Bewaart alleen wat veranderde sinds het formulier getoond werd, want de speler speelt intussen verder. */
    public static function stats(Player $actor, int $targetId, array $input): string
    {
        Rights::need($actor, 'edit');

        return Player::act($targetId, static function (Player $target) use ($actor, $input): string {
            Rights::needOver($actor, $target);
            $changes = [];
            foreach (array_merge(...array_values(self::fields())) as $field) {
                $sent = $input[$field->name] ?? null;
                if (!is_string($sent) || trim($sent) === ($input["was_{$field->name}"] ?? null)) {
                    continue;
                }
                $old = $target->{$field->name};
                $new = $field->read($sent);
                $target->{$field->name} = is_float($old) ? (float) $new : $new;
                $changes[] = $field->lower() . ": {$field->say($old)} werd {$field->say($new)}";
                if ($field->name === 'houseId') {
                    $target->willMax = House::find($new)->willMax;
                    $target->will = min($target->will, $target->willMax);
                }
            }
            if ($changes === []) {
                throw new Refusal('Er is niets veranderd.');
            }
            foreach (['energy' => 'Energie', 'brave' => 'Lef', 'will' => 'Wil', 'health' => 'Leven'] as $stat => $label) {
                if ($target->$stat > $target->{"{$stat}Max"}) {
                    throw new Refusal("{$label} kan niet hoger zijn dan " . num($target->{"{$stat}Max"}) . ', het hoogste voor deze speler.');
                }
            }
            StaffLog::add($actor, 'speler', "paste {$target->name} aan: " . implode(', ', $changes), $target);

            return "{$target->name} is aangepast: " . implode(', ', $changes) . '.';
        });
    }

    public static function role(Player $actor, int $targetId, string $role): string
    {
        Rights::need($actor, 'edit');
        $new = Role::tryFrom($role);
        if ($new === null || $new === Role::Npc) {
            throw new Refusal('Kies een rol.');
        }

        return Player::act($targetId, static function (Player $target) use ($actor, $new): string {
            Rights::needOver($actor, $target);
            if ($target->role === Role::Npc) {
                throw new Refusal("{$target->name} is geen echte speler.");
            }
            if ($target->role === $new) {
                throw new Refusal("{$target->name} is dat al.");
            }
            self::keepAdmin($target);
            Db::run('UPDATE users SET role = ? WHERE id = ?', [$new->value, $target->id]);
            [$before, $after] = [lcfirst(Rights::label($target->role)), lcfirst(Rights::label($new))];
            Player::event($target->id, 'shield', $new === Role::Member ? 'Je hoort niet meer bij de crew.' : "Je bent nu {$after} bij de crew.");
            StaffLog::add($actor, 'speler', "veranderde de rol van {$target->name}: {$before} werd {$after}", $target);

            return "{$target->name} is nu {$after}.";
        });
    }

    /** Geeft dagen VIP, of zet ze stop. */
    public static function vip(Player $actor, int $targetId, int $days): string
    {
        Rights::need($actor, 'edit');
        if ($days < 0 || $days > 3650) {
            throw new Refusal('Kies een aantal dagen van 0 tot 3.650.');
        }

        return Player::act($targetId, static function (Player $target) use ($actor, $days): string {
            Rights::needOver($actor, $target);
            if ($days === 0) {
                if (!$target->isVip) {
                    throw new Refusal("{$target->name} heeft geen VIP.");
                }
                $target->vipUntil = null;
                Player::event($target->id, 'crown', 'Je VIP is stopgezet door de crew.');
                StaffLog::add($actor, 'speler', "zette de VIP van {$target->name} stop", $target);

                return "{$target->name} heeft geen VIP meer.";
            }
            $from = $target->isVip ? strtotime((string) $target->vipUntil) : time();
            $target->vipUntil = date('Y-m-d H:i:s', $from + $days * 86400);
            $text = num($days) . ($days === 1 ? ' dag' : ' dagen') . ' VIP';
            Player::event($target->id, 'crown', "De crew gaf je {$text}.");
            StaffLog::add($actor, 'speler', "gaf {$target->name} {$text}", $target);

            return "{$target->name} kreeg {$text}, tot " . day($target->vipUntil) . '.';
        });
    }

    public static function rename(Player $actor, int $targetId, string $name): string
    {
        Rights::need($actor, 'edit');

        return Player::act($targetId, static function (Player $target) use ($actor, $name): string {
            Rights::needOver($actor, $target);
            $error = match (true) {
                !preg_match('/^[A-Za-z0-9_-]{4,20}$/', $name) => 'Kies een naam van 4 tot 20 letters of cijfers.',
                $name === $target->name => 'Zo heet deze speler al.',
                Db::value('SELECT 1 FROM users WHERE username = ? AND id <> ?', [$name, $target->id]) !== null, Profile::nameReserved($name, $target->id) => 'Deze naam is al bezet.',
                default => null,
            };
            if ($error !== null) {
                throw new Refusal($error);
            }
            Db::run('UPDATE users SET username = ? WHERE id = ?', [$name, $target->id]);
            Db::run('INSERT INTO name_changes (user_id, old_name, new_name, created_at) VALUES (?, ?, ?, NOW())', [$target->id, $target->name, $name]);
            Player::event($target->id, 'pencil', "De crew veranderde je naam in {$name}. Log voortaan in met die naam.");
            StaffLog::add($actor, 'speler', "veranderde de naam {$target->name} in {$name}", $target);

            return "{$target->name} heet nu {$name}.";
        });
    }

    /** Oude namen mogen weer door anderen genomen worden, en de speler mag meteen opnieuw van naam veranderen. */
    public static function freeNames(Player $actor, int $targetId): string
    {
        Rights::need($actor, 'edit');

        return Player::act($targetId, static function (Player $target) use ($actor): string {
            Rights::needOver($actor, $target);
            $names = self::oldNames($target->id);
            Db::run('DELETE FROM name_changes WHERE user_id = ?', [$target->id]);
            Db::run('UPDATE users SET name_changed_at = NULL WHERE id = ?', [$target->id]);
            StaffLog::add($actor, 'speler', "gaf de naam van {$target->name} vrij" . ($names === [] ? '' : ': ' . implode(', ', $names)), $target);

            return "{$target->name} kan meteen een nieuwe naam kiezen." . ($names === [] ? '' : ' Vrij voor anderen: ' . implode(', ', $names) . '.');
        });
    }

    /** @return list<string> */
    public static function oldNames(int $id): array
    {
        return array_column(Db::all('SELECT DISTINCT old_name FROM name_changes WHERE user_id = ?', [$id]), 'old_name');
    }

    public static function email(Player $actor, int $targetId, string $email): string
    {
        Rights::need($actor, 'edit');
        $email = strtolower($email);

        return Player::act($targetId, static function (Player $target) use ($actor, $email): string {
            Rights::needOver($actor, $target);
            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 190) {
                throw new Refusal('Dit e-mailadres klopt niet.');
            }
            if (Db::value('SELECT 1 FROM users WHERE email = ?', [$email]) !== null) {
                throw new Refusal('Dit e-mailadres heeft al een account.');
            }
            Db::run('UPDATE users SET email = ? WHERE id = ?', [$email, $target->id]);
            StaffLog::add($actor, 'speler', "veranderde het e-mailadres van {$target->name}", $target);

            return "Het e-mailadres van {$target->name} is veranderd.";
        });
    }

    /** Maakt een nieuw account. */
    public static function create(Player $actor, string $name, string $email, string $password, string $gender): string
    {
        Rights::need($actor, 'edit');
        $email = strtolower($email);
        $error = match (true) {
            !preg_match('/^[A-Za-z0-9_-]{4,20}$/', $name) => 'Kies een naam van 4 tot 20 letters of cijfers.',
            Db::value('SELECT 1 FROM users WHERE username = ?', [$name]) !== null, Profile::nameReserved($name) => 'Deze naam is al bezet.',
            filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 190 => 'Dit e-mailadres klopt niet.',
            Db::value('SELECT 1 FROM users WHERE email = ?', [$email]) !== null => 'Dit e-mailadres heeft al een account.',
            mb_strlen($password) < 8 => 'Kies een wachtwoord van minstens 8 tekens.',
            default => null,
        };
        if ($error !== null) {
            throw new Refusal($error);
        }
        $id = Player::create($name, $email, $password, $gender === 'female' ? 'female' : 'male');
        StaffLog::add($actor, 'speler', "maakte het account {$name} aan", Player::load($id));

        return "Het account {$name} is gemaakt.";
    }

    /** Verwijdert een account voorgoed; werk en bende worden eerst netjes afgehandeld. */
    public static function remove(Player $actor, int $targetId, string $typed): string
    {
        Rights::need($actor, 'delete');
        $target = Player::load($targetId) ?? throw new Refusal('Die speler bestaat niet meer.');
        Rights::needOver($actor, $target);
        if ($typed !== $target->name) {
            throw new Refusal("Typ de naam {$target->name} juist over om het account te verwijderen.");
        }
        Db::transaction(static fn () => self::keepAdmin($target));
        self::leaveWork($target);
        self::leaveGang($target);
        Avatar::remove($target->id);
        Db::transaction(static function () use ($actor, $target): void {
            StaffLog::add($actor, 'speler', "verwijderde het account {$target->name} (level {$target->level})");
            Db::run('DELETE FROM users WHERE id = ?', [$target->id]);
        });
        GangMembers::repair();

        return "Het account {$target->name} is verwijderd.";
    }

    private static function leaveWork(Player $target): void
    {
        $company = Company::of($target->id);
        if ($company === null) {
            return;
        }
        if (!$company->isLedBy($target->id)) {
            Player::act($target->id, CompanyWork::leave(...));

            return;
        }
        $ids = [$target->id, ...array_map(intval(...), array_column($company->members(), 'user_id'))];
        Work::withPlayers($ids, static fn (array $players): array => CompanyOffice::close($players[$target->id], $players));
    }

    /** Geleende wapens gaan terug naar de bende; een bende zonder leider krijgt een nieuwe. */
    private static function leaveGang(Player $target): void
    {
        if ($target->gangId === null) {
            return;
        }
        Gang::locked($target->gangId, static fn (Gang $gang): mixed => Player::act($target->id, static function (Player $player) use ($gang): void {
            GangArmory::settle($gang, $player, true);
            $player->gangId = $player->gangJoinedAt = null;
            Gang::log($gang->id, 'members', 'user-minus', "{$player->name} zit niet meer in de bende.");
        }));
    }

    /** Er moet altijd een beheerder overblijven (binnen een transactie). */
    private static function keepAdmin(Player $target): void
    {
        if ($target->role === Role::Admin && count(Db::all("SELECT id FROM users WHERE role = 'admin' FOR UPDATE")) <= 1) {
            throw new Refusal("{$target->name} is de laatste beheerder. Maak eerst iemand anders beheerder.");
        }
    }
}
