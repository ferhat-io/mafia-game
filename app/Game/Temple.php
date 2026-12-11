<?php

/**
 * Kristaltempel: kristallen inruilen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

final class Temple
{
    /** @return array{string, string} soort melding en tekst */
    public static function refill(int $playerId): array
    {
        return Player::act($playerId, static function (Player $player): array {
            $price = (int) config('voorwerpen.temple.refill');
            if ($player->energy >= $player->energyMax) {
                return ['info', 'Je energie is al vol.'];
            }
            if (!Trade::charge($player, $price, 'crystals')) {
                return ['bad', 'Te weinig kristallen. ' . Trade::short($player, $price, 'crystals') . '.'];
            }
            $player->energy = $player->energyMax;

            return ['good', "Je energie staat weer op {$player->energy}."];
        });
    }

    /**
     * Ruilt kristallen voor IQ, geld of roofkunst.
     *
     * @param int $amount aantal kristallen, of punten bij roofkunst
     *
     * @return array{string, string}
     */
    public static function swap(int $playerId, string $for, int $amount): array
    {
        if (!in_array($for, ['iq', 'geld', 'roofkunst'], true) || $amount < 1 || $amount > 1_000_000_000) {
            return ['info', 'Vul in hoeveel je wil inruilen.'];
        }

        return Player::act($playerId, static function (Player $player) use ($for, $amount): array {
            $price = $for === 'roofkunst' ? $amount * (int) config('voorwerpen.temple.rob') : $amount;
            if (!Trade::charge($player, $price, 'crystals')) {
                return ['bad', 'Te weinig kristallen. ' . Trade::short($player, $price, 'crystals') . '.'];
            }
            $paid = 'Je ruilt ' . Trade::price($price, 'crystals') . ' voor ';
            if ($for === 'iq') {
                $gain = $amount * (int) config('voorwerpen.temple.iq');
                $player->iq += $gain;

                return ['good', $paid . num($gain) . ' IQ.'];
            }
            if ($for === 'geld') {
                $gain = $amount * (int) config('voorwerpen.temple.cash');
                $player->cash += $gain;

                return ['good', $paid . cash($gain) . '.'];
            }
            $player->robSkill += $amount;

            return ['good', $paid . num($amount) . ' roofkunst.'];
        });
    }
}
