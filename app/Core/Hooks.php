<?php

/**
 * Laat onderdelen op elkaar reageren: elk bestand in app/hooks geeft [gebeurtenis => functie].
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Core;

final class Hooks
{
    private static ?array $listeners = null;

    /** Roept alle luisteraars van een gebeurtenis aan. */
    public static function fire(string $event, mixed ...$args): void
    {
        if (self::$listeners === null) {
            self::$listeners = [];
            foreach (glob(ROOT . '/app/hooks/*.php') as $file) {
                foreach (require $file as $name => $fn) {
                    self::$listeners[$name][] = $fn;
                }
            }
        }
        foreach (self::$listeners[$event] ?? [] as $fn) {
            $fn(...$args);
        }
    }
}
