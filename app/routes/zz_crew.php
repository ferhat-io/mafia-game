<?php

/**
 * Crewacties in andere onderdelen: ze lopen langs het beheer, voor de rechten en het logboek.
 *
 * Dit bestand wordt als laatste geladen en vervangt dezelfde paden uit gemeenschap.php en spelers.php.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Core\Router $router
 */

declare(strict_types=1);

use App\Controllers\{AdminForumController, AdminNewsController};

$router->post('/aankondigingen', [AdminNewsController::class, 'announce'], 'staff');
$router->post('/aankondigingen/{id}/wissen', [AdminNewsController::class, 'removeAnnouncement'], 'staff');
$router->post('/krant/artikel', [AdminNewsController::class, 'article'], 'staff');
$router->post('/krant/artikel/{id}/wissen', [AdminNewsController::class, 'removeArticle'], 'staff');
$router->post('/polls', [AdminNewsController::class, 'poll'], 'staff');
$router->post('/polls/{id}/sluiten', [AdminNewsController::class, 'closePoll'], 'staff');

$router->post('/forum/onderwerp/{id}/beheer', [AdminForumController::class, 'topic'], 'staff');
$router->post('/forum/bericht/{id}/bewerken', [AdminForumController::class, 'savePost']);
$router->post('/forum/bericht/{id}/wissen', [AdminForumController::class, 'removePost']);
$router->post('/prikbord/{id}/verwijderen', [AdminForumController::class, 'removeComment']);
$router->post('/krant/advertentie/{id}/wissen', [AdminForumController::class, 'removeAd']);
