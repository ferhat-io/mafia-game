<?php

/**
 * Ruimt oude aanmeldingen op.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

use App\Core\Db;

return [
    'beheer.opruimen' => [86400, static function (): void {
        Db::run('DELETE FROM logins WHERE created_at < NOW() - INTERVAL 1 YEAR');
    }],
];
