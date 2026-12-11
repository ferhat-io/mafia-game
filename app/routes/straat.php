<?php

/**
 * Paden van de straat: vechten, achterbuurt, gevangenis en ziekenhuis.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Core\Router $router
 */

declare(strict_types=1);

use App\Controllers\{ArsonController, BodyguardController, FightController, HitJobController, HospitalController, JailController, LadderController, StreetController, TentController};

$router->get('/aanvallen', [FightController::class, 'index']);
$router->get('/aanvallen/{naam}', [FightController::class, 'show']);
$router->post('/aanvallen/{naam}', [FightController::class, 'attack'], free: true);
$router->get('/gevecht/{id}', [FightController::class, 'report']);
$router->post('/gevecht/{id}', [FightController::class, 'finish']);

$router->get('/huurmoordenaar', [HitJobController::class, 'index']);
$router->post('/huurmoordenaar', [HitJobController::class, 'order']);
$router->get('/brandstichting/{naam}', [ArsonController::class, 'show']);
$router->post('/brandstichting/{naam}', [ArsonController::class, 'light'], free: true);
$router->get('/lijfwacht', [BodyguardController::class, 'index']);
$router->post('/lijfwacht', [BodyguardController::class, 'hire'], free: true);

$router->get('/vechttent', [TentController::class, 'index']);
$router->post('/vechttent/{id}', [TentController::class, 'challenge'], free: true);
$router->get('/ladder', [LadderController::class, 'index']);
$router->post('/ladder', [LadderController::class, 'join']);

$router->get('/straat', [StreetController::class, 'index'], free: true);
$router->post('/straat', [StreetController::class, 'search'], free: true);

$router->get('/gevangenis', [JailController::class, 'index']);
$router->get('/gevangenis/federaal', [JailController::class, 'federal']);
$router->post('/gevangenis/{naam}/bevrijden', [JailController::class, 'bust']);
$router->post('/gevangenis/{naam}/borg', [JailController::class, 'bail']);
$router->get('/ziekenhuis', [HospitalController::class, 'index']);
$router->post('/ziekenhuis/dokter', [HospitalController::class, 'doctor']);
$router->post('/ziekenhuis/{id}', [HospitalController::class, 'treat']);
