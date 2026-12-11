<?php

/**
 * Beheer van je eigen winkel.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

use App\Game\Trade;

$used = array_sum(array_column($stock, 'quantity'));
$size = (int) $shop['size'];
$room = max(0, $size - $used);
$cash = (int) $shop['cash'];
$growBy = (int) config('voorwerpen.player_shop.grow_by');
$biggest = $size + $growBy > (int) config('voorwerpen.player_shop.max_size');
$short = Trade::short($player, $growPrice);
?>
<?= partial('partials/page-head', [
    'title' => $shop['name'],
    'intro' => 'Jouw winkel. Leg er spullen in, kies je prijs en haal het geld uit de kas.',
    'image' => $shop['sign'],
    'tiles' => [['In de kas', cash($cash)], ['Plaats gebruikt', num($used) . ' van ' . num($size), 'package'], ['Al verkocht', num($shop['sold']), 'shopping-bag'], ['Al verdiend', cash($earned)]],
]) ?>

<div class="grid gap-5 md:grid-cols-2">
  <section class="kaart-rood flex flex-col p-5" id="vullen">
    <h2 class="kop text-xl">In je winkel <b>leggen</b></h2>
<?php if ($room === 0): ?>
    <p class="mt-2 text-bone/85">Je winkel is vol. Breid hem uit of haal iets terug.</p>
<?php elseif ($items === []): ?>
    <p class="mt-2 text-bone/85">Je hebt niets in je inventaris om te verkopen.</p>
    <div class="mt-auto pt-4"><a href="/winkels" class="knop w-full">Naar de winkels</a></div>
<?php else: ?>
    <form method="post" action="/mijn-winkel/vullen" class="mt-4 grid grid-cols-2 gap-3">
      <?= csrf_field() ?>
      <div class="col-span-2">
        <label class="veld-label" for="item">Voorwerp</label>
        <select class="veld" id="item" name="item">
<?php foreach ($items as ['item' => $item, 'quantity' => $quantity]): ?>
          <option value="<?= $item->id ?>"<?= $item->id === $picked ? ' selected' : '' ?>><?= e($item->name) ?> (je hebt er <?= num($quantity) ?>)</option>
<?php endforeach ?>
        </select>
      </div>
      <div>
        <label class="veld-label" for="quantity">Aantal</label>
        <input class="veld" id="quantity" name="quantity" type="number" inputmode="numeric" min="1" max="<?= $room ?>" value="1" required>
      </div>
      <div>
        <label class="veld-label" for="price">Prijs per stuk</label>
        <input class="veld" id="price" name="price" inputmode="numeric" required placeholder="1.000">
      </div>
      <button class="knop col-span-2">In de winkel leggen</button>
    </form>
<?php endif ?>
  </section>

  <section class="kaart overflow-hidden">
    <h2 class="kop kaart-kop">Jouw <b>voorraad</b></h2>
    <ul>
<?php foreach ($stock as ['item' => $item, 'quantity' => $quantity, 'price' => $price]): ?>
      <li class="rij grid gap-3">
        <?= partial('pages/voorwerpen/deel-voorwerp', ['item' => $item, 'quantity' => $quantity, 'extra' => cash($price) . ' per stuk']) ?>
        <form method="post" action="/mijn-winkel/prijs" class="grid grid-cols-2 gap-2">
          <?= csrf_field() ?><input type="hidden" name="item" value="<?= $item->id ?>">
          <input class="veld col-span-2" name="price" inputmode="numeric" value="<?= num($price) ?>" aria-label="Prijs van <?= e($item->name) ?>" required>
          <button class="knop-zacht !px-4">Nieuwe prijs</button>
          <button class="knop-zacht !px-4" formaction="/mijn-winkel/terug">Terughalen</button>
        </form>
      </li>
<?php endforeach ?>
<?php if ($stock === []): ?>
      <li class="rij text-ash">Je winkel is leeg. Leg er iets in om te verkopen.</li>
<?php endif ?>
    </ul>
  </section>

  <section class="kaart flex flex-col p-5">
    <h2 class="kop text-xl">De <b>kas</b></h2>
<?php if ($cash > 0): ?>
    <p class="mt-1 text-bone/85">Er zit <?= cash($cash) ?> in. Haal het eruit om het te gebruiken.</p>
    <form method="post" action="/mijn-winkel/kas" class="mt-auto flex flex-wrap gap-2 pt-4">
      <?= csrf_field() ?>
      <input class="veld !w-auto min-w-0 flex-1" name="amount" inputmode="numeric" value="<?= num($cash) ?>" aria-label="Bedrag" required>
      <button class="knop">Opnemen</button>
    </form>
<?php else: ?>
    <p class="mt-1 text-bone/85">De kas is leeg. Elke verkoop komt hier terecht.</p>
    <div class="mt-auto pt-4"><p class="knop-slot w-full"><?= icon('lock', 'size-4') ?>Nog niets verkocht</p></div>
<?php endif ?>
  </section>

  <section class="kaart flex flex-col p-5">
    <h2 class="kop text-xl">Meer <b>plaats</b></h2>
    <p class="mt-1 text-bone/85">Nu kan je <?= num($size) ?> voorwerpen kwijt. <?= $biggest ? 'Groter kan niet.' : 'Voor ' . cash($growPrice) . " komen er {$growBy} bij." ?></p>
<?php if (!$biggest): ?>
    <div class="mt-auto pt-4">
<?php if ($short !== null): ?>
      <p class="knop-slot w-full"><?= icon('lock', 'size-4') ?><?= e($short) ?></p>
<?php else: ?>
      <form method="post" action="/mijn-winkel/uitbreiden" <?= $growPrice > 10000 ? 'data-confirm="Breid je winkel uit voor ' . cash($growPrice) . '?"' : '' ?>><?= csrf_field() ?><button class="knop w-full">Uitbreiden voor <?= cash($growPrice) ?></button></form>
<?php endif ?>
    </div>
<?php endif ?>
  </section>

  <section class="kaart overflow-hidden">
    <h2 class="kop kaart-kop">Laatste <b>verkopen</b></h2>
    <ul>
<?php foreach ($sales as $sale): ?>
      <li class="rij"><?= player_link($sale['buyer']) ?> kocht <?= e(Trade::count((int) $sale['quantity'], $sale['name'])) ?> voor <b class="text-money"><?= cash($sale['total']) ?></b><span class="block text-sm text-ash"><?= day($sale['created_at']) ?></span></li>
<?php endforeach ?>
<?php if ($sales === []): ?>
      <li class="rij text-ash">Nog geen klanten gehad.</li>
<?php endif ?>
    </ul>
  </section>

  <section class="kaart flex flex-col p-5">
    <h2 class="kop text-xl">Winkel <b>sluiten</b></h2>
    <p class="mt-1 text-bone/85">Je voorraad gaat terug naar je inventaris en de kas naar jou. Een nieuwe winkel moet je opnieuw betalen.</p>
    <form method="post" action="/mijn-winkel/sluiten" class="mt-auto pt-4" data-confirm="Sluit je <?= e($shop['name']) ?>? Je krijgt je voorraad en <?= cash($cash) ?> uit de kas terug, maar niet wat het openen kostte."><?= csrf_field() ?><button class="knop-zacht w-full">Sluiten</button></form>
  </section>

  <form method="post" action="/mijn-winkel/aanpassen" class="kaart grid gap-4 p-5 md:col-span-2">
    <h2 class="kop text-xl">Naam en <b>uithangbord</b></h2>
    <?= csrf_field() ?>
    <div>
      <label class="veld-label" for="name">Naam</label>
      <input class="veld" id="name" name="name" required minlength="3" maxlength="40" value="<?= e($shop['name']) ?>">
    </div>
    <div>
      <label class="veld-label" for="description">Uitleg</label>
      <textarea class="veld min-h-24 py-2" id="description" name="description" maxlength="255" rows="3"><?= e($shop['description']) ?></textarea>
    </div>
    <?= partial('pages/voorwerpen/deel-uithangbord', ['picked' => $shop['sign']]) ?>
    <button class="knop">Bewaren</button>
  </form>
</div>
