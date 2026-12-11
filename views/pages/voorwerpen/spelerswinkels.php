<?php

/**
 * Winkels van andere spelers, met zoeken.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

use App\Game\Trade;

$tabs = [['Aanbod', '/marktplaats'], ['Zelf verkopen', '/marktplaats/verkopen'], ['Kristalmarkt', '/kristalmarkt'], ['Spelerswinkels', '/spelerswinkels']];
?>
<?= partial('partials/tabs', ['tabs' => $tabs]) ?>
<?= partial('partials/page-head', [
    'title' => 'Spelerswinkels',
    'intro' => 'Winkels van spelers, met hun eigen prijzen. Soms goedkoper dan in de stad, soms net niet.',
    'image' => 'stad',
    'tiles' => [['Winkels open', num($pager->total), 'store'], ['Voorwerpen te koop', num($total), 'package']],
]) ?>

<div class="mb-5 grid gap-4 md:grid-cols-2">
  <form method="get" action="/spelerswinkels" class="kaart flex flex-col p-4">
    <label class="veld-label" for="zoek">Zoek een voorwerp in alle winkels</label>
    <div class="mt-auto flex gap-2">
      <input class="veld min-w-0" id="zoek" name="zoek" value="<?= e($search) ?>" maxlength="60" placeholder="Pistool">
      <button class="knop !px-4" aria-label="Zoeken"><?= icon('search', 'size-5') ?></button>
    </div>
  </form>
  <div class="kaart flex flex-col p-4">
<?php if ($mine !== null): ?>
    <p class="text-bone/85">Jouw winkel heet <b class="text-white"><?= e($mine['name']) ?></b>. In de kas zit <b class="text-money"><?= cash($mine['cash']) ?></b>.</p>
    <div class="mt-auto pt-3"><a href="/mijn-winkel" class="knop w-full">Naar mijn winkel</a></div>
<?php else: ?>
    <p class="text-bone/85">Open je eigen winkel voor <b class="text-money"><?= cash($openPrice) ?></b> en verkoop terwijl je slaapt.</p>
    <div class="mt-auto pt-3"><a href="/mijn-winkel" class="knop w-full">Een winkel openen</a></div>
<?php endif ?>
  </div>
</div>

<?php if ($search !== ''): ?>
<section class="kaart mb-5 overflow-hidden">
  <h2 class="kop kaart-kop">Gevonden voor <b><?= e($search) ?></b></h2>
  <ul>
<?php foreach ($found as $row): ?>
    <li class="rij grid gap-2 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center">
      <div>
        <p class="flex items-center gap-2 font-semibold"><?= icon($row['icon'], 'size-4 text-blood-400') ?><?= e(Trade::count((int) $row['quantity'], $row['name'])) ?></p>
        <p class="text-sm text-ash"><b class="text-money"><?= cash($row['price']) ?></b> bij <?= e($row['owner']) ?></p>
      </div>
      <a href="/spelerswinkel/<?= $row['shop_id'] ?>" class="knop-zacht"><?= e($row['shop']) ?></a>
    </li>
<?php endforeach ?>
<?php if ($found === []): ?>
    <li class="rij text-ash">Geen enkele speler verkoopt dit nu. <a href="/marktplaats?zoek=<?= e(rawurlencode($search)) ?>" class="text-gold underline">Zoek op de marktplaats</a></li>
<?php endif ?>
  </ul>
</section>
<?php endif ?>

<?php if ($shops === []): ?>
<?= partial('partials/empty', ['icon' => 'store', 'text' => 'Er is nog geen enkele winkel open. De eerste betaalt het minst.']) ?>
<?php endif ?>
<ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
<?php foreach ($shops as $shop): ?>
  <li><a href="/spelerswinkel/<?= $shop['id'] ?>" class="noir flex h-full min-h-44 flex-col justify-end rounded-ui border border-white/10 p-4 hover:border-blood-400">
    <img src="<?= img($shop['sign']) ?>" alt="" loading="lazy" class="object-top">
    <b class="font-serif text-xl leading-tight break-words"><?= e($shop['name']) ?></b>
    <span class="text-bone/90">Van <?= e($shop['owner']) ?></span>
    <span class="text-sm text-bone/90"><?= (int) $shop['stock'] === 0 ? 'Nu uitverkocht' : num($shop['stock']) . ((int) $shop['stock'] === 1 ? ' voorwerp te koop' : ' voorwerpen te koop') ?></span>
  </a></li>
<?php endforeach ?>
</ul>
<?= $pager->links() ?>
<script type="module" src="<?= asset('js/voorwerpen.js') ?>"></script>
