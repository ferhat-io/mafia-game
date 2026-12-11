<?php

/**
 * Recht dat de leider aan een bendelid kan geven.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

enum GangRight: string
{
    case Applications = 'applications';
    case Members = 'members';
    case Vault = 'vault';
    case Armory = 'armory';
    case Crime = 'crime';
    case War = 'war';
    case Texts = 'texts';
    case Capacity = 'capacity';

    public function label(): string
    {
        return match ($this) {
            self::Applications => 'Sollicitaties behandelen',
            self::Members => 'Leden verwijderen',
            self::Vault => 'Kas uitbetalen',
            self::Armory => 'Wapens uitlenen',
            self::Crime => 'Misdaad kiezen',
            self::War => 'Oorlog voeren',
            self::Texts => 'Teksten en berichten',
            self::Capacity => 'Plaatsen kopen',
        };
    }

    public function help(): string
    {
        return match ($this) {
            self::Applications => 'Nieuwe leden aannemen of weigeren.',
            self::Members => 'Gewone leden uit de bende zetten.',
            self::Vault => 'Geld en kristallen uit de kas aan leden geven.',
            self::Armory => 'Voorwerpen uitlenen en terugnemen.',
            self::Crime => 'De volgende klus kiezen of afblazen.',
            self::War => 'Oorlog verklaren, overgeven en vrede sluiten.',
            self::Texts => 'Mededeling, omschrijving en berichten aan iedereen.',
            self::Capacity => 'Met geld uit de kas plaats maken voor meer leden.',
        };
    }
}
