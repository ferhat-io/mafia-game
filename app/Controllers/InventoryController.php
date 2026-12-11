<?php

/**
 * Inventaris en uitleg van een voorwerp.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Db, View};
use App\Game\{Gear, Inventory, Item, Market, PlayerShop, Shop};

final class InventoryController
{
    public function index(): void
    {
        $player = Auth::player();
        $items = Inventory::of($player->id);
        $groups = [];
        foreach ($items as $row) {
            $groups[$row['item']->type][] = $row;
        }
        $name = is_string($_GET['aan'] ?? null) ? trim($_GET['aan']) : '';

        View::page('voorwerpen/inventaris', [
            'title' => 'Inventaris',
            'groups' => $groups,
            'worn' => Gear::worn($player),
            'total' => array_sum(array_column($items, 'quantity')),
            'worth' => array_sum(array_map(static fn (array $r): int => $r['item']->sellPrice * $r['quantity'], $items)),
            'giveTo' => $name === '' ? null : Db::value("SELECT username FROM users WHERE username = ? AND role <> 'npc'", [$name]),
        ]);
    }

    public function show(string $id): void
    {
        $item = Item::find((int) $id);
        if ($item === null) {
            flash_to('/inventaris', 'info', 'Dat voorwerp bestaat niet.');
        }
        $player = Auth::player();

        View::page('voorwerpen/voorwerp', [
            'title' => $item->name,
            'item' => $item,
            'quantity' => Inventory::quantity($player->id, $item->id),
            'worn' => Gear::worn($player),
            'shops' => Shop::selling($item->id),
            'market' => Market::cheapest($item->id),
            'playerShop' => PlayerShop::cheapest($item->id),
            'myShop' => PlayerShop::of($player->id),
        ]);
    }

    public function wear(): void
    {
        $this->done(Gear::wear(Auth::player()->id, amount('item'), input('slot')));
    }

    public function takeOff(): void
    {
        $this->done(Gear::takeOff(Auth::player()->id, input('slot')));
    }

    public function use(): void
    {
        $this->done(Gear::use(Auth::player()->id, amount('item')));
    }

    public function sell(): void
    {
        $this->done(Gear::sell(Auth::player()->id, amount('item'), amount('quantity')));
    }

    public function give(): void
    {
        $this->done(Gear::give(Auth::player()->id, amount('item'), amount('quantity'), input('to')), input('back') === 'geven' ? '/inventaris?aan=' . rawurlencode(input('to')) : '/inventaris');
    }

    /** @param array{string, string} $result */
    private function done(array $result, string $path = '/inventaris'): never
    {
        flash_to($path, ...$result);
    }
}
