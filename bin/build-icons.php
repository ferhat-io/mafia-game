<?php

/**
 * Bundelt elk gebruikt Lucide-icoon tot public/assets/icons.svg.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$names = [];
foreach (['app', 'views', 'config', 'database', 'public/assets/js'] as $dir) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$root}/{$dir}", FilesystemIterator::SKIP_DOTS)) as $file) {
        preg_match_all("/['#]([a-z][a-z0-9-]*)['\"]/", (string) file_get_contents($file->getPathname()), $m);
        array_push($names, ...$m[1]);
    }
}

$symbols = '';
foreach (array_unique($names) as $name) {
    $path = "{$root}/node_modules/lucide-static/icons/{$name}.svg";
    if (is_file($path) && preg_match('#<svg[^>]*>(.*)</svg>#s', (string) file_get_contents($path), $m)) {
        $symbols .= '<symbol id="' . $name . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . preg_replace('/\s+/', ' ', trim($m[1])) . '</symbol>';
    }
}
file_put_contents("{$root}/public/assets/icons.svg", '<svg xmlns="http://www.w3.org/2000/svg">' . $symbols . '</svg>');
echo substr_count($symbols, '<symbol'), " iconen\n";
