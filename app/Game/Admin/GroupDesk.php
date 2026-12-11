<?php

/**
 * Bendes en bedrijven bekijken, crediteren, aanpassen en opheffen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game\Admin;

use App\Core\Db;
use App\Game\{Company, CompanyOffice, CompanyWork, Gang, GangLeadership, GangMembers, GangVault, Player, Work};

final class GroupDesk
{
    public static function creditGang(Player $actor, int $id, bool $take, int $cash, int $crystals, string $reason): string
    {
        Rights::need($actor, 'groups');
        self::amounts($cash, $crystals);
        self::reason($reason);

        return Gang::locked($id, static function (Gang $gang) use ($actor, $take, $cash, $crystals, $reason): string {
            if ($take && ($cash > $gang->cash || $crystals > $gang->crystals)) {
                throw new Refusal('In de kas zit maar ' . GangVault::text($gang->cash, $gang->crystals, 'niets') . '.');
            }
            $what = GangVault::text($cash, $crystals);
            if ($take) {
                Db::run('UPDATE gangs SET cash = cash - ?, crystals = crystals - ? WHERE id = ?', [$cash, $crystals, $gang->id]);
            } else {
                GangVault::add($gang->id, $cash, $crystals);
            }
            Gang::log($gang->id, 'vault', 'banknote', $take ? "De crew nam {$what} uit de kas. Reden: {$reason}" : "De crew stak {$what} in de kas. Reden: {$reason}");
            StaffLog::add($actor, 'groep', ($take ? "nam {$what} uit de kas van bende {$gang->name}" : "gaf bende {$gang->name} {$what}") . ". Reden: {$reason}");

            return $take ? "Je nam {$what} uit de kas van {$gang->name}." : "{$gang->name} kreeg {$what}.";
        });
    }

    /** @return list<Field> */
    public static function gangFields(): array
    {
        return [
            new Field('name', 'Naam', 'text', 3, (int) config('bendes.name_max')),
            new Field('tag', 'Teken', 'text', 0, (int) config('bendes.tag_max'), 'Letters of cijfers', optional: true),
            new Field('respect', 'Respect', 'int', 1, 1_000_000),
            new Field('capacity', 'Plaatsen', 'int', 1, 1000),
            new Field('description', 'Omschrijving', 'long', 0, (int) config('bendes.description_max'), optional: true),
            new Field('announcement', 'Mededeling voor de leden', 'long', 0, (int) config('bendes.announcement_max'), optional: true),
        ];
    }

    public static function editGang(Player $actor, int $id, array $input): string
    {
        Rights::need($actor, 'groups');
        [$name, $tag] = GangLeadership::names((string) ($input['name'] ?? ''), trim((string) ($input['tag'] ?? '')));

        return Gang::locked($id, static function (Gang $gang) use ($actor, $input, $name, $tag): string {
            GangLeadership::free($name, $gang->id);
            $changes = [];
            $values = [];
            foreach (self::gangFields() as $field) {
                $value = match ($field->name) {
                    'name' => $name,
                    'tag' => $tag,
                    default => $field->read((string) ($input[$field->name] ?? '')),
                };
                if ($value !== $gang->{$field->name}) {
                    $values[$field->name] = $value;
                    $changes[] = $field->lower() . ($field->type === 'long' ? ' herschreven' : ": {$field->say($gang->{$field->name})} werd {$field->say($value)}");
                }
            }
            if ($values === []) {
                throw new Refusal('Er is niets veranderd.');
            }
            if (($values['capacity'] ?? $gang->size) < $gang->size) {
                throw new Refusal("Er zitten al {$gang->size} leden in deze bende.");
            }
            Db::run('UPDATE gangs SET ' . implode(', ', array_map(static fn (string $c): string => "{$c} = ?", array_keys($values))) . ' WHERE id = ?', [...array_values($values), $gang->id]);
            $text = implode(', ', $changes);
            Gang::log($gang->id, 'settings', 'pencil', "De crew paste de bende aan: {$text}.");
            StaffLog::add($actor, 'groep', "paste bende {$gang->name} aan: {$text}");

            return "{$name} is aangepast.";
        });
    }

    /** Stopt een oorlog zonder winnaar. */
    public static function endWar(Player $actor, int $warId): string
    {
        Rights::need($actor, 'groups');
        $war = Db::row('SELECT w.attacker_id, w.defender_id, a.name AS attacker, b.name AS defender FROM gang_wars w JOIN gangs a ON a.id = w.attacker_id JOIN gangs b ON b.id = w.defender_id WHERE w.id = ?', [$warId]) ?? throw new Refusal('Die oorlog is al voorbij.');

        return Gang::lockedBoth((int) $war['attacker_id'], (int) $war['defender_id'], static function (Gang $a, Gang $b) use ($actor, $warId): string {
            Db::run('DELETE FROM gang_wars WHERE id = ?', [$warId]);
            foreach ([[$a, $b], [$b, $a]] as [$gang, $other]) {
                Gang::log($gang->id, 'war', 'flag', "De crew maakte een einde aan de oorlog met {$other->name}.");
                $gang->tell('flag', "De crew maakte een einde aan de oorlog met {$other->name}.");
            }
            StaffLog::add($actor, 'groep', "stopte de oorlog tussen {$a->name} en {$b->name}");

            return "De oorlog tussen {$a->name} en {$b->name} is voorbij.";
        });
    }

    /** Heft een bende op: de kas gaat naar de leden, zoals wanneer de leider het doet. */
    public static function endGang(Player $actor, int $id, string $typed, string $reason): string
    {
        Rights::need($actor, 'delete');
        self::reason($reason);
        GangMembers::repair();
        $gang = Gang::find($id) ?? throw new Refusal('Die bende bestaat niet meer.');
        self::typed($typed, $gang->name);
        $leader = $gang->leaderId === null ? null : Player::load($gang->leaderId);
        $members = $gang->memberIds();
        $leader === null ? Db::run('DELETE FROM gangs WHERE id = ?', [$id]) : GangMembers::disband($leader);
        foreach ($members as $member) {
            Player::event($member, 'gavel', mb_substr("De crew heeft {$gang->name} opgeheven. Reden: {$reason}", 0, 255));
        }
        StaffLog::add($actor, 'groep', "hief bende {$gang->name} op (" . count($members) . " leden). Reden: {$reason}");

        return "{$gang->name} is opgeheven. De kas is verdeeld onder de leden.";
    }

    public static function creditCompany(Player $actor, int $id, bool $take, int $cash, string $reason): string
    {
        Rights::need($actor, 'groups');
        self::amounts($cash, 0);
        self::reason($reason);

        return self::lockedCompany($id, static function (Company $company) use ($actor, $take, $cash, $reason): string {
            if (!$take) {
                $company->fill($cash);
            } elseif (!$company->take($cash)) {
                throw new Refusal('In de kas zit maar ' . cash($company->cash) . '.');
            }
            $company->log(mb_substr('De crew ' . ($take ? 'nam ' . cash($cash) . ' uit' : 'stak ' . cash($cash) . ' in') . " de kas. Reden: {$reason}", 0, 255));
            StaffLog::add($actor, 'groep', ($take ? 'nam ' . cash($cash) . " uit de kas van bedrijf {$company->name}" : "gaf bedrijf {$company->name} " . cash($cash)) . ". Reden: {$reason}");

            return $take ? 'Je nam ' . cash($cash) . " uit de kas van {$company->name}." : "{$company->name} kreeg " . cash($cash) . '.';
        });
    }

    /** @return list<Field> */
    public static function companyFields(): array
    {
        return [
            new Field('name', 'Naam', 'text', 3, 40),
            new Field('spots', 'Plaatsen', 'int', 1, 1000),
            new Field('security', 'Beveiliging', 'int', 0, 1_000_000),
            new Field('rating', 'Naam in de stad', 'int', 0, (int) config('werk.company.rating_max'), 'Bepaalt de sterren en de klanten'),
            new Field('description', 'Omschrijving', 'long', 0, 500, optional: true),
        ];
    }

    public static function editCompany(Player $actor, int $id, array $input): string
    {
        Rights::need($actor, 'groups');

        return self::lockedCompany($id, static function (Company $company) use ($actor, $input): string {
            $changes = [];
            $values = [];
            foreach (self::companyFields() as $field) {
                $value = $field->read((string) ($input[$field->name] ?? ''));
                if ($value !== $company->{$field->name}) {
                    $values[$field->name] = $value;
                    $changes[] = $field->lower() . ($field->type === 'long' ? ' herschreven' : ": {$field->say($company->{$field->name})} werd {$field->say($value)}");
                }
            }
            $bad = isset($values['name']) ? CompanyWork::badName($values['name'], $company->id) : null;
            if ($values === [] || $bad !== null) {
                throw new Refusal($bad ?? 'Er is niets veranderd.');
            }
            if (($values['spots'] ?? $company->staff) < $company->staff) {
                throw new Refusal("Er werken al {$company->staff} mensen in dit bedrijf.");
            }
            Db::run('UPDATE companies SET ' . implode(', ', array_map(static fn (string $c): string => "{$c} = ?", array_keys($values))) . ' WHERE id = ?', [...array_values($values), $company->id]);
            $text = implode(', ', $changes);
            $company->log(mb_substr("De crew paste het bedrijf aan: {$text}.", 0, 255));
            StaffLog::add($actor, 'groep', "paste bedrijf {$company->name} aan: {$text}");

            return 'Het bedrijf is aangepast.';
        });
    }

    /** Sluit een bedrijf: het achterstallige loon wordt betaald, de rest van de kas gaat naar de directeur. */
    public static function endCompany(Player $actor, int $id, string $typed, string $reason): string
    {
        Rights::need($actor, 'delete');
        self::reason($reason);
        $company = Company::find($id) ?? throw new Refusal('Dat bedrijf bestaat niet meer.');
        self::typed($typed, $company->name);
        $ids = [$company->directorId, ...array_map(intval(...), array_column($company->members(), 'user_id'))];
        Work::withPlayers($ids, static fn (array $players): array => CompanyOffice::close($players[$company->directorId], $players));
        Player::event($company->directorId, 'gavel', mb_substr("De crew heeft je bedrijf {$company->name} gesloten. Reden: {$reason}", 0, 255));
        StaffLog::add($actor, 'groep', "sloot bedrijf {$company->name}. Reden: {$reason}");

        return "{$company->name} is gesloten. Wat er in de kas zat, kreeg de directeur.";
    }

    /** @param callable(Company): string $fn */
    private static function lockedCompany(int $id, callable $fn): string
    {
        return Db::transaction(static function () use ($id, $fn): string {
            Db::row('SELECT id FROM companies WHERE id = ? FOR UPDATE', [$id]) ?? throw new Refusal('Dat bedrijf bestaat niet meer.');

            return $fn(Company::find($id));
        });
    }

    private static function amounts(int $cash, int $crystals): void
    {
        if (($cash < 1 && $crystals < 1) || $cash > Credit::MAX_CASH || $crystals > Credit::MAX_CRYSTALS) {
            throw new Refusal('Vul een bedrag in tot ' . cash(Credit::MAX_CASH) . ', of kristallen tot ' . num(Credit::MAX_CRYSTALS) . '.');
        }
    }

    private static function reason(string $reason): void
    {
        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 150) {
            throw new Refusal('Schrijf een reden van 3 tot 150 tekens.');
        }
    }

    private static function typed(string $typed, string $name): void
    {
        if ($typed !== $name) {
            throw new Refusal("Typ de naam {$name} juist over om dit te doen.");
        }
    }
}
