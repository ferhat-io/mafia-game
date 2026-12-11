<?php

/**
 * Paden rond spelers: profiel, post, contacten, lijsten en herstel van het wachtwoord.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Core\Router $router
 */

declare(strict_types=1);

use App\Controllers\{ContactListController, EventController, InviteController, MailboxController, PasswordController, PlayersController, ProfileController, RankingController, SettingsController};
use App\Game\Invite;

Invite::remember();

$router->get('/profiel', [ProfileController::class, 'mine']);
$router->get('/profiel/{naam}', [ProfileController::class, 'show']);
$router->post('/profiel/{naam}/beoordelen', [ProfileController::class, 'rate']);
$router->post('/profiel/{naam}/prikbord', [ProfileController::class, 'comment']);
$router->post('/prikbord/{id}/verwijderen', [ProfileController::class, 'removeComment']);

$router->get('/instellingen', [SettingsController::class, 'profile']);
$router->get('/instellingen/account', [SettingsController::class, 'account']);
$router->get('/instellingen/gedempt', [SettingsController::class, 'muted']);
$router->post('/instellingen/foto', [SettingsController::class, 'avatar']);
$router->post('/instellingen/foto/wissen', [SettingsController::class, 'removeAvatar']);
$router->post('/instellingen/bio', [SettingsController::class, 'bio']);
$router->post('/instellingen/personage', [SettingsController::class, 'gender']);
$router->post('/instellingen/naam', [SettingsController::class, 'rename']);
$router->post('/instellingen/email', [SettingsController::class, 'email']);
$router->post('/instellingen/wachtwoord', [SettingsController::class, 'password']);

$router->get('/postvak', [MailboxController::class, 'inbox']);
$router->get('/postvak/verzonden', [MailboxController::class, 'sent']);
$router->get('/postvak/nieuw', [MailboxController::class, 'compose']);
$router->post('/postvak/nieuw', [MailboxController::class, 'send']);
$router->post('/postvak/gelezen', [MailboxController::class, 'read']);
$router->post('/postvak/wissen/{kant}', [MailboxController::class, 'clear']);
$router->get('/postvak/download/{kant}', [MailboxController::class, 'download']);
$router->get('/postvak/gesprek/{naam}', [MailboxController::class, 'talk']);
$router->post('/postvak/gesprek/{naam}/wissen', [MailboxController::class, 'deleteTalk']);
$router->post('/postvak/bericht/{id}/wissen', [MailboxController::class, 'delete']);
$router->post('/postvak/bericht/{id}/melden', [MailboxController::class, 'report']);

$router->get('/gebeurtenissen', [EventController::class, 'index']);
$router->post('/gebeurtenissen/wissen', [EventController::class, 'clear']);
$router->post('/gebeurtenissen/{id}/wissen', [EventController::class, 'delete']);

$router->get('/contacten', [ContactListController::class, 'contacts']);
$router->get('/contacten/vrienden', [ContactListController::class, 'friends']);
$router->get('/contacten/zwarte-lijst', [ContactListController::class, 'blocked']);
$router->post('/contacten/toevoegen', [ContactListController::class, 'add']);
$router->post('/contacten/verwijderen', [ContactListController::class, 'remove']);
$router->post('/contacten/notitie', [ContactListController::class, 'saveNote']);

$router->get('/spelers', [PlayersController::class, 'index']);
$router->post('/spelers/bewaren', [PlayersController::class, 'save']);
$router->post('/spelers/vergeten', [PlayersController::class, 'forget']);
$router->get('/online', [PlayersController::class, 'online']);
$router->get('/crew', [PlayersController::class, 'staff']);
$router->get('/toplijst', [RankingController::class, 'index']);
$router->get('/toplijst/{lijst}', [RankingController::class, 'show']);
$router->get('/statistieken', [RankingController::class, 'statistics']);

$router->get('/uitnodigen', [InviteController::class, 'index']);

$router->get('/wachtwoord-vergeten', [PasswordController::class, 'forgot'], 'guest');
$router->post('/wachtwoord-vergeten', [PasswordController::class, 'request'], 'guest');
$router->get('/wachtwoord-herstellen/{sleutel}', [PasswordController::class, 'choose'], 'any');
$router->post('/wachtwoord-herstellen/{sleutel}', [PasswordController::class, 'save'], 'any');
