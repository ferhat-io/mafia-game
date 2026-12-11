<?php

/**
 * Leest instellingen met puntnotatie.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Core;

final class Config
{
    private static array $data = [];

    public static function load(array $data): void
    {
        self::$data = $data;
    }

    /** Zet een waarde met puntnotatie. */
    public static function set(string $key, mixed $value): void
    {
        $node = &self::$data;
        foreach (explode('.', $key) as $part) {
            $node = is_array($node) ? $node : [];
            $node = &$node[$part];
        }
        $node = $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::$data;
        foreach (explode('.', $key) as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }

        return $value;
    }
}
