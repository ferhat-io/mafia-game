<?php

/**
 * Trainbare eigenschap van een speler.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

enum Stat: string
{
    case Strength = 'strength';
    case Agility = 'agility';
    case Guard = 'guardSkill';
    case Labour = 'labour';

    public function label(): string
    {
        return match ($this) {
            self::Strength => 'Kracht',
            self::Agility => 'Snelheid',
            self::Guard => 'Verdediging',
            self::Labour => 'Werkkracht',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Strength => 'dumbbell',
            self::Agility => 'zap',
            self::Guard => 'shield',
            self::Labour => 'hammer',
        };
    }

    public function exercise(): string
    {
        return match ($this) {
            self::Strength => 'Gewichten heffen. Je deelt hardere klappen uit.',
            self::Agility => 'Lopen op de band. Je ontwijkt meer en raakt vaker.',
            self::Guard => 'Baantjes zwemmen. Je incasseert beter.',
            self::Labour => 'Dozen lossen achterin. Nodig voor betere banen.',
        };
    }

    public function done(): string
    {
        return match ($this) {
            self::Strength => 'Je heft tot je armen trillen.',
            self::Agility => 'Je loopt tot de band het begeeft.',
            self::Guard => 'Je zwemt tot je kramp krijgt.',
            self::Labour => 'Je lost dozen tot de sportschool sluit.',
        };
    }
}
