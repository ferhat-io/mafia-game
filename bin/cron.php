<?php

/**
 * Elke minuut aanroepen; --force voert alle taken meteen uit.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

foreach (App\Core\Cron::run(in_array('--force', $argv, true)) as $name) {
    echo "{$name}\n";
}
