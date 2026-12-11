<?php

/**
 * Winkels in de stad.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, View};
use App\Game\{Gear, Inventory, Shop};

final class ShopController
{
    public function index(): void
    {
        $player = Auth::player();
        $here = [];
        $elsewhere = [];
        foreach (Shop::all() as $shop) {
            if ($shop->cityId === $player->cityId) {
                $here[] = $shop;
            } else {
                $elsewhere[$shop->city][] = $shop;
            }
        }

        View::page('voorwerpen/winkels', ['title' => 'Winkels', 'here' => $here, 'elsewhere' => $elsewhere, 'stock' => Shop::stock(), 'worn' => Gear::worn($player)]);
    }

    public function show(string $id): void
    {
        $shop = Shop::find((int) $id);
        if ($shop === null) {
            flash_to('/winkels', 'info', 'Die winkel bestaat niet.');
        }
        $player = Auth::player();

        View::page('voorwerpen/winkel', [
            'title' => $shop->name,
            'shop' => $shop,
            'items' => $shop->items(),
            'locked' => $shop->locked($player),
            'worn' => Gear::worn($player),
            'owned' => array_column(array_map(static fn (array $r): array => [$r['item']->id, $r['quantity']], Inventory::of($player->id)), 1, 0),
        ]);
    }

    public function buy(string $id): void
    {
        flash_to('/winkel/' . (int) $id, ...Shop::buy(Auth::player()->id, (int) $id, amount('item'), amount('quantity')));
    }
}
