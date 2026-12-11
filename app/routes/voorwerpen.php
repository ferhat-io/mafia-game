<?php

/**
 * Inventaris, winkels, markten, VIP en casino.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Core\Router $router
 */

declare(strict_types=1);

use App\Controllers\{CasinoController, InventoryController, MarketController, PlayerShopController, ShopController, VipController};

$router->get('/inventaris', [InventoryController::class, 'index']);
$router->post('/inventaris/aandoen', [InventoryController::class, 'wear']);
$router->post('/inventaris/uitdoen', [InventoryController::class, 'takeOff']);
$router->post('/inventaris/gebruiken', [InventoryController::class, 'use']);
$router->post('/inventaris/verkopen', [InventoryController::class, 'sell']);
$router->post('/inventaris/geven', [InventoryController::class, 'give']);
$router->get('/voorwerp/{id}', [InventoryController::class, 'show']);

$router->get('/winkels', [ShopController::class, 'index'], free: true);
$router->get('/winkel/{id}', [ShopController::class, 'show'], free: true);
$router->post('/winkel/{id}', [ShopController::class, 'buy'], free: true);

$router->get('/marktplaats', [MarketController::class, 'index']);
$router->get('/marktplaats/verkopen', [MarketController::class, 'sell']);
$router->post('/marktplaats/verkopen', [MarketController::class, 'add']);
$router->post('/marktplaats/{id}/terug', [MarketController::class, 'takeBack']);
$router->post('/marktplaats/{id}', [MarketController::class, 'buy']);

$router->get('/kristalmarkt', [MarketController::class, 'crystals']);
$router->post('/kristalmarkt', [MarketController::class, 'addCrystals']);
$router->post('/kristalmarkt/{id}/terug', [MarketController::class, 'takeCrystals']);
$router->post('/kristalmarkt/{id}', [MarketController::class, 'buyCrystals']);

$router->get('/kristaltempel', [MarketController::class, 'temple']);
$router->post('/kristaltempel', [MarketController::class, 'swap']);

$router->get('/spelerswinkels', [PlayerShopController::class, 'index'], free: true);
$router->get('/spelerswinkel/{id}', [PlayerShopController::class, 'show'], free: true);
$router->post('/spelerswinkel/{id}', [PlayerShopController::class, 'buy'], free: true);
$router->get('/mijn-winkel', [PlayerShopController::class, 'mine']);
$router->post('/mijn-winkel/openen', [PlayerShopController::class, 'open'], free: true);
$router->post('/mijn-winkel/aanpassen', [PlayerShopController::class, 'rename']);
$router->post('/mijn-winkel/vullen', [PlayerShopController::class, 'fill']);
$router->post('/mijn-winkel/prijs', [PlayerShopController::class, 'reprice']);
$router->post('/mijn-winkel/terug', [PlayerShopController::class, 'takeBack']);
$router->post('/mijn-winkel/kas', [PlayerShopController::class, 'withdraw']);
$router->post('/mijn-winkel/uitbreiden', [PlayerShopController::class, 'grow']);
$router->post('/mijn-winkel/sluiten', [PlayerShopController::class, 'close']);

$router->get('/vip', [VipController::class, 'index']);
$router->post('/vip/{pack}', [VipController::class, 'order']);

$router->get('/casino', [CasinoController::class, 'index'], free: true);
$router->get('/casino/gokkast', [CasinoController::class, 'slots'], free: true);
$router->post('/casino/gokkast', [CasinoController::class, 'playSlots'], free: true);
$router->get('/casino/magisch', [CasinoController::class, 'magic'], free: true);
$router->post('/casino/magisch/{machine}', [CasinoController::class, 'playMagic'], free: true);
$router->get('/casino/roulette', [CasinoController::class, 'roulette'], free: true);
$router->post('/casino/roulette', [CasinoController::class, 'playRoulette'], free: true);
$router->get('/casino/geluksdoos', [CasinoController::class, 'box'], free: true);
$router->post('/casino/geluksdoos', [CasinoController::class, 'playBox'], free: true);
$router->get('/casino/blackjack', [CasinoController::class, 'blackjack'], free: true);
$router->post('/casino/blackjack', [CasinoController::class, 'playBlackjack'], free: true);
