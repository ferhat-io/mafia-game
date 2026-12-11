<?php

/**
 * Marktplaats: wat andere spelers verkopen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

use App\Game\{Gear, Trade};

$worn = Gear::worn($player);
$tabs = [['Aanbod', '/marktplaats'], ['Zelf verkopen', '/marktplaats/verkopen'], ['Kristalmarkt', '/kristalmarkt'], ['Spelerswinkels', '/spelerswinkels']];
$pick = static fn (bool $on): string => $on ? ' selected' : '';
$searching = $filter['name'] !== '' || $filter['type'] > 0 || $filter['currency'] !== '';
?>
<?= partial('partials/tabs', ['tabs' => $tabs]) ?>
<?= partial('partials/page-head', [
    'title' => 'Marktplaats',
    'intro' => 'Koop van andere spelers, met geld of met kristallen. Vergelijk met de winkelprijs.',
    'image' => 'auto-schuin',
    'tiles' => [['Aanbiedingen', num($pager->total), 'tag'], ['Jouw kristallen', num($player->crystals), 'gem']],
]) ?>

<form method="get" action="/marktplaats" class="kaart mb-5 grid grid-cols-2 gap-3 p-4 md:grid-cols-[minmax(0,2fr)_repeat(3,minmax(0,1fr))_auto] md:items-end">
  <div class="col-span-2 md:col-span-1">
    <label class="veld-label" for="zoek">Zoeken</label>
    <input class="veld" id="zoek" name="zoek" value="<?= e($filter['name']) ?>" maxlength="60" placeholder="Naam van een voorwerp">
  </div>
  <div>
    <label class="veld-label" for="soort">Soort</label>
    <select class="veld" id="soort" name="soort">
      <option value="">Alles</option>
<?php foreach ($types as $type): ?>
      <option value="<?= $type['id'] ?>"<?= $pick((int) $type['id'] === $filter['type']) ?>><?= e($type['name']) ?></option>
<?php endforeach ?>
    </select>
  </div>
  <div>
    <label class="veld-label" for="munt">Betalen met</label>
    <select class="veld" id="munt" name="munt">
      <option value="">Alles</option>
      <option value="geld"<?= $pick($filter['currency'] === 'cash') ?>>Geld</option>
      <option value="kristallen"<?= $pick($filter['currency'] === 'crystals') ?>>Kristallen</option>
    </select>
  </div>
  <div>
    <label class="veld-label" for="volgorde">Volgorde</label>
    <select class="veld" id="volgorde" name="volgorde">
      <option value="">Nieuwste</option>
      <option value="goedkoop"<?= $pick($filter['sort'] === 'goedkoop') ?>>Goedkoopste</option>
      <option value="duur"<?= $pick($filter['sort'] === 'duur') ?>>Duurste</option>
    </select>
  </div>
  <button class="knop self-end"><?= icon('search', 'size-4') ?>Zoeken</button>
</form>

<?php if ($listings === []): ?>
<?= $searching
    ? partial('partials/empty', ['icon' => 'search', 'text' => 'Niets gevonden. Probeer een andere naam of soort.', 'href' => '/marktplaats', 'label' => 'Toon alles'])
    : partial('partials/empty', ['icon' => 'tag', 'text' => 'Er staat nu niets te koop. Zet zelf iets aan en verdien eraan.', 'href' => '/marktplaats/verkopen', 'label' => 'Iets verkopen']) ?>
<?php else: ?>
<ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
<?php foreach ($listings as $row): ['item' => $item, 'price' => $price, 'quantity' => $quantity, 'currency' => $currency] = $row;
    $mine = (int) $row['seller_id'] === $player->id;
    $short = Trade::short($player, $price, $currency); ?>
  <li class="kaart flex flex-col p-4">
    <?= partial('pages/voorwerpen/deel-voorwerp', ['item' => $item, 'quantity' => $quantity, 'compare' => Gear::compare($item, $worn)]) ?>
    <p class="mt-2 text-sm text-ash">Van <?= $mine ? 'jou' : player_link($row['seller']) ?>, <?= ago($row['created_at']) ?> geleden. <?= $item->isBuyable ? 'In de winkel ' . cash($item->buyPrice) . '.' : 'Niet in de winkel.' ?></p>
    <p class="mt-auto flex items-center gap-1.5 pt-3 text-lg font-bold tabular-nums <?= $currency === 'cash' ? 'text-money' : 'text-will' ?>"><?= $currency === 'cash' ? '' : icon('gem', 'size-4') ?><?= e(Trade::price($price, $currency)) ?><?= $quantity > 1 ? '<span class="text-sm font-normal text-ash">per stuk</span>' : '' ?></p>
<?php if ($mine): ?>
    <form method="post" action="/marktplaats/<?= $row['id'] ?>/terug" class="mt-2"><?= csrf_field() ?><button class="knop-zacht w-full">Terughalen</button></form>
<?php elseif ($short !== null): ?>
    <p class="knop-slot mt-2 w-full"><?= icon('lock', 'size-4') ?><?= e($short) ?></p>
<?php else: ?>
    <form method="post" action="/marktplaats/<?= $row['id'] ?>" class="mt-2 grid gap-2" data-prijs="<?= $price ?>" <?= $currency === 'cash' ? 'data-grens="10000"' : 'data-eenheid="kristallen"' ?> data-vraag="Koop je {aantal} x <?= e($item->name) ?> voor {totaal}?">
      <?= csrf_field() ?>
      <details class="group">
        <summary class="inline-flex min-h-11 list-none items-center gap-1.5 text-sm text-ash hover:text-white"><?= icon('gift', 'size-4') ?>Als cadeau voor iemand<?= icon('chevron-down', 'size-4 group-open:rotate-180') ?></summary>
        <input class="veld hidden group-open:block" name="to" maxlength="20" autocomplete="off" placeholder="Naam van de speler" aria-label="Cadeau voor deze speler">
      </details>
      <div class="flex gap-2">
<?php if ($quantity > 1): ?>
        <input class="veld !w-20" name="quantity" type="number" inputmode="numeric" min="1" max="<?= $quantity ?>" value="1" aria-label="Aantal">
<?php else: ?>
        <input type="hidden" name="quantity" value="1">
<?php endif ?>
        <button class="knop min-w-0 flex-1">Kopen</button>
      </div>
    </form>
<?php endif ?>
  </li>
<?php endforeach ?>
</ul>
<?= $pager->links() ?>
<?php endif ?>
<script type="module" src="<?= asset('js/voorwerpen.js') ?>"></script>
