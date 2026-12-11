<?php

/**
 * Laadt instellingen, autoloader en hulpfuncties.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('PUBLIC_ROOT', is_dir(ROOT . '/public') ? ROOT . '/public' : ROOT . '/public_html');

spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $file = ROOT . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

require ROOT . '/app/helpers.php';

$local = is_file(ROOT . '/config/local.php') ? require ROOT . '/config/local.php' : [];
$config = require ROOT . '/config/app.php';
// Elk onderdeel heeft zijn eigen spelregels in config/.
foreach (glob(ROOT . '/config/*.php') as $file) {
    $part = basename($file, '.php');
    if (!in_array($part, ['app', 'local', 'menu'], true)) {
        $config[$part] = require $file;
    }
}
App\Core\Config::load(array_replace_recursive($config, $local));

date_default_timezone_set(config('timezone'));
if (!is_dir(ROOT . '/storage/logs')) {
    @mkdir(ROOT . '/storage/logs', 0775, true);
}
error_reporting(E_ALL);
ini_set('display_errors', config('debug') ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', ROOT . '/storage/logs/php.log');

if ($local !== []) {
    App\Core\Settings::apply();
}
