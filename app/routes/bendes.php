<?php

/**
 * Paden van de bendes.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Core\Router $router
 */

declare(strict_types=1);

use App\Controllers\{GangController, GangStaffController, MyGangController};

$router->get('/bendes', [GangController::class, 'index']);
$router->get('/bendes/oorlogen', [GangController::class, 'wars']);
$router->post('/bende/oprichten', [GangController::class, 'found']);
$router->post('/bende/sollicitatie/{id}/intrekken', [GangController::class, 'withdraw']);

$router->get('/bende', [MyGangController::class, 'index']);
$router->post('/bende/prikbord', [MyGangController::class, 'post']);
$router->post('/bende/prikbord/{id}', [MyGangController::class, 'editPost']);
$router->post('/bende/prikbord/{id}/wissen', [MyGangController::class, 'deletePost']);

$router->get('/bende/leden', [MyGangController::class, 'members']);
$router->post('/bende/leden/{id}/verwijderen', [MyGangController::class, 'kick']);
$router->post('/bende/verlaten', [MyGangController::class, 'leave']);

$router->get('/bende/kas', [MyGangController::class, 'vault']);
$router->post('/bende/kas/storten', [MyGangController::class, 'donate']);
$router->post('/bende/kas/uitbetalen', [MyGangController::class, 'payOut']);
$router->post('/bende/kas/verdelen', [MyGangController::class, 'share']);

$router->get('/bende/wapens', [MyGangController::class, 'armory']);
$router->post('/bende/wapens/geven', [MyGangController::class, 'giveItem']);
$router->post('/bende/wapens/uitlenen', [MyGangController::class, 'lendItem']);
$router->post('/bende/wapens/teruggeven', [MyGangController::class, 'returnItem']);
$router->post('/bende/wapens/terugnemen', [MyGangController::class, 'takeItem']);

$router->get('/bende/misdaad', [MyGangController::class, 'crimes']);
$router->post('/bende/misdaad', [MyGangController::class, 'startCrime']);
$router->post('/bende/misdaad/afblazen', [MyGangController::class, 'cancelCrime']);
$router->get('/bende/misdaad/{id}', [MyGangController::class, 'crimeReport']);

$router->get('/bende/oorlog', [MyGangController::class, 'war']);
$router->post('/bende/oorlog', [MyGangController::class, 'declareWar']);
$router->post('/bende/oorlog/{id}/overgeven', [MyGangController::class, 'surrender']);
$router->post('/bende/oorlog/{id}/intrekken', [MyGangController::class, 'revokeSurrender']);
$router->post('/bende/oorlog/{id}/aanvaarden', [MyGangController::class, 'acceptSurrender']);
$router->post('/bende/oorlog/{id}/weigeren', [MyGangController::class, 'declineSurrender']);

$router->get('/bende/leiding', [GangStaffController::class, 'index']);
$router->post('/bende/leiding/sollicitatie/{id}/aannemen', [GangStaffController::class, 'accept']);
$router->post('/bende/leiding/sollicitatie/{id}/weigeren', [GangStaffController::class, 'decline']);
$router->post('/bende/leiding/lid/{id}', [GangStaffController::class, 'role']);
$router->post('/bende/leiding/teksten', [GangStaffController::class, 'texts']);
$router->post('/bende/leiding/bericht', [GangStaffController::class, 'broadcast']);
$router->post('/bende/leiding/naam', [GangStaffController::class, 'rename']);
$router->post('/bende/leiding/plaatsen', [GangStaffController::class, 'expand']);
$router->post('/bende/leiding/overdragen', [GangStaffController::class, 'transfer']);
$router->post('/bende/leiding/opheffen', [GangStaffController::class, 'disband']);

$router->get('/bende/{id}', [GangController::class, 'show']);
$router->post('/bende/{id}/solliciteren', [GangController::class, 'apply']);
