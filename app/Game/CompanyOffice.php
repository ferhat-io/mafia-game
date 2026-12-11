<?php

/**
 * Wat de directeur beslist: aannemen, rangen, loon, kas, uitbreiden en sluiten.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class CompanyOffice
{
    private const array NOT_DIRECTOR = ['info', 'Dat mag alleen de directeur.'];
    private const array NOT_HERE = ['info', 'Die speler werkt niet in jouw bedrijf.'];

    /** @return array{string, string} */
    public static function accept(Player $director, Player $applicant, int $applicationId): array
    {
        $company = Company::ledBy($director->id);
        if ($company === null) {
            return self::NOT_DIRECTOR;
        }
        if (count(Db::all('SELECT user_id FROM company_members WHERE company_id = ? FOR UPDATE', [$company->id])) >= $company->spots) {
            return ['info', 'Alle plaatsen zijn bezet. Breid eerst uit.'];
        }
        if (!self::closeApplication($company, $applicationId, $applicant->id)) {
            return ['info', 'Die sollicitatie is er niet meer.'];
        }
        if (Work::busy($applicant) !== null) {
            return ['info', "{$applicant->name} heeft intussen ander werk."];
        }
        $rank = self::hire($company, $applicant->id);
        $company->log("{$applicant->name} werd aangenomen als " . lcfirst($rank['name']) . '.');
        Player::event($applicant->id, 'briefcase', "Je bent aangenomen bij {$company->name} als " . lcfirst($rank['name']) . '.');

        return ['good', "{$applicant->name} werkt nu voor jou."];
    }

    /** @return array{string, string} */
    public static function decline(Player $director, int $applicationId): array
    {
        $company = Company::ledBy($director->id);
        if ($company === null) {
            return self::NOT_DIRECTOR;
        }
        $applicantId = Db::value('SELECT user_id FROM company_applications WHERE id = ? AND company_id = ?', [$applicationId, $company->id]);
        if ($applicantId === null || !self::closeApplication($company, $applicationId, (int) $applicantId)) {
            return ['info', 'Die sollicitatie is er niet meer.'];
        }
        Player::event((int) $applicantId, 'x', "{$company->name} heeft je niet aangenomen.");

        return ['good', 'De sollicitatie is geweigerd.'];
    }

    /** @return array{string, string} */
    public static function fire(Player $director, Player $member): array
    {
        $company = Company::ledBy($director->id);
        if ($company === null) {
            return self::NOT_DIRECTOR;
        }
        if ($company->member($member->id) === null) {
            return self::NOT_HERE;
        }
        $company->settle($member);
        Db::run('DELETE FROM company_members WHERE user_id = ?', [$member->id]);
        $company->log("{$member->name} werd ontslagen.");
        Player::event($member->id, 'user-minus', "Je bent ontslagen bij {$company->name}.");

        return ['good', "{$member->name} is ontslagen."];
    }

    /** Geeft een werknemer een rang, met het gewone loon van die rang. */
    public static function setRank(Player $director, Player $member, int $rankId): array
    {
        $company = Company::ledBy($director->id);
        if ($company === null) {
            return self::NOT_DIRECTOR;
        }
        $rank = array_find(Company::ranksOf($company->typeId), static fn (array $r): bool => $r['id'] === $rankId);
        $row = $company->member($member->id);
        if ($rank === null || $row === null) {
            return self::NOT_HERE;
        }
        if ((int) $row['rank_id'] === $rankId) {
            return ['info', "{$member->name} heeft die rang al."];
        }
        Db::run('UPDATE company_members SET rank_id = ?, wage = ? WHERE user_id = ?', [$rankId, $rank['wage'], $member->id]);
        $text = lcfirst($rank['name']) . ' en verdient ' . cash($rank['wage']) . ' per dag';
        $company->log("{$member->name} is nu {$text}.");
        Player::event($member->id, 'briefcase', "Je bent bij {$company->name} nu {$text}.");

        return ['good', "{$member->name} is nu {$text}."];
    }

    /** @return array{string, string} */
    public static function setWage(Player $director, Player $member, int $wage): array
    {
        $company = Company::ledBy($director->id);
        if ($company === null) {
            return self::NOT_DIRECTOR;
        }
        if ($company->member($member->id) === null) {
            return self::NOT_HERE;
        }
        $max = (int) config('werk.company.max_wage');
        if ($wage > $max) {
            return ['info', 'Het loon mag hoogstens ' . cash($max) . ' per dag zijn.'];
        }
        Db::run('UPDATE company_members SET wage = ? WHERE user_id = ?', [$wage, $member->id]);
        $company->log("{$member->name} verdient nu " . cash($wage) . ' per dag.');
        Player::event($member->id, 'banknote', "Je loon bij {$company->name} is nu " . cash($wage) . ' per dag.');

        return ['good', "{$member->name} verdient nu " . cash($wage) . ' per dag.'];
    }

    /** @return array{string, string} */
    public static function bonus(Player $director, Player $member, int $amount): array
    {
        $company = Company::ledBy($director->id);
        if ($company === null) {
            return self::NOT_DIRECTOR;
        }
        if ($company->member($member->id) === null) {
            return self::NOT_HERE;
        }
        $refused = self::cannotSpend($company, $amount);
        if ($refused !== null) {
            return $refused;
        }
        $member->cash += $amount;
        $company->log("{$member->name} kreeg " . cash($amount) . ' bonus uit de kas.');
        Player::event($member->id, 'banknote', "{$company->name} gaf je " . cash($amount) . ' bonus.');

        return ['good', "{$member->name} kreeg " . cash($amount) . ' bonus.'];
    }

    /** @return array{string, string} */
    public static function withdraw(Player $director, int $amount): array
    {
        $company = Company::ledBy($director->id);
        if ($company === null) {
            return self::NOT_DIRECTOR;
        }
        $refused = self::cannotSpend($company, $amount);
        if ($refused !== null) {
            return $refused;
        }
        $director->cash += $amount;
        $company->log("{$director->name} nam " . cash($amount) . ' uit de kas.');

        return ['good', 'Je nam ' . cash($amount) . ' uit de kas.'];
    }

    /**
     * Betaalt al het achterstallige loon.
     *
     * @param array<int, Player> $players directeur en werknemers
     */
    public static function payOwed(Player $director, array $players): array
    {
        $company = Company::ledBy($director->id);
        if ($company === null) {
            return self::NOT_DIRECTOR;
        }
        if ($company->owed === 0) {
            return ['info', 'Iedereen is betaald.'];
        }
        if ($company->cash < $company->owed) {
            return ['info', 'Er zit te weinig in de kas. Steek er eerst ' . cash($company->owed - $company->cash) . ' bij.'];
        }
        $paid = 0;
        foreach ($players as $player) {
            $paid += $company->settle($player);
        }
        $company->log('Het achterstallige loon is betaald: ' . cash($paid) . '.');

        return ['good', 'Je betaalde ' . cash($paid) . ' achterstallig loon uit de kas.'];
    }

    /** Koopt extra plaatsen met geld uit de kas. */
    public static function expand(Player $director): array
    {
        $company = Company::ledBy($director->id);
        if ($company === null) {
            return self::NOT_DIRECTOR;
        }
        $max = (int) config('werk.company.max_spots');
        if ($company->spots >= $max) {
            return ['info', "Je bedrijf heeft al {$max} plaatsen, meer kan niet."];
        }
        $refused = self::cannotSpend($company, $company->spotPrice);
        if ($refused !== null) {
            return $refused;
        }
        $spots = min($max, $company->spots + (int) config('werk.company.extra_spots'));
        Db::run('UPDATE companies SET spots = ? WHERE id = ?', [$spots, $company->id]);
        $company->log("Het bedrijf is uitgebreid naar {$spots} plaatsen.");

        return ['good', "Je hebt nu plaats voor {$spots} werknemers."];
    }

    /** Koopt extra beveiliging met geld uit de kas. */
    public static function secure(Player $director): array
    {
        $company = Company::ledBy($director->id);
        if ($company === null) {
            return self::NOT_DIRECTOR;
        }
        $refused = self::cannotSpend($company, $company->securityPrice);
        if ($refused !== null) {
            return $refused;
        }
        $extra = (int) config('werk.company.extra_security');
        Db::run('UPDATE companies SET security = security + ? WHERE id = ?', [$extra, $company->id]);
        $company->log("De beveiliging is versterkt met {$extra}.");

        return ['good', 'Je beveiliging is nu ' . num($company->security + $extra) . '.'];
    }

    /** @return array{string, string} */
    public static function saveDetails(Player $director, string $name, string $description, bool $isHiring): array
    {
        $company = Company::ledBy($director->id);
        if ($company === null) {
            return self::NOT_DIRECTOR;
        }
        $reason = CompanyWork::badName($name, $company->id);
        if ($reason !== null) {
            return ['info', $reason];
        }
        Db::run('UPDATE companies SET name = ?, description = ?, is_hiring = ? WHERE id = ?', [$name, mb_substr($description, 0, 500), (int) $isHiring, $company->id]);
        if ($name !== $company->name) {
            $company->log("Het bedrijf heet nu {$name}.");
        }

        return ['good', 'De gegevens zijn bewaard.'];
    }

    /** Maakt een werknemer directeur; de oude directeur begint onderaan. */
    public static function handOver(Player $director, Player $member): array
    {
        $company = Company::ledBy($director->id);
        if ($company === null) {
            return self::NOT_DIRECTOR;
        }
        if ($company->member($member->id) === null) {
            return self::NOT_HERE;
        }
        $company->settle($member);
        Db::run('DELETE FROM company_members WHERE user_id = ?', [$member->id]);
        Db::run('UPDATE companies SET director_id = ? WHERE id = ?', [$member->id, $company->id]);
        self::hire($company, $director->id);
        $company->log("{$member->name} is de nieuwe directeur.");
        Player::event($member->id, 'crown', "Je bent nu directeur van {$company->name}.");

        return ['good', "{$member->name} is nu directeur. Jij werkt er als gewone werknemer."];
    }

    /**
     * Sluit het bedrijf: eerst het achterstallige loon, dan de rest van de kas naar de directeur.
     *
     * @param array<int, Player> $players directeur en werknemers
     */
    public static function close(Player $director, array $players): array
    {
        $company = Company::ledBy($director->id);
        if ($company === null) {
            return self::NOT_DIRECTOR;
        }
        foreach ($players as $player) {
            if ($player->id !== $director->id && $company->member($player->id) !== null) {
                $company->settle($player);
                Player::event($player->id, 'building-2', "{$company->name} is gesloten. Je bent je werk kwijt.");
            }
        }
        $rest = (int) Db::value('SELECT cash FROM companies WHERE id = ? FOR UPDATE', [$company->id]);
        Db::run('DELETE FROM companies WHERE id = ?', [$company->id]);
        $director->cash += $rest;

        return ['good', "{$company->name} is gesloten." . ($rest > 0 ? ' Je kreeg ' . cash($rest) . ' uit de kas.' : '')];
    }

    /** Neemt het bedrag uit de kas, of zegt waarom dat niet kan. */
    private static function cannotSpend(Company $company, int $amount): ?array
    {
        return match (true) {
            $amount < 1 => ['info', 'Vul een bedrag in.'],
            $company->owed > 0 => ['info', 'Betaal eerst het achterstallige loon van ' . cash($company->owed) . '.'],
            !$company->take($amount) => ['info', 'Zoveel zit er niet in de kas.'],
            default => null,
        };
    }

    private static function closeApplication(Company $company, int $applicationId, int $applicantId): bool
    {
        return Db::run('DELETE FROM company_applications WHERE id = ? AND company_id = ? AND user_id = ?', [$applicationId, $company->id, $applicantId])->rowCount() === 1;
    }

    /** Zet iemand op de loonlijst in de laagste rang. */
    private static function hire(Company $company, int $playerId): array
    {
        $rank = array_first(Company::ranksOf($company->typeId));
        Db::run('INSERT INTO company_members (user_id, company_id, rank_id, wage, joined_at) VALUES (?, ?, ?, ?, NOW())', [$playerId, $company->id, $rank['id'], $rank['wage']]);
        Db::run('DELETE FROM company_applications WHERE user_id = ?', [$playerId]);

        return $rank;
    }
}
