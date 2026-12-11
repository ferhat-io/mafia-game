<?php

/**
 * Kristalmarkt: kristallen kopen en verkopen voor geld.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

$tabs = [['Aanbod', '/marktplaats'], ['Zelf verkopen', '/marktplaats/verkopen'], ['Kristalmarkt', '/kristalmarkt'], ['Spelerswinkels', '/spelerswinkels']];
$temple = (int) config('voorwerpen.temple.cash');
?>
<?= partial('partials/tabs', ['tabs' => $tabs]) ?>
<?= partial('partials/page-head', [
    'title' => 'Kristalmarkt',
    'intro' => 'Spelers verkopen hier hun kristallen. In de kristaltempel krijg je altijd ' . cash($temple) . ' per kristal.',
    'image' => 'stralen',
    'tiles' => [['Jouw kristallen', num($player->crystals), 'gem'], ['Laagste prijs', $cheapest === null ? 'Geen aanbod' : cash($cheapest)]],
]) ?>

<div class="grid gap-5 md:grid-cols-[minmax(0,1fr)_20rem]">
  <section class="kaart-rood p-5 md:order-2">
    <h2 class="kop text-xl">Zelf <b>verkopen</b></h2>
<?php if ($player->crystals > 0): ?>
    <form method="post" action="/kristalmarkt" class="mt-4 grid gap-3">
      <?= csrf_field() ?>
      <div>
        <label class="veld-label" for="quantity">Hoeveel kristallen</label>
        <input class="veld" id="quantity" name="quantity" type="number" inputmode="numeric" min="1" max="<?= $player->crystals ?>" value="<?= $player->crystals ?>" required>
      </div>
      <div>
        <label class="veld-label" for="price">Prijs per kristal</label>
        <input class="veld" id="price" name="price" inputmode="numeric" value="<?= max($temple, (int) $cheapest) ?>" required>
      </div>
      <button class="knop">Te koop zetten</button>
    </form>
<?php else: ?>
    <p class="mt-2 text-bone/85">Je hebt geen kristallen om te verkopen. Je vindt ze in de achterbuurt en in de geluksdoos.</p>
    <p class="knop-slot mt-4 w-full"><?= icon('lock', 'size-4') ?>Eerst kristallen nodig</p>
<?php endif ?>
  </section>

  <section class="kaart overflow-hidden">
    <h2 class="kop kaart-kop">Te <b>koop</b></h2>
    <ul>
<?php foreach ($listings as $row): $quantity = (int) $row['quantity']; $price = (int) $row['price']; $mine = (int) $row['seller_id'] === $player->id; $can = min($quantity, intdiv($player->cash, $price)); ?>
      <li class="rij grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center">
        <div class="min-w-0">
          <p class="flex items-center gap-2 text-lg font-semibold"><?= icon('gem', 'size-5 text-will') ?><?= num($quantity) ?> <?= $quantity === 1 ? 'kristal' : 'kristallen' ?></p>
          <p class="text-sm text-ash"><b class="text-money"><?= cash($price) ?></b> per stuk, van <?= $mine ? 'jou' : player_link($row['seller']) ?></p>
        </div>
<?php if ($mine): ?>
        <form method="post" action="/kristalmarkt/<?= $row['id'] ?>/terug"><?= csrf_field() ?><button class="knop-zacht w-full">Terughalen</button></form>
<?php elseif ($can === 0): ?>
        <p class="knop-slot"><?= icon('lock', 'size-4') ?><?= e((string) App\Game\Trade::short($player, $price)) ?></p>
<?php else: ?>
        <form method="post" action="/kristalmarkt/<?= $row['id'] ?>" class="flex gap-2" data-prijs="<?= $price ?>" data-grens="10000" data-vraag="Koop je {aantal} kristallen voor {totaal}?">
          <?= csrf_field() ?>
          <input class="veld !w-24" name="quantity" type="number" inputmode="numeric" min="1" max="<?= $quantity ?>" value="<?= $can ?>" aria-label="Aantal kristallen">
          <button class="knop min-w-0 flex-1 !px-4">Koop <span class="tabular-nums" data-totaal><?= cash($price * $can) ?></span></button>
        </form>
<?php endif ?>
      </li>
<?php endforeach ?>
<?php if ($listings === []): ?>
      <li class="rij text-ash">Niemand verkoopt nu kristallen. Zet de jouwe te koop en bepaal zelf de prijs.</li>
<?php endif ?>
    </ul>
  </section>
</div>
<?= $pager->links() ?>
<script type="module" src="<?= asset('js/voorwerpen.js') ?>"></script>
