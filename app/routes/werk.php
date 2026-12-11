<?php

/**
 * Paden voor banen, school, banken, vastgoed, reizen en bedrijven.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Core\Router $router
 */

declare(strict_types=1);

use App\Controllers\{BankController, CompanyController, CompanyManageController, HouseController, JobController, MoneyTransferController, SchoolController, TravelController};

$router->get('/baan', [JobController::class, 'index']);
$router->post('/baan/promotie', [JobController::class, 'promote']);
$router->post('/baan/ontslag', [JobController::class, 'quit']);
$router->post('/baan/{id}', [JobController::class, 'apply']);

$router->get('/school', [SchoolController::class, 'index']);
$router->post('/school/{id}', [SchoolController::class, 'start']);

foreach (['/bank', '/cyberbank'] as $bank) {
    $router->get($bank, [BankController::class, 'index']);
    $router->post("{$bank}/openen", [BankController::class, 'open']);
    $router->post("{$bank}/storten", [BankController::class, 'deposit']);
    $router->post("{$bank}/opnemen", [BankController::class, 'withdraw']);
    $router->post("{$bank}/overschrijven", [BankController::class, 'send']);
}

$router->get('/overmaken/{naam}', [MoneyTransferController::class, 'show']);
$router->post('/overmaken/{naam}', [MoneyTransferController::class, 'send']);

$router->get('/vastgoed', [HouseController::class, 'index']);
$router->post('/vastgoed/verkopen', [HouseController::class, 'sell']);
$router->post('/vastgoed/{id}', [HouseController::class, 'buy']);

$router->get('/reisbureau', [TravelController::class, 'index'], free: true);
$router->post('/reisbureau/{id}', [TravelController::class, 'go'], free: true);

$router->get('/bedrijven', [CompanyController::class, 'index']);
$router->get('/bedrijf', [CompanyController::class, 'home']);
$router->get('/bedrijf/oprichten', [CompanyController::class, 'create']);
$router->post('/bedrijf/oprichten', [CompanyController::class, 'found']);
$router->get('/bedrijf/punten', [CompanyController::class, 'perks']);
$router->post('/bedrijf/punten', [CompanyController::class, 'redeem']);
$router->post('/bedrijf/storten', [CompanyController::class, 'deposit']);
$router->post('/bedrijf/ontslag', [CompanyController::class, 'leave']);

$router->get('/bedrijf/personeel', [CompanyManageController::class, 'staff']);
$router->post('/bedrijf/personeel/rang', [CompanyManageController::class, 'rank']);
$router->post('/bedrijf/personeel/loon', [CompanyManageController::class, 'wage']);
$router->post('/bedrijf/personeel/bonus', [CompanyManageController::class, 'bonus']);
$router->post('/bedrijf/personeel/ontslaan', [CompanyManageController::class, 'fire']);
$router->post('/bedrijf/personeel/directeur', [CompanyManageController::class, 'handOver']);
$router->post('/bedrijf/personeel/aannemen', [CompanyManageController::class, 'accept']);
$router->post('/bedrijf/personeel/weigeren', [CompanyManageController::class, 'decline']);
$router->get('/bedrijf/beheer', [CompanyManageController::class, 'office']);
$router->post('/bedrijf/beheer/opnemen', [CompanyManageController::class, 'withdraw']);
$router->post('/bedrijf/beheer/loon', [CompanyManageController::class, 'payOwed']);
$router->post('/bedrijf/beheer/uitbreiden', [CompanyManageController::class, 'expand']);
$router->post('/bedrijf/beheer/beveiligen', [CompanyManageController::class, 'secure']);
$router->post('/bedrijf/beheer/gegevens', [CompanyManageController::class, 'save']);
$router->post('/bedrijf/beheer/sluiten', [CompanyManageController::class, 'close']);

$router->get('/bedrijf/{id}', [CompanyController::class, 'show']);
$router->post('/bedrijf/{id}/solliciteren', [CompanyController::class, 'apply']);
$router->post('/bedrijf/{id}/intrekken', [CompanyController::class, 'cancel']);
$router->post('/bedrijf/{id}/overvallen', [CompanyController::class, 'rob'], free: true);
