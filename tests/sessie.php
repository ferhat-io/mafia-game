<?php

/**
 * Een nieuw wachtwoord logt andere toestellen uit, maar niet het eigen toestel.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

require __DIR__ . '/lib.php';

use App\Core\Db;

$a = player('SessieEen');
Db::run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash('iets-anders-1', PASSWORD_DEFAULT), $a->id]);
check('andere sessie vervalt', !str_contains($a->get('/')->html, 'Uitloggen'));
$b = new Client($a->id, 'SessieEen');
$b->post('/inloggen', ['username' => 'SessieEen', 'password' => 'iets-anders-1']);
check('nieuw wachtwoord logt in', str_contains($b->html, 'Uitloggen'));
