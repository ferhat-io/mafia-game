<?php

/**
 * Aanpassingen uit het beheer, die over de configbestanden heen gaan.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Core;

final class Settings
{
    public static function apply(): void
    {
        try {
            foreach (Db::all('SELECT name, value FROM settings') as $row) {
                Config::set($row['name'], json_decode($row['value'], true));
            }
        } catch (\PDOException) {
            // De tabel bestaat nog niet bij de eerste migratie.
        }
    }

    public static function set(string $name, mixed $value): void
    {
        Db::run(
            'INSERT INTO settings (name, value, updated_at) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE value = VALUES(value), updated_at = NOW()',
            [$name, json_encode($value, JSON_THROW_ON_ERROR)],
        );
        Config::set($name, $value);
    }
}
