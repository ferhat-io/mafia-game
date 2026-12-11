<?php

/**
 * Loon, diploma's, rente en de nacht van de bedrijven.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

use App\Game\{BankAccount, CompanyNight, Job, School, Work};

return [
    'werk.loon' => [300, static function (): void {
        Job::payDue();
    }],
    'werk.school' => [60, static function (): void {
        School::finishDue();
    }],
    'werk.rente' => [300, static function (): void {
        Work::nightly('rente', BankAccount::payInterest(...));
    }],
    'werk.bedrijven' => [300, static function (): void {
        Work::nightly('bedrijven', CompanyNight::run(...));
    }],
];
