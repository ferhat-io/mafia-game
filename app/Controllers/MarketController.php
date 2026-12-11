<?php

/**
 * Marktplaats, kristalmarkt en kristaltempel.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Db, Pager, View};
use App\Game\{CrystalMarket, Inventory, Market, Temple};

final class MarketController
{
    public function index(): void
    {
        $text = static fn (string $key): string => is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
        $filter = ['name' => $text('zoek'), 'type' => (int) $text('soort'), 'currency' => ['geld' => 'cash', 'kristallen' => 'crystals'][$text('munt')] ?? '', 'sort' => $text('volgorde')];
        $pager = new Pager(Market::count($filter), 20);

        View::page('voorwerpen/marktplaats', [
            'title' => 'Marktplaats',
            'filter' => $filter,
            'types' => Db::all('SELECT id, name FROM item_types ORDER BY id'),
            'listings' => Market::page($filter, $pager),
            'pager' => $pager,
        ]);
    }

    public function sell(): void
    {
        $player = Auth::player();
        View::page('voorwerpen/marktplaats-verkopen', [
            'title' => 'Verkopen op de marktplaats',
            'items' => Inventory::of($player->id),
            'picked' => (int) ($_GET['item'] ?? 0),
            'mine' => Market::of($player->id),
        ]);
    }

    public function add(): void
    {
        flash_to('/marktplaats/verkopen', ...Market::add(Auth::player()->id, amount('item'), amount('quantity'), amount('price'), input('currency')));
    }

    public function takeBack(string $id): void
    {
        flash_to('/marktplaats/verkopen', ...Market::takeBack(Auth::player()->id, (int) $id));
    }

    public function buy(string $id): void
    {
        flash_to('/marktplaats', ...Market::buy(Auth::player()->id, (int) $id, amount('quantity'), input('to')));
    }

    public function crystals(): void
    {
        $pager = new Pager(CrystalMarket::count(), 20);
        View::page('voorwerpen/kristalmarkt', ['title' => 'Kristalmarkt', 'listings' => CrystalMarket::page($pager), 'cheapest' => CrystalMarket::cheapest(), 'pager' => $pager]);
    }

    public function addCrystals(): void
    {
        flash_to('/kristalmarkt', ...CrystalMarket::add(Auth::player()->id, amount('quantity'), amount('price')));
    }

    public function takeCrystals(string $id): void
    {
        flash_to('/kristalmarkt', ...CrystalMarket::takeBack(Auth::player()->id, (int) $id));
    }

    public function buyCrystals(string $id): void
    {
        flash_to('/kristalmarkt', ...CrystalMarket::buy(Auth::player()->id, (int) $id, amount('quantity')));
    }

    public function temple(): void
    {
        View::page('voorwerpen/kristaltempel', ['title' => 'Kristaltempel']);
    }

    public function swap(): void
    {
        $id = Auth::player()->id;
        flash_to('/kristaltempel', ...(input('for') === 'energie' ? Temple::refill($id) : Temple::swap($id, input('for'), amount('quantity'))));
    }
}
