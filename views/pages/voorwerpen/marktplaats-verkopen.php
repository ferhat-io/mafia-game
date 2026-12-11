<?php

/**
 * Eigen spullen op de marktplaats zetten en terughalen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

use App\Game\Trade;

$tabs = [['Aanbod', '/marktplaats'], ['Zelf verkopen', '/marktplaats/verkopen'], ['Kristalmarkt', '/kristalmarkt'], ['Spelerswinkels', '/spelerswinkels']];
$limit = (int) config('voorwerpen.market.max_listings');
?>
<?= partial('partials/tabs', ['tabs' => $tabs]) ?>
<?= partial('partials/page-head', [
    'title' => 'Zelf verkopen',
    'intro' => 'Zet iets uit je inventaris te koop. Je krijgt je geld zodra iemand koopt, ook als je niet online bent.',
    'image' => 'auto-voor',
    'tiles' => [['Jouw aanbiedingen', count($mine) . ' van ' . $limit, 'tag'], ['Voorwerpen bij je', num(array_sum(array_column($items, 'quantity'))), 'backpack']],
]) ?>

<div class="grid gap-5 md:grid-cols-2">
  <section class="kaart-rood p-5">
    <h2 class="kop text-xl">Te koop <b>zetten</b></h2>
<?php if ($items === []): ?>
    <p class="mt-2 text-bone/85">Je hebt niets bij je om te verkopen.</p>
    <a href="/winkels" class="knop mt-4 w-full">Naar de winkels</a>
<?php else: ?>
    <form method="post" action="/marktplaats/verkopen" class="mt-4 grid grid-cols-2 gap-3">
      <?= csrf_field() ?>
      <div class="col-span-2">
        <label class="veld-label" for="item">Voorwerp</label>
        <select class="veld" id="item" name="item">
<?php foreach ($items as ['item' => $item, 'quantity' => $quantity]): ?>
          <option value="<?= $item->id ?>"<?= $item->id === $picked ? ' selected' : '' ?>><?= e($item->name) ?> (je hebt er <?= num($quantity) ?><?= $item->sellPrice > 0 ? ', winkel geeft ' . cash($item->sellPrice) : '' ?>)</option>
<?php endforeach ?>
        </select>
      </div>
      <div>
        <label class="veld-label" for="quantity">Aantal</label>
        <input class="veld" id="quantity" name="quantity" type="number" inputmode="numeric" min="1" value="1" required>
      </div>
      <div>
        <label class="veld-label" for="currency">Betalen met</label>
        <select class="veld" id="currency" name="currency"><option value="cash">Geld</option><option value="crystals">Kristallen</option></select>
      </div>
      <div class="col-span-2">
        <label class="veld-label" for="price">Prijs per stuk</label>
        <input class="veld" id="price" name="price" inputmode="numeric" required placeholder="1.000">
      </div>
      <button class="knop col-span-2">Te koop zetten</button>
    </form>
<?php endif ?>
  </section>

  <section class="kaart overflow-hidden">
    <h2 class="kop kaart-kop">Jouw <b>aanbiedingen</b></h2>
    <ul>
<?php foreach ($mine as $row): ?>
      <li class="rij grid gap-3">
        <?= partial('pages/voorwerpen/deel-voorwerp', ['item' => $row['item'], 'quantity' => $row['quantity'], 'extra' => Trade::price($row['price'], $row['currency']) . ($row['quantity'] > 1 ? ' per stuk' : '')]) ?>
        <form method="post" action="/marktplaats/<?= $row['id'] ?>/terug"><?= csrf_field() ?><button class="knop-zacht">Terughalen</button></form>
      </li>
<?php endforeach ?>
<?php if ($mine === []): ?>
      <li class="rij text-ash">Je verkoopt nu niets.</li>
<?php endif ?>
    </ul>
  </section>
</div>
<script type="module" src="<?= asset('js/voorwerpen.js') ?>"></script>
