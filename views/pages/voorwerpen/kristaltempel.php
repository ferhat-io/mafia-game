<?php

/**
 * Kristaltempel: kristallen ruilen voor energie, IQ, geld of roofkunst.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

use App\Game\Trade;

$price = config('voorwerpen.temple');
$short = Trade::short($player, (int) $price['refill'], 'crystals');
$full = $player->energy >= $player->energyMax;
$swaps = [
    ['iq', 'Slimmer worden', 'graduation-cap', 'Wie slim is, krijgt promotie in zijn baan.', num($price['iq']) . ' IQ per kristal', (int) $price['iq'], 'IQ', 1],
    ['geld', 'Geld krijgen', 'banknote', 'Altijd dezelfde prijs. Op de kristalmarkt krijg je soms meer.', cash($price['cash']) . ' per kristal', (int) $price['cash'], null, 1],
    ['roofkunst', 'Beter roven', 'venetian-mask', 'Je kan een bedrijf beroven als jouw roofkunst hoger is dan zijn beveiliging.', '1 roofkunst voor ' . num($price['rob']) . ' kristallen', (int) $price['rob'], 'kristallen', (int) $price['rob']],
];
?>
<?= partial('partials/page-head', [
    'title' => 'Kristaltempel',
    'intro' => 'De monnik ruilt je kristallen voor energie, kennis, geld of roofkunst.',
    'image' => 'stralen',
    'tiles' => [['Jouw kristallen', num($player->crystals), 'gem'], ['Jouw energie', num($player->energy) . ' / ' . num($player->energyMax), 'zap'], ['Jouw IQ', num($player->iq), 'graduation-cap'], ['Jouw roofkunst', num($player->robSkill), 'venetian-mask']],
]) ?>

<div class="grid gap-4 md:grid-cols-2">
  <section class="kaart flex flex-col p-5">
    <h2 class="flex items-center gap-2.5 text-xl"><?= icon('zap', 'size-5 text-energy') ?>Energie vullen</h2>
    <p class="mt-1 text-bone/85">In een keer weer fit om te trainen en te vechten.</p>
    <p class="mt-2 font-semibold text-gold"><?= num($price['refill']) ?> kristallen</p>
    <div class="mt-auto pt-4">
<?php if ($full): ?>
      <p class="knop-slot w-full"><?= icon('lock', 'size-4') ?>Je energie is al vol</p>
<?php elseif ($short !== null): ?>
      <p class="knop-slot w-full"><?= icon('lock', 'size-4') ?><?= e($short) ?></p>
<?php else: ?>
      <form method="post" action="/kristaltempel" data-confirm="Geef je <?= num($price['refill']) ?> kristallen om je energie tot <?= num($player->energyMax) ?> te vullen?"><?= csrf_field() ?><input type="hidden" name="for" value="energie"><button class="knop w-full">Vullen</button></form>
<?php endif ?>
    </div>
  </section>
<?php foreach ($swaps as [$for, $title, $icon, $text, $rate, $each, $unit, $cost]): $max = intdiv($player->crystals, $cost); ?>
  <section class="kaart flex flex-col p-5">
    <h2 class="flex items-center gap-2.5 text-xl"><?= icon($icon, 'size-5 text-blood-400') ?><?= $title ?></h2>
    <p class="mt-1 text-bone/85"><?= $text ?></p>
    <p class="mt-2 font-semibold text-gold"><?= $rate ?></p>
    <div class="mt-auto pt-4">
<?php if ($max === 0): ?>
      <p class="knop-slot w-full"><?= icon('lock', 'size-4') ?><?= e((string) Trade::short($player, $cost, 'crystals')) ?></p>
<?php else: ?>
      <form method="post" action="/kristaltempel" class="grid grid-cols-[minmax(0,1fr)_auto] gap-2" data-prijs="<?= $each ?>" <?= $unit === null ? '' : 'data-eenheid="' . $unit . '"' ?> data-vraag="<?= $for === 'roofkunst' ? 'Ruil je {totaal} voor {aantal} roofkunst?' : 'Ruil je {aantal} kristallen voor {totaal}?' ?>">
        <?= csrf_field() ?><input type="hidden" name="for" value="<?= $for ?>">
        <label class="veld-label col-span-2 !mb-0" for="ruil-<?= $for ?>"><?= $for === 'roofkunst' ? 'Hoeveel roofkunst' : 'Hoeveel kristallen' ?></label>
        <input class="veld" id="ruil-<?= $for ?>" name="quantity" type="number" inputmode="numeric" min="1" max="<?= $max ?>" value="1" required>
        <button type="button" class="knop-zacht !px-4" data-fill="quantity:<?= $max ?>">Alles</button>
        <button class="knop col-span-2"><span><?= $for === 'roofkunst' ? 'Ruil' : 'Ruil voor' ?> <span class="tabular-nums" data-totaal></span></span></button>
      </form>
<?php endif ?>
    </div>
  </section>
<?php endforeach ?>
</div>
<script type="module" src="<?= asset('js/voorwerpen.js') ?>"></script>
