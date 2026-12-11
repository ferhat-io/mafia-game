<?php

/**
 * Winkels van spelers.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Flash, Pager, View};
use App\Game\{Inventory, PlayerShop};

final class PlayerShopController
{
    public function index(): void
    {
        $search = is_string($_GET['zoek'] ?? null) ? trim($_GET['zoek']) : '';
        $pager = new Pager(PlayerShop::count(), 18);

        View::page('voorwerpen/spelerswinkels', [
            'title' => 'Spelerswinkels',
            'search' => $search,
            'found' => $search === '' ? [] : PlayerShop::search($search),
            'shops' => PlayerShop::page($pager),
            'pager' => $pager,
            'total' => PlayerShop::total(),
            'mine' => PlayerShop::of(Auth::player()->id),
            'openPrice' => PlayerShop::openPrice(),
        ]);
    }

    public function show(string $id): void
    {
        $shop = PlayerShop::find((int) $id);
        if ($shop === null) {
            flash_to('/spelerswinkels', 'info', 'Die winkel bestaat niet meer.');
        }

        View::page('voorwerpen/spelerswinkel', ['title' => $shop['name'], 'shop' => $shop, 'stock' => PlayerShop::stock((int) $shop['id'])]);
    }

    public function buy(string $id): void
    {
        flash_to('/spelerswinkel/' . (int) $id, ...PlayerShop::buy(Auth::player()->id, (int) $id, amount('item'), amount('quantity')));
    }

    public function mine(): void
    {
        $player = Auth::player();
        $shop = PlayerShop::of($player->id);
        if ($shop === null) {
            View::page('voorwerpen/winkel-openen', ['title' => 'Winkel openen', 'price' => PlayerShop::openPrice()]);

            return;
        }

        View::page('voorwerpen/mijn-winkel', [
            'title' => 'Mijn winkel',
            'shop' => $shop,
            'stock' => PlayerShop::stock((int) $shop['id']),
            'sales' => PlayerShop::sales((int) $shop['id']),
            'earned' => PlayerShop::earned((int) $shop['id']),
            'items' => Inventory::of($player->id),
            'picked' => (int) ($_GET['item'] ?? 0),
            'growPrice' => PlayerShop::growPrice((int) $shop['size']),
        ]);
    }

    public function open(): void
    {
        Flash::keepInput('name', 'description', 'sign');
        $this->done(PlayerShop::open(Auth::player()->id, input('name'), input('description'), input('sign')));
    }

    public function rename(): void
    {
        $this->done(PlayerShop::rename(Auth::player()->id, input('name'), input('description'), input('sign')));
    }

    public function fill(): void
    {
        $this->done(PlayerShop::fill(Auth::player()->id, amount('item'), amount('quantity'), amount('price')));
    }

    public function reprice(): void
    {
        $this->done(PlayerShop::reprice(Auth::player()->id, amount('item'), amount('price')));
    }

    public function takeBack(): void
    {
        $this->done(PlayerShop::takeBack(Auth::player()->id, amount('item')));
    }

    public function withdraw(): void
    {
        $this->done(PlayerShop::withdraw(Auth::player()->id, amount('amount')));
    }

    public function grow(): void
    {
        $this->done(PlayerShop::grow(Auth::player()->id));
    }

    public function close(): void
    {
        $this->done(PlayerShop::close(Auth::player()->id));
    }

    /** @param array{string, string} $result */
    private function done(array $result): never
    {
        flash_to('/mijn-winkel', ...$result);
    }
}
