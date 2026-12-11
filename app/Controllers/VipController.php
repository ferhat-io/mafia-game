<?php

/**
 * VIP en zijn pakketten.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, View};
use App\Game\Vip;

final class VipController
{
    public function index(): void
    {
        $packs = config('voorwerpen.vip');

        View::page('voorwerpen/vip', [
            'title' => 'VIP',
            'packs' => array_filter($packs, static fn (array $p): bool => isset($p['days'])),
            'extras' => array_filter($packs, static fn (array $p): bool => !isset($p['days'])),
            'regen' => Vip::regen(Auth::player()),
            'isOpen' => Vip::isOpen(),
        ]);
    }

    public function order(string $pack): void
    {
        flash_to('/vip', ...Vip::order(Auth::player()->id, $pack));
    }
}
