<?php

/**
 * Formuliersleutel tegen vervalste verzoeken.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public static function token(): string
    {
        return $_SESSION['_token'] ??= bin2hex(random_bytes(32));
    }

    #[\NoDiscard]
    public static function valid(): bool
    {
        $sent = $_POST['_token'] ?? '';

        return is_string($sent) && hash_equals(self::token(), $sent);
    }
}
