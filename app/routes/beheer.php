<?php

/**
 * Paden van het beheer; wat elke rol mag, staat in config/beheer.php en wordt in de controllers nagekeken.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Core\Router $router
 */

declare(strict_types=1);

use App\Controllers\{AdminContentController, AdminGroupController, AdminHomeController, AdminLogController, AdminMassController, AdminNewsController, AdminPlayerController, AdminReportController, AdminSettingsController};
use App\Game\Admin\Gate;

// Geblokkeerde en uitgelogde spelers vallen hier buiten, voor de rest van de pagina begint.
Gate::check();

$router->get('/beheer', [AdminHomeController::class, 'index'], 'staff');
$router->post('/beheer/notities', [AdminHomeController::class, 'addNote'], 'staff');
$router->post('/beheer/notities/{id}/wissen', [AdminHomeController::class, 'removeNote'], 'staff');
$router->get('/beheer/taken', [AdminHomeController::class, 'crons'], 'staff');
$router->post('/beheer/taken', [AdminHomeController::class, 'runCron'], 'staff');

$router->get('/beheer/spelers', [AdminPlayerController::class, 'index'], 'staff');
$router->get('/beheer/spelers/nieuw', [AdminPlayerController::class, 'create'], 'staff');
$router->post('/beheer/spelers/nieuw', [AdminPlayerController::class, 'store'], 'staff');
$router->get('/beheer/ip', [AdminPlayerController::class, 'address'], 'staff');
$router->post('/beheer/ip', [AdminPlayerController::class, 'punishAddress'], 'staff');
$router->get('/beheer/speler/{id}', [AdminPlayerController::class, 'show'], 'staff');
$router->post('/beheer/speler/{id}/notitie', [AdminPlayerController::class, 'note'], 'staff');
$router->get('/beheer/speler/{id}/geschiedenis', [AdminPlayerController::class, 'history'], 'staff');
$router->get('/beheer/speler/{id}/crediteren', [AdminPlayerController::class, 'credit'], 'staff');
$router->post('/beheer/speler/{id}/geld', [AdminPlayerController::class, 'giveMoney'], 'staff');
$router->post('/beheer/speler/{id}/voorwerp', [AdminPlayerController::class, 'giveItem'], 'staff');
$router->get('/beheer/speler/{id}/straffen', [AdminPlayerController::class, 'punishments'], 'staff');
$router->post('/beheer/speler/{id}/straffen', [AdminPlayerController::class, 'punish'], 'staff');
$router->post('/beheer/speler/{id}/opheffen', [AdminPlayerController::class, 'pardon'], 'staff');
$router->post('/beheer/speler/{id}/uitloggen', [AdminPlayerController::class, 'logout'], 'staff');
$router->get('/beheer/speler/{id}/aanpassen', [AdminPlayerController::class, 'edit'], 'staff');
$router->post('/beheer/speler/{id}/stand', [AdminPlayerController::class, 'saveStats'], 'staff');
$router->post('/beheer/speler/{id}/rol', [AdminPlayerController::class, 'saveRole'], 'staff');
$router->post('/beheer/speler/{id}/vip', [AdminPlayerController::class, 'saveVip'], 'staff');
$router->post('/beheer/speler/{id}/naam', [AdminPlayerController::class, 'saveName'], 'staff');
$router->post('/beheer/speler/{id}/naam/vrijgeven', [AdminPlayerController::class, 'freeName'], 'staff');
$router->post('/beheer/speler/{id}/email', [AdminPlayerController::class, 'saveEmail'], 'staff');
$router->post('/beheer/speler/{id}/verwijderen', [AdminPlayerController::class, 'remove'], 'staff');

$router->get('/beheer/iedereen', [AdminMassController::class, 'index'], 'staff');
$router->post('/beheer/iedereen/crediteren', [AdminMassController::class, 'credit'], 'staff');
$router->post('/beheer/iedereen/bericht', [AdminMassController::class, 'message'], 'staff');

$router->get('/beheer/meldingen', [AdminReportController::class, 'reports'], 'staff');
$router->post('/beheer/meldingen/{id}', [AdminReportController::class, 'close'], 'staff');
$router->get('/beheer/contact', [AdminReportController::class, 'contact'], 'staff');
$router->post('/beheer/contact/{id}', [AdminReportController::class, 'closeContact'], 'staff');

$router->get('/beheer/nieuws', [AdminNewsController::class, 'index'], 'staff');

$router->get('/beheer/inhoud', [AdminContentController::class, 'index'], 'staff');
$router->get('/beheer/inhoud/{soort}', [AdminContentController::class, 'list'], 'staff');
$router->get('/beheer/inhoud/{soort}/nieuw', [AdminContentController::class, 'create'], 'staff');
$router->post('/beheer/inhoud/{soort}/nieuw', [AdminContentController::class, 'store'], 'staff');
$router->get('/beheer/inhoud/{soort}/{id}', [AdminContentController::class, 'edit'], 'staff');
$router->post('/beheer/inhoud/{soort}/{id}', [AdminContentController::class, 'update'], 'staff');
$router->post('/beheer/inhoud/{soort}/{id}/verwijderen', [AdminContentController::class, 'remove'], 'staff');

$router->get('/beheer/bendes', [AdminGroupController::class, 'gangs'], 'staff');
$router->get('/beheer/bende/{id}', [AdminGroupController::class, 'gang'], 'staff');
$router->post('/beheer/bende/{id}/kas', [AdminGroupController::class, 'creditGang'], 'staff');
$router->post('/beheer/bende/{id}/gegevens', [AdminGroupController::class, 'editGang'], 'staff');
$router->post('/beheer/bende/{id}/opheffen', [AdminGroupController::class, 'endGang'], 'staff');
$router->post('/beheer/oorlog/{id}/stoppen', [AdminGroupController::class, 'endWar'], 'staff');
$router->get('/beheer/bedrijven', [AdminGroupController::class, 'companies'], 'staff');
$router->get('/beheer/bedrijf/{id}', [AdminGroupController::class, 'company'], 'staff');
$router->post('/beheer/bedrijf/{id}/kas', [AdminGroupController::class, 'creditCompany'], 'staff');
$router->post('/beheer/bedrijf/{id}/gegevens', [AdminGroupController::class, 'editCompany'], 'staff');
$router->post('/beheer/bedrijf/{id}/sluiten', [AdminGroupController::class, 'endCompany'], 'staff');

$router->get('/beheer/instellingen', [AdminSettingsController::class, 'index'], 'staff');
$router->get('/beheer/instellingen/{deel}', [AdminSettingsController::class, 'part'], 'staff');
$router->post('/beheer/instellingen/{deel}', [AdminSettingsController::class, 'save'], 'staff');

$router->get('/beheer/logboek', [AdminLogController::class, 'index'], 'staff');
$router->get('/beheer/logboek/{soort}', [AdminLogController::class, 'show'], 'staff');
