<?php

/**
 * Voordeur: elke aanvraag komt hier binnen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

if (PHP_VERSION_ID < 80500) {
    header('Content-Type: text/plain; charset=utf-8');
    exit('Dit spel heeft PHP 8.5 of nieuwer nodig. Jouw server gebruikt ' . PHP_VERSION . '. Kies een nieuwere versie in het paneel van je hosting.');
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\{Auth, Cron, Installer, Router, View};

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('X-Frame-Options: SAMEORIGIN');

Auth::start();

if (Installer::needed()) {
    Installer::handle();
    exit;
}
register_shutdown_function([Cron::class, 'afterVisit']);

$router = new Router();
require ROOT . '/app/routes.php';

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', View::path());
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    echo config('debug') ? '<pre>' . e($e) . '</pre>' : 'Er ging iets mis. Probeer het zo meteen opnieuw.';
}
