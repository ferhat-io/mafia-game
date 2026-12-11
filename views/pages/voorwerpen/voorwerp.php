<?php

/**
 * Een voorwerp: wat het doet, wat je ermee kan en waar het te koop is.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

use App\Game\Gear;

$compare = Gear::compare($item, $worn);
$wearing = array_keys(array_filter($worn, static fn ($w): bool => $w?->id === $item->id));
$isGear = $item->weaponPower > 0 || $item->armorPower > 0;
?>
<?= partial('partials/page-head', [
    'title' => $item->name,
    'intro' => $item->description,
    'image' => $isGear ? 'wapens' : null,
    'tiles' => array_values(array_filter([
        ['In je inventaris', num($quantity), 'backpack'],
        $item->weaponPower > 0 ? ['Aanval', num($item->weaponPower), 'swords'] : null,
        $item->armorPower > 0 ? ['Pantser', num($item->armorPower), 'shield'] : null,
        $item->isUsable() ? ['Werking', $item->power(), 'zap'] : null,
        $item->isBuyable ? ['Winkelprijs', cash($item->buyPrice)] : null,
        $item->sellPrice > 0 ? ['Verkoopt voor', cash($item->sellPrice)] : null,
    ])),
]) ?>

<?php if ($wearing !== []): ?>
<section class="kaart mb-5 flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
  <p class="flex items-center gap-2.5"><?= icon('circle-check', 'size-5 text-money') ?>Je draagt dit nu als <?= e(lcfirst(Gear::SLOTS[$wearing[0]][1])) ?>.</p>
  <form method="post" action="/inventaris/uitdoen"><?= csrf_field() ?><input type="hidden" name="slot" value="<?= $wearing[0] ?>"><button class="knop-zacht w-full">Uitdoen</button></form>
</section>
<?php endif ?>

<?php if ($quantity > 0): ?>
<div class="mb-5 grid gap-4 md:grid-cols-2">
<?php if ($isGear): ?>
  <section class="kaart flex flex-col p-5">
    <h2 class="kop text-xl"><?= $item->weaponPower > 0 ? 'Wapen <b>dragen</b>' : 'Pantser <b>aandoen</b>' ?></h2>
    <p class="mt-1 text-bone/85"><?= e(ucfirst($compare[1])) ?>.<?= $compare[1] === 'je draagt nu niets' ? '' : ' Wat je nu draagt, gaat terug in je inventaris.' ?></p>
    <form method="post" action="/inventaris/aandoen" class="mt-auto flex gap-2 pt-4">
      <?= csrf_field() ?><input type="hidden" name="item" value="<?= $item->id ?>">
<?php if ($item->weaponPower > 0): ?>
      <button class="knop flex-1 !px-3" name="slot" value="wapen1">Wapen 1</button>
      <button class="knop flex-1 !px-3" name="slot" value="wapen2">Wapen 2</button>
<?php else: ?>
      <button class="knop flex-1" name="slot" value="pantser">Aandoen</button>
<?php endif ?>
    </form>
  </section>
<?php elseif ($item->isUsable()): ?>
  <section class="kaart flex flex-col p-5">
    <h2 class="kop text-xl">Nu <b>gebruiken</b></h2>
    <p class="mt-1 text-bone/85">Je krijgt <?= e($item->power()) ?>, tot je maximum. Daarna is het op.</p>
    <form method="post" action="/inventaris/gebruiken" class="mt-auto pt-4"><?= csrf_field() ?><input type="hidden" name="item" value="<?= $item->id ?>"><button class="knop w-full">Gebruiken</button></form>
  </section>
<?php endif ?>
  <section class="kaart flex flex-col p-5">
    <h2 class="kop text-xl">Aan een winkel <b>verkopen</b></h2>
<?php if ($item->sellPrice > 0): ?>
    <p class="mt-1 text-bone/85">Je krijgt meteen <?= cash($item->sellPrice) ?> per stuk.</p>
    <form method="post" action="/inventaris/verkopen" class="mt-auto flex flex-wrap gap-2 pt-4" data-prijs="<?= $item->sellPrice ?>" data-vraag="Verkoop je {aantal} x <?= e($item->name) ?> voor {totaal}?">
      <?= csrf_field() ?><input type="hidden" name="item" value="<?= $item->id ?>">
      <input class="veld !w-20" name="quantity" type="number" inputmode="numeric" min="1" max="<?= $quantity ?>" value="1" aria-label="Aantal om te verkopen">
<?php if ($quantity > 1): ?>
      <button type="button" class="knop-zacht !px-4" data-fill="quantity:<?= $quantity ?>">Alles</button>
<?php endif ?>
      <button class="knop flex-1">Verkoop <span class="tabular-nums" data-totaal><?= cash($item->sellPrice) ?></span></button>
    </form>
<?php else: ?>
    <p class="mt-1 text-bone/85">Geen enkele winkel koopt dit. Andere spelers misschien wel.</p>
<?php endif ?>
  </section>
  <section class="kaart flex flex-col p-5">
    <h2 class="kop text-xl">Aan een speler <b>geven</b></h2>
    <p class="mt-1 text-bone/85">Gratis en meteen. Je krijgt het niet terug.</p>
    <form method="post" action="/inventaris/geven" class="mt-auto grid grid-cols-[minmax(0,1fr)_5rem] gap-2 pt-4" data-vraag="Geef je {aantal} x <?= e($item->name) ?> aan {aan}?">
      <?= csrf_field() ?><input type="hidden" name="item" value="<?= $item->id ?>">
      <input class="veld" name="to" required maxlength="20" autocomplete="off" placeholder="Naam van de speler" aria-label="Naam van de speler">
      <input class="veld" name="quantity" type="number" inputmode="numeric" min="1" max="<?= $quantity ?>" value="1" aria-label="Aantal om te geven">
      <button class="knop col-span-2"><?= icon('gift', 'size-4') ?>Geven</button>
    </form>
  </section>
  <section class="kaart flex flex-col p-5">
    <h2 class="kop text-xl">Te koop <b>zetten</b></h2>
    <p class="mt-1 text-bone/85">Kies zelf je prijs en wacht tot een andere speler koopt.</p>
    <div class="mt-auto grid gap-2 pt-4">
      <a href="/marktplaats/verkopen?item=<?= $item->id ?>" class="knop w-full"><?= icon('tag', 'size-4') ?>Op de marktplaats</a>
<?php if ($myShop !== null): ?>
      <a href="/mijn-winkel?item=<?= $item->id ?>#vullen" class="knop-zacht w-full"><?= icon('shopping-bag', 'size-4') ?>In je eigen winkel</a>
<?php else: ?>
      <a href="/mijn-winkel" class="knop-slot w-full"><?= icon('lock', 'size-4') ?>Open eerst een eigen winkel</a>
<?php endif ?>
    </div>
  </section>
</div>
<?php endif ?>

<section class="kaart overflow-hidden">
  <h2 class="kop kaart-kop">Waar te <b>koop</b></h2>
  <ul>
<?php foreach ($shops as $shop): $locked = $shop->locked($player); ?>
    <li class="rij"><a href="/winkel/<?= $shop->id ?>" class="font-semibold text-white hover:underline"><?= e($shop->name) ?></a> <span class="text-ash">in <?= e($shop->city) ?>, <?= cash($item->buyPrice) ?></span><?= $locked !== null ? '<span class="flex items-center gap-1.5 text-sm text-ash">' . icon('lock', 'size-3.5') . e($locked) . '</span>' : '' ?></li>
<?php endforeach ?>
<?php if ($market !== null): ?>
    <li class="rij"><a href="/marktplaats?zoek=<?= e(rawurlencode($item->name)) ?>" class="font-semibold text-white hover:underline">Marktplaats</a> <span class="text-ash">vanaf <?= cash($market['price']) ?>, van <?= e($market['seller']) ?></span></li>
<?php endif ?>
<?php if ($playerShop !== null): ?>
    <li class="rij"><a href="/spelerswinkel/<?= $playerShop['shop_id'] ?>" class="font-semibold text-white hover:underline"><?= e($playerShop['shop']) ?></a> <span class="text-ash">winkel van een speler, vanaf <?= cash($playerShop['price']) ?></span></li>
<?php endif ?>
<?php if ($shops === [] && $market === null && $playerShop === null): ?>
    <li class="rij text-ash">Nergens op dit moment. Hou de <a href="/marktplaats" class="text-gold underline">marktplaats</a> in het oog.</li>
<?php endif ?>
  </ul>
</section>
<p class="mt-4"><a href="/inventaris" class="knop-zacht"><?= icon('chevron-left', 'size-4') ?>Inventaris</a></p>
<script type="module" src="<?= asset('js/voorwerpen.js') ?>"></script>
