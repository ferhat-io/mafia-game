<?php

/**
 * Inventaris: wat je draagt en wat je bij je hebt.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

use App\Game\{Gear, Item};

$attack = array_sum(array_map(static fn (?Item $i): int => $i->weaponPower ?? 0, $worn));
$armor = $worn['pantser']->armorPower ?? 0;
?>
<?= partial('partials/page-head', [
    'title' => 'Inventaris',
    'intro' => $giveTo === null ? 'Draag een wapen als wapen 1 of 2. Tik op Meer om iets weg te geven of te koop te zetten.' : "Kies wat je aan {$giveTo} geeft.",
    'image' => 'gangster',
    'tiles' => [['Voorwerpen', num($total), 'backpack'], ['Verkoopwaarde', cash($worth)], ['Aanval', num($attack), 'swords'], ['Pantser', num($armor), 'shield']],
]) ?>

<?php if ($giveTo !== null): ?>
<section class="kaart-rood mb-5 flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
  <p class="flex items-center gap-2.5 text-lg"><?= icon('gift', 'size-5 text-gold') ?><span>Je geeft iets aan <?= player_link($giveTo) ?></span></p>
  <a href="/inventaris" class="knop-zacht">Stop met geven</a>
</section>
<?php else: ?>
<section class="kaart mb-5 overflow-hidden">
  <h2 class="kop kaart-kop">Wat je <b>draagt</b></h2>
  <ul class="md:grid md:grid-cols-3">
<?php foreach (Gear::SLOTS as $slot => [, $label, $icon]): $item = $worn[$slot]; ?>
    <li class="rij flex items-center gap-3 md:border-r md:border-b-0 md:last:border-r-0">
      <span class="grid size-11 shrink-0 place-items-center rounded-ui <?= $item === null ? 'bg-white/5 text-ash' : 'bg-blood-900 text-blood-400' ?>"><?= icon($icon, 'size-6') ?></span>
      <div class="min-w-0 flex-1">
        <p class="text-sm text-ash"><?= $label ?></p>
<?php if ($item === null): ?>
        <p class="font-semibold text-ash">Leeg</p>
<?php else: ?>
        <p class="leading-snug"><a href="/voorwerp/<?= $item->id ?>" class="font-semibold text-white hover:underline"><?= e($item->name) ?></a></p>
        <p class="text-sm text-ash"><?= e($item->power()) ?></p>
<?php endif ?>
      </div>
<?php if ($item !== null): ?>
      <form method="post" action="/inventaris/uitdoen"><?= csrf_field() ?><input type="hidden" name="slot" value="<?= $slot ?>"><button class="knop-zacht !px-3">Uitdoen</button></form>
<?php endif ?>
    </li>
<?php endforeach ?>
  </ul>
</section>
<?php endif ?>

<?php if ($groups === []): ?>
<?= partial('partials/empty', ['icon' => 'backpack', 'text' => 'Je hebt nog niets bij je. In de winkels koop je wapens, bescherming en eten.', 'href' => '/winkels', 'label' => 'Naar de winkels']) ?>
<?php endif ?>

<div class="grid gap-5">
<?php foreach ($groups as $type => $rows): ?>
  <section class="kaart overflow-hidden">
    <h2 class="kaart-kop flex items-center gap-2.5"><?= icon($rows[0]['item']->icon, 'size-5 text-blood-400') ?><?= e($type) ?></h2>
    <ul>
<?php foreach ($rows as ['item' => $item, 'quantity' => $quantity]): ?>
      <li class="rij grid gap-3 md:grid-cols-[minmax(0,1fr)_auto] md:items-center">
        <?= partial('pages/voorwerpen/deel-voorwerp', ['item' => $item, 'quantity' => $quantity, 'compare' => Gear::compare($item, $worn)]) ?>
        <div class="flex flex-wrap gap-2 md:justify-end lg:flex-nowrap">
<?php if ($giveTo !== null): ?>
          <form method="post" action="/inventaris/geven" class="flex w-full gap-2 md:w-auto" data-vraag="Geef je {aantal} x <?= e($item->name) ?> aan <?= e($giveTo) ?>?">
            <?= csrf_field() ?>
            <input type="hidden" name="item" value="<?= $item->id ?>"><input type="hidden" name="to" value="<?= e($giveTo) ?>"><input type="hidden" name="back" value="geven">
<?php if ($quantity > 1): ?>
            <input class="veld !w-20" name="quantity" type="number" inputmode="numeric" min="1" max="<?= $quantity ?>" value="1" aria-label="Aantal">
<?php else: ?>
            <input type="hidden" name="quantity" value="1">
<?php endif ?>
            <button class="knop min-w-0 flex-1"><?= icon('gift', 'size-4') ?>Geven</button>
          </form>
<?php else: ?>
<?php if ($item->isUsable()): ?>
          <form method="post" action="/inventaris/gebruiken" class="w-full md:w-auto"><?= csrf_field() ?><input type="hidden" name="item" value="<?= $item->id ?>"><button class="knop w-full">Gebruiken</button></form>
<?php elseif ($item->weaponPower > 0): ?>
          <form method="post" action="/inventaris/aandoen" class="grid w-full grid-cols-2 gap-2 md:w-auto"><?= csrf_field() ?><input type="hidden" name="item" value="<?= $item->id ?>">
            <button class="knop !px-4" name="slot" value="wapen1">Wapen 1</button>
            <button class="knop !px-4" name="slot" value="wapen2">Wapen 2</button>
          </form>
<?php elseif ($item->armorPower > 0): ?>
          <form method="post" action="/inventaris/aandoen" class="w-full md:w-auto"><?= csrf_field() ?><input type="hidden" name="item" value="<?= $item->id ?>"><button class="knop w-full" name="slot" value="pantser">Aandoen</button></form>
<?php endif ?>
<?php if ($item->sellPrice > 0): ?>
          <form method="post" action="/inventaris/verkopen" class="flex flex-1 gap-2 md:flex-none" data-prijs="<?= $item->sellPrice ?>" data-vraag="Verkoop je {aantal} x <?= e($item->name) ?> voor {totaal}?">
            <?= csrf_field() ?>
            <input type="hidden" name="item" value="<?= $item->id ?>">
<?php if ($quantity > 1): ?>
            <input class="veld !w-16" name="quantity" type="number" inputmode="numeric" min="1" max="<?= $quantity ?>" value="1" aria-label="Aantal om te verkopen">
<?php else: ?>
            <input type="hidden" name="quantity" value="1">
<?php endif ?>
            <button class="knop-zacht flex-1 !px-3">Verkoop <span class="text-money tabular-nums" data-totaal><?= cash($item->sellPrice) ?></span></button>
          </form>
<?php endif ?>
          <a href="/voorwerp/<?= $item->id ?>" class="knop-zacht !px-4 max-md:grow">Meer</a>
<?php endif ?>
        </div>
      </li>
<?php endforeach ?>
    </ul>
  </section>
<?php endforeach ?>
</div>
<script type="module" src="<?= asset('js/voorwerpen.js') ?>"></script>
