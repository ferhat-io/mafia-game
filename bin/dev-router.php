<?php

/**
 * Routerscript voor de ingebouwde server van PHP.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$file = dirname(__DIR__) . '/public' . urldecode($path);

if ($path !== '/' && is_file($file)) {
    $type = match (strtolower(pathinfo($file, PATHINFO_EXTENSION))) {
        'webp' => 'image/webp',
        'woff2' => 'font/woff2',
        'svg' => 'image/svg+xml',
        'css' => 'text/css',
        'js' => 'text/javascript',
        default => null,
    };
    if ($type === null) {
        return false;
    }
    header('Content-Type: ' . $type);
    readfile($file);

    return true;
}

require dirname(__DIR__) . '/public/index.php';
