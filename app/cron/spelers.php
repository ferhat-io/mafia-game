<?php

/**
 * Ruimt oude herstellinks en loginpogingen op.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

use App\Core\Db;

return [
    'spelers-opruimen' => [86400, static function (): void {
        Db::run('DELETE FROM password_resets WHERE created_at < NOW() - INTERVAL 7 DAY');
        Db::run('DELETE FROM login_attempts WHERE created_at < NOW() - INTERVAL 7 DAY');
    }],
];
