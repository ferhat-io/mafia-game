<?php

/**
 * Werkt de databank bij; --fresh begint opnieuw, --only=020 draait alleen dat onderdeel.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Migrator;

if (in_array('--fresh', $argv, true)) {
    Migrator::wipe();
}
$only = array_find($argv, static fn (string $a): bool => str_starts_with($a, '--only='));

foreach (Migrator::run($only === null ? '' : substr($only, 7)) as $name) {
    echo "Gedraaid: {$name}\n";
}
