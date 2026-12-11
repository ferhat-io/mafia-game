<?php

/**
 * Wat een speler met een bedrijf doet: oprichten, solliciteren, storten, overvallen en punten inwisselen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class CompanyWork
{
    private const int MAX_MESSAGE = 500;

    /** Waarom een naam niet mag, of null. */
    public static function badName(string $name, int $exceptId = 0): ?string
    {
        if (!preg_match("/^[\p{L}\p{N}][\p{L}\p{N} .,'&-]{2,39}$/u", $name)) {
            return 'Kies een naam van 3 tot 40 letters of cijfers.';
        }

        return Db::value('SELECT 1 FROM companies WHERE name = ? AND id <> ? LOCK IN SHARE MODE', [$name, $exceptId]) === null ? null : 'Die naam is al bezet.';
    }

    /** @return array{string, string} */
    public static function found(Player $player, int $typeId, string $name): array
    {
        $type = Db::row('SELECT * FROM company_types WHERE id = ?', [$typeId]);
        if ($type === null) {
            return ['info', 'Kies een soort bedrijf.'];
        }
        $level = (int) config('werk.company.min_level');
        $reason = ($player->level < $level ? "Een bedrijf oprichten kan vanaf level {$level}." : null) ?? Work::busy($player) ?? self::badName($name);
        if ($reason !== null) {
            return ['info', $reason];
        }
        if (!$player->pay((int) $type['price'])) {
            return ['info', 'Je komt nog ' . cash((int) $type['price'] - $player->cash) . ' tekort.'];
        }
        $id = Db::insert(
            'INSERT INTO companies (type_id, director_id, name, spots, security, created_at) VALUES (?, ?, ?, ?, ?, NOW())',
            [$typeId, $player->id, $name, $type['start_spots'], (int) config('werk.company.start_security')],
        );
        Db::run('DELETE FROM company_applications WHERE user_id = ?', [$player->id]);
        Company::find($id)->log("{$player->name} richtte {$name} op.");

        return ['good', "{$name} is van jou. Zoek nu werknemers: hoe meer mensen elke dag langskomen, hoe meer klanten."];
    }

    /** Waarom de speler hier niet kan solliciteren, of null. */
    public static function cannotApply(Player $player, Company $company): ?string
    {
        return match (true) {
            !$company->isHiring => 'Dit bedrijf zoekt nu niemand',
            $company->staff >= $company->spots => 'Alle plaatsen zijn bezet',
            Db::value('SELECT 1 FROM company_applications WHERE user_id = ? AND company_id = ? LOCK IN SHARE MODE', [$player->id, $company->id]) !== null => 'Je sollicitatie ligt bij de directeur',
            default => ($busy = Work::busy($player)) === null ? null : rtrim($busy, '.'),
        };
    }

    /** @return array{string, string} */
    public static function apply(Player $player, int $companyId, string $message): array
    {
        $company = Company::find($companyId);
        if ($company === null) {
            return ['info', 'Dat bedrijf bestaat niet meer.'];
        }
        $reason = self::cannotApply($player, $company);
        if ($reason !== null) {
            return ['info', $reason . '.'];
        }
        if ($message === '' || mb_strlen($message) > self::MAX_MESSAGE) {
            return ['info', 'Schrijf waarom ze jou moeten nemen, in hoogstens ' . self::MAX_MESSAGE . ' tekens.'];
        }
        Db::run('INSERT INTO company_applications (company_id, user_id, message, created_at) VALUES (?, ?, ?, NOW())', [$companyId, $player->id, $message]);
        Player::event($company->directorId, 'user-plus', "{$player->name} solliciteert bij {$company->name}.");

        return ['good', "Je sollicitatie bij {$company->name} is verstuurd. De directeur beslist."];
    }

    /** @return array{string, string} */
    public static function cancelApplication(Player $player, int $companyId): array
    {
        $gone = Db::run('DELETE FROM company_applications WHERE user_id = ? AND company_id = ?', [$player->id, $companyId])->rowCount() === 1;

        return $gone ? ['good', 'Je sollicitatie is ingetrokken.'] : ['info', 'Die sollicitatie is er niet meer.'];
    }

    /** @return array{string, string} */
    public static function leave(Player $player): array
    {
        $company = Company::of($player->id);
        if ($company === null) {
            return ['info', 'Je werkt niet in een bedrijf.'];
        }
        if ($company->isLedBy($player->id)) {
            return ['info', 'Een directeur kan niet opstappen. Geef de leiding door of sluit het bedrijf.'];
        }
        $company->settle($player);
        Db::run('DELETE FROM company_members WHERE user_id = ?', [$player->id]);
        $company->log("{$player->name} nam ontslag.");
        Player::event($company->directorId, 'user-minus', "{$player->name} nam ontslag bij {$company->name}.");

        return ['good', "Je werkt niet meer bij {$company->name}."];
    }

    /** @return array{string, string} */
    public static function deposit(Player $player, int $amount): array
    {
        $company = Company::of($player->id);
        if ($company === null) {
            return ['info', 'Je werkt niet in een bedrijf.'];
        }
        if ($amount < 1) {
            return ['info', 'Vul in hoeveel je in de kas wil steken.'];
        }
        if (!$player->pay($amount)) {
            return ['info', 'Zoveel geld heb je niet op zak.'];
        }
        $company->fill($amount);
        $company->log("{$player->name} stak " . cash($amount) . ' in de kas.');

        return ['good', 'Je stak ' . cash($amount) . ' in de kas.'];
    }

    /** Waarom de speler dit bedrijf nu niet kan overvallen, of null. */
    public static function cannotRob(Player $player, Company $company): ?string
    {
        return match (true) {
            $player->blocked !== null => $player->blocked['text'],
            Work::companyId($player->id) === $company->id => 'Je eigen bedrijf overval je niet',
            Db::value('SELECT 1 FROM company_robberies WHERE user_id = ? AND created_at >= CURDATE() LIMIT 1 LOCK IN SHARE MODE', [$player->id]) !== null => 'Je deed vandaag al een overval',
            default => null,
        };
    }

    /** @return array{string, string} */
    public static function rob(Player $player, int $companyId): array
    {
        $company = Company::find($companyId);
        if ($company === null) {
            return ['info', 'Dat bedrijf bestaat niet meer.'];
        }
        $reason = self::cannotRob($player, $company);
        if ($reason !== null) {
            return ['info', $reason . '.'];
        }
        $vault = Db::row('SELECT cash, security FROM companies WHERE id = ? FOR UPDATE', [$companyId]);
        $success = $player->robSkill > (int) $vault['security'];
        $loot = $success ? intdiv((int) $vault['cash'], random_int(...config('werk.company.rob_share'))) : 0;
        Db::run('INSERT INTO company_robberies (user_id, company_id, is_success, cash, created_at) VALUES (?, ?, ?, ?, NOW())', [$player->id, $companyId, (int) $success, $loot]);

        if (!$success) {
            $minutes = random_int(...config('werk.company.rob_jail'));
            $player->jail($minutes, "Opgepakt bij een overval op {$company->name}");
            Db::run('UPDATE companies SET security = security + 1 WHERE id = ?', [$companyId]);
            $company->log("{$player->name} wilde ons overvallen en werd opgepakt.");
            Player::event($company->directorId, 'shield', "{$player->name} wilde {$company->name} overvallen en werd opgepakt.");

            return ['bad', "De beveiliging van {$company->name} was te sterk. Je zit {$minutes} minuten in de cel."];
        }

        $player->cash += $loot;
        Db::run('UPDATE companies SET cash = cash - ?, security = IF(security > 0, security - 1, 0) WHERE id = ?', [$loot, $companyId]);
        $company->log('Een inbreker ging ervandoor met ' . cash($loot) . '.');
        Player::event($company->directorId, 'siren', "{$company->name} werd overvallen. Er is " . cash($loot) . ' weg.');

        return $loot > 0
            ? ['good', "Je kraakt de kluis van {$company->name} en loopt weg met " . cash($loot) . '.']
            : ['info', "Je raakt binnen bij {$company->name}, maar de kluis is leeg."];
    }

    /** @return array{string, string} */
    public static function redeem(Player $player, string $key): array
    {
        $perk = config('werk.company.perks')[$key] ?? null;
        if ($perk === null) {
            return ['info', 'Dat voordeel bestaat niet.'];
        }
        if (Work::companyId($player->id) === null) {
            return ['info', 'Je moet in een bedrijf werken om je punten in te wisselen.'];
        }
        if ($player->companyPoints < $perk['cost']) {
            return ['info', 'Je komt nog ' . num($perk['cost'] - $player->companyPoints) . ' punten tekort.'];
        }
        $player->companyPoints -= $perk['cost'];
        Gains::apply($player, $perk['gains']);

        return ['good', 'Je wint ' . Gains::text($perk['gains']) . " voor {$perk['cost']} punten."];
    }
}
