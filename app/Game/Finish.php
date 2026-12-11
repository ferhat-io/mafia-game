<?php

/**
 * Wat de winnaar met de verliezer doet.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

enum Finish: string
{
    case Mug = 'mug';
    case Beat = 'beat';
    case Leave = 'leave';

    public function label(): string
    {
        return match ($this) {
            self::Mug => 'Beroven',
            self::Beat => 'In elkaar slaan',
            self::Leave => 'Achterlaten',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Mug => 'hand-coins',
            self::Beat => 'hand-fist',
            self::Leave => 'star',
        };
    }

    public function text(): string
    {
        [$low, $high] = $this->minutes();
        $bed = "{$low} tot {$high} minuten ziekenhuis.";

        return match ($this) {
            self::Mug => 'Pak ' . implode(' tot ', config('straat.fight.mug_percent')) . "% van het geld op zak. {$bed}",
            self::Beat => "Geen buit, wel de zwaarste straf: {$bed}",
            self::Leave => "Je gaat naar huis en krijgt ervaring. {$bed}",
        };
    }

    /** @return array{int, int} minuten ziekenhuis voor de verliezer */
    public function minutes(): array
    {
        return config("straat.fight.{$this->value}_minutes");
    }
}
