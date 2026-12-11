<?php

/**
 * Forum, krant, polls, aankondigingen, stemmen, hulp en contact.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Core\Router $router
 */

declare(strict_types=1);

use App\Controllers\{AnnouncementController, ForumController, HelpController, NewspaperController, PollController, SupportController, VoteController};

$router->get('/forum', [ForumController::class, 'index']);
$router->get('/forum/bord/{slug}', [ForumController::class, 'board']);
$router->get('/forum/bord/{slug}/nieuw', [ForumController::class, 'create']);
$router->post('/forum/bord/{slug}', [ForumController::class, 'open']);
$router->get('/forum/onderwerp/{id}', [ForumController::class, 'topic']);
$router->post('/forum/onderwerp/{id}', [ForumController::class, 'reply']);
$router->post('/forum/onderwerp/{id}/beheer', [ForumController::class, 'manage'], 'staff');
$router->get('/forum/bericht/{id}', [ForumController::class, 'jump']);
$router->get('/forum/bericht/{id}/bewerken', [ForumController::class, 'edit']);
$router->post('/forum/bericht/{id}/bewerken', [ForumController::class, 'save']);
$router->post('/forum/bericht/{id}/wissen', [ForumController::class, 'remove']);

$router->get('/krant', [NewspaperController::class, 'index']);
$router->get('/krant/artikel/{id}', [NewspaperController::class, 'article']);
$router->post('/krant/artikel', [NewspaperController::class, 'publish'], 'staff');
$router->post('/krant/artikel/{id}/wissen', [NewspaperController::class, 'removeArticle'], 'staff');
$router->get('/krant/adverteren', [NewspaperController::class, 'advertise']);
$router->post('/krant/adverteren', [NewspaperController::class, 'placeAd']);
$router->post('/krant/advertentie/{id}/wissen', [NewspaperController::class, 'removeAd']);

$router->get('/polls', [PollController::class, 'index']);
$router->get('/polls/afgelopen', [PollController::class, 'closed']);
$router->post('/polls', [PollController::class, 'create'], 'staff');
$router->post('/polls/{id}', [PollController::class, 'vote']);
$router->post('/polls/{id}/sluiten', [PollController::class, 'close'], 'staff');

$router->get('/aankondigingen', [AnnouncementController::class, 'index']);
$router->post('/aankondigingen', [AnnouncementController::class, 'publish'], 'staff');
$router->post('/aankondigingen/{id}/wissen', [AnnouncementController::class, 'remove'], 'staff');

$router->get('/stemmen', [VoteController::class, 'index']);
$router->post('/stemmen/{site}', [VoteController::class, 'vote']);

$router->get('/hulp', [HelpController::class, 'index'], 'any');
$router->get('/hulp/{topic}', [HelpController::class, 'topic'], 'any');
$router->get('/regels', [HelpController::class, 'rules'], 'any');
$router->get('/verhaal', [HelpController::class, 'story'], 'any');

$router->get('/contact', [SupportController::class, 'contact'], 'any');
$router->post('/contact', [SupportController::class, 'send'], 'any');
$router->get('/meldpunt', [SupportController::class, 'reportForm']);
$router->post('/meldpunt', [SupportController::class, 'report']);
