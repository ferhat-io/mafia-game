<?php

/**
 * Paden van de basis; elk onderdeel heeft zijn eigen bestand in app/routes.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Core\Router $router
 */

declare(strict_types=1);

use App\Controllers\{AuthController, CityController, CrimeController, GymController, HomeController};

$router->get('/', [HomeController::class, 'index'], 'any');
$router->post('/inloggen', [AuthController::class, 'login'], 'guest');
$router->post('/account-maken', [AuthController::class, 'register'], 'guest');
$router->post('/uitloggen', [AuthController::class, 'logout']);

$router->get('/stad', [CityController::class, 'index']);
$router->get('/misdaden', [CrimeController::class, 'index']);
$router->post('/misdaden/{id}', [CrimeController::class, 'commit']);
$router->get('/sportschool', [GymController::class, 'index']);
$router->post('/sportschool', [GymController::class, 'train']);

foreach (glob(ROOT . '/app/routes/*.php') as $file) {
    require $file;
}
