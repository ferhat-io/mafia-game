<?php

/**
 * Draait nieuwe migraties en daarna nieuwe seeds.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Core;

use PDO;

final class Migrator
{
    /**
     * @param string $only alleen bestanden die zo beginnen, bv. 020
     *
     * @return list<string> wat er gedraaid is
     */
    public static function run(string $only = ''): array
    {
        $pdo = Db::pdo();
        $pdo->exec('CREATE TABLE IF NOT EXISTS migrations (name VARCHAR(100) PRIMARY KEY, ran_at DATETIME NOT NULL) ENGINE=InnoDB');
        $done = $pdo->query('SELECT name FROM migrations')->fetchAll(PDO::FETCH_COLUMN);

        // Per nummer eerst de tabellen, dan de gegevens.
        $files = [...glob(ROOT . '/database/migrations/*.sql'), ...glob(ROOT . '/database/seeds/*.php')];
        usort($files, static fn (string $a, string $b): int => [substr(basename($a), 0, 3), pathinfo($b, PATHINFO_EXTENSION), basename($a)] <=> [substr(basename($b), 0, 3), pathinfo($a, PATHINFO_EXTENSION), basename($b)]);

        $ran = [];
        foreach ($files as $file) {
            $name = basename($file);
            if (in_array($name, $done, true) || !str_starts_with($name, $only)) {
                continue;
            }
            if (str_ends_with($name, '.php')) {
                Db::transaction(require $file);
            } else {
                $sql = preg_replace('/^--.*$/m', '', (string) file_get_contents($file));
                foreach (preg_split('/;\s*$/m', $sql) as $statement) {
                    if (trim($statement) !== '') {
                        $pdo->exec($statement);
                    }
                }
            }
            Db::run('INSERT INTO migrations (name, ran_at) VALUES (?, NOW())', [$name]);
            $ran[] = $name;
        }

        return $ran;
    }

    /** Verwijdert alle tabellen. */
    public static function wipe(): void
    {
        $pdo = Db::pdo();
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach (self::tables() as $table) {
            $pdo->exec("DROP TABLE `{$table}`");
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }

    /** @return list<string> */
    public static function tables(): array
    {
        return Db::pdo()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    }
}
