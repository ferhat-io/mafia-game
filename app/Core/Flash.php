<?php

/**
 * Meldingen en oude invoer die één paginawissel meegaan.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Core;

final class Flash
{
    private static array $old = [];

    /** @param string $type good, bad of info */
    public static function add(string $type, string $text): void
    {
        $_SESSION['_flash'][] = ['type' => $type, 'text' => $text];
    }

    public static function take(): array
    {
        $items = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);

        return $items;
    }

    public static function keepInput(string ...$fields): void
    {
        $_SESSION['_old'] = array_intersect_key($_POST, array_flip($fields));
    }

    public static function loadOld(): void
    {
        self::$old = $_SESSION['_old'] ?? [];
        unset($_SESSION['_old']);
    }

    public static function old(string $key): string
    {
        return is_string(self::$old[$key] ?? null) ? self::$old[$key] : '';
    }
}
