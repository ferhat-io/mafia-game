<?php

/**
 * Elke nacht: klanten, omzet, loon en groei van elk bedrijf.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class CompanyNight
{
    public static function run(): void
    {
        foreach (Db::all('SELECT id FROM companies ORDER BY id') as $row) {
            try {
                self::one((int) $row['id']);
            } catch (\Throwable $e) {
                error_log("Nacht van bedrijf {$row['id']}: {$e}");
            }
        }
    }

    public static function one(int $companyId): void
    {
        $ids = array_column(Db::all('SELECT director_id AS id FROM companies WHERE id = ? UNION SELECT user_id FROM company_members WHERE company_id = ?', [$companyId, $companyId]), 'id');
        Work::withPlayers(array_map(intval(...), $ids), static fn (array $players) => self::settle($companyId, $players));
    }

    /** @param array<int, Player> $players iedereen van het bedrijf */
    private static function settle(int $companyId, array $players): void
    {
        Db::run('SELECT id FROM companies WHERE id = ? FOR UPDATE', [$companyId]);
        $row = Db::row('SELECT c.*, t.price, t.growth FROM companies c JOIN company_types t ON t.id = c.type_id WHERE c.id = ?', [$companyId]);
        $company = $row === null ? null : Company::find($companyId);
        if ($company === null) {
            return;
        }
        $rules = config('werk.company');
        $points = (int) $rules['points'];

        // Wie de voorbije dag speelde, trekt klanten aan.
        $active = count(array_filter($players, static fn (Player $p): bool => $p->lastSeen !== null && time() - strtotime($p->lastSeen) < 86400));
        [$low, $high] = $rules['customers'];
        $customers = (int) $row['rating'] * $active + random_int((int) ($row['price'] * $low), (int) ($row['price'] * $high));
        $profit = $customers + random_int(...$rules['tips']);
        $cash = (int) $row['cash'] + $profit;
        $wages = 0;
        $owed = 0;

        Db::run('SELECT user_id FROM company_members WHERE company_id = ? FOR UPDATE', [$companyId]);
        foreach (Db::all('SELECT m.*, r.strength_gain, r.labour_gain, r.iq_gain FROM company_members m JOIN company_ranks r ON r.id = m.rank_id WHERE m.company_id = ? ORDER BY m.joined_at', [$companyId]) as $member) {
            $player = $players[(int) $member['user_id']] ?? null;
            if ($player === null) {
                continue;
            }
            Gains::apply($player, Company::gains($member));
            $player->companyPoints += $points;
            $due = (int) $member['owed'] + (int) $member['wage'];
            $paid = min($cash, $due);
            $player->cash += $paid;
            $cash -= $paid;
            $wages += $paid;
            $owed += $due - $paid;
            Db::run('UPDATE company_members SET owed = ? WHERE user_id = ?', [$due - $paid, $player->id]);
            if ($due > 0) {
                Player::event($player->id, 'banknote', $paid === $due
                    ? "Je kreeg " . cash($paid) . " loon van {$company->name}."
                    : "De kas van {$company->name} is leeg. Je kreeg " . cash($paid) . ' en hebt nog ' . cash($due - $paid) . ' tegoed.');
            }
        }

        $director = $players[$company->directorId] ?? null;
        if ($director !== null) {
            Gains::apply($director, $rules['director_gains']);
            $director->companyPoints += $points;
        }

        // Wie meer schuld heeft dan het bedrijf waard is, gaat failliet.
        if ($owed > (int) $row['price']) {
            foreach ($players as $player) {
                Player::event($player->id, 'building-2', "{$company->name} is failliet. De lonen konden niet meer betaald worden.");
            }
            Db::run('DELETE FROM companies WHERE id = ?', [$companyId]);

            return;
        }

        $rating = min((int) $rules['rating_max'], (int) $row['rating'] + (int) $row['growth'] * $active * (int) $rules['rating_growth']);
        Db::run(
            'UPDATE companies SET customers_before = customers, profit_before = profit, customers = ?, profit = ?, cash = ?, rating = ? WHERE id = ?',
            [$customers, $profit, $cash, $rating, $companyId],
        );
        $company->log('Er kwamen ' . num($customers) . ' klanten. Omzet: ' . cash($profit) . ($wages > 0 ? ', loon: ' . cash($wages) : '') . '.');
    }
}
