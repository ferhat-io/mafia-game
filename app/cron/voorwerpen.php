<?php

/**
 * Ruimt oude casinobeurten op.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

use App\Core\Db;

return [
    'casino opruimen' => [86400, static function (): void {
        Db::run('DELETE FROM casino_plays WHERE created_at < NOW() - INTERVAL 30 DAY');
    }],
];
