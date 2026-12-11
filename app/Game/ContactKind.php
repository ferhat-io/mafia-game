<?php

/**
 * Soort lijst waarop een speler kan staan.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

enum ContactKind: string
{
    case Contact = 'contact';
    case Friend = 'friend';
    case Blocked = 'blocked';
    case Muted = 'muted';

    public function path(): string
    {
        return match ($this) {
            self::Contact => '/contacten',
            self::Friend => '/contacten/vrienden',
            self::Blocked => '/contacten/zwarte-lijst',
            self::Muted => '/instellingen/gedempt',
        };
    }

    public function added(string $name): string
    {
        return match ($this) {
            self::Contact => "{$name} staat nu bij je contacten.",
            self::Friend => "{$name} staat nu bij je vrienden.",
            self::Blocked => "{$name} staat nu op je zwarte lijst en kan je geen post meer sturen.",
            self::Muted => "{$name} is gedempt. Je krijgt geen meldingen meer van deze speler.",
        };
    }

    public function removed(string $name): string
    {
        return match ($this) {
            self::Contact => "{$name} is weg uit je contacten.",
            self::Friend => "{$name} is weg uit je vrienden.",
            self::Blocked => "{$name} is van je zwarte lijst en kan je weer post sturen.",
            self::Muted => "{$name} is niet meer gedempt.",
        };
    }
}
