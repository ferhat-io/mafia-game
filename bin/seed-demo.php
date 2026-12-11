<?php

/**
 * Vult een testspel met een paar spelers, zodat lijsten en nieuws niet leeg zijn.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Db;
use App\Game\Player;

foreach (['Don_Vito' => 14, 'Roxanne' => 11, 'Lucky_Luciano' => 9, 'Scarface' => 6, 'La_Donna' => 4] as $name => $level) {
    if (Db::value('SELECT 1 FROM users WHERE username = ?', [$name]) !== null) {
        continue;
    }
    $id = Player::create($name, strtolower($name) . '@example.test', bin2hex(random_bytes(12)), 'male');
    Db::run('UPDATE players SET level = ?, cash = ?, strength = ?, agility = ?, guard_skill = ?, labour = ? WHERE user_id = ?', [$level, $level * 18250, $level * 31, $level * 22, $level * 27, $level * 19, $id]);
    Db::run('UPDATE users SET created_at = NOW() - INTERVAL 3 DAY, last_seen_at = NOW() - INTERVAL ? MINUTE WHERE id = ?', [$level, $id]);
    foreach (range(1, 3) as $i) {
        Db::run("INSERT INTO crime_attempts (user_id, crime_id, outcome, cash, created_at) SELECT ?, id, ELT(1 + FLOOR(RAND() * 3), 'success', 'failed', 'jailed'), 0, NOW() - INTERVAL ? MINUTE FROM crimes WHERE brave_cost < 40 ORDER BY RAND() LIMIT 1", [$id, $level * $i]);
    }
    echo "{$name} speelt mee.\n";
}
Db::run("UPDATE crime_attempts a JOIN crimes c ON c.id = a.crime_id SET a.cash = c.cash_reward WHERE a.outcome = 'success' AND a.cash = 0");
