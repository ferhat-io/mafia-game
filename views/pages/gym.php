<?php

/**
 * Sportschool.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

?>
<section class="relative mb-4 overflow-hidden rounded-ui border border-coal-700 bg-black">
  <img src="<?= img('sportschool') ?>" alt="" class="absolute inset-y-0 right-0 h-full w-auto max-w-none max-sm:opacity-30">
  <div class="relative p-5 sm:p-8">
    <h1 class="text-3xl font-semibold">Sportschool</h1>
    <p class="mt-1 max-w-xs text-bone/85">Elke set kost een energie. Met meer wil win je meer per set.</p>
    <p class="mt-3 flex items-center gap-2 text-lg font-bold tabular-nums"><?= icon('zap', 'size-5 text-energy') ?><?= num($player->energy) ?> / <?= num($player->energyMax) ?> energie</p>
  </div>
</section>

<div class="grid gap-4 md:grid-cols-2">
<?php foreach ($stats as $stat): ?>
  <section class="kaart p-5">
    <div class="flex items-center justify-between gap-3">
      <h2 class="flex items-center gap-2.5 text-xl"><?= icon($stat->icon(), 'size-5 text-blood-400') ?><?= $stat->label() ?></h2>
      <p class="text-xl font-bold tabular-nums"><?= number_format($player->{$stat->value}, 1, ',', '.') ?></p>
    </div>
    <p class="mt-1 text-ash"><?= $stat->exercise() ?></p>
<?php if ($player->energy > 0): ?>
    <form method="post" action="/sportschool" class="mt-4 grid grid-cols-[1fr_auto] gap-3">
      <?= csrf_field() ?>
      <input type="hidden" name="stat" value="<?= $stat->value ?>">
      <label class="sr-only" for="energy-<?= $stat->value ?>">Energie voor <?= strtolower($stat->label()) ?></label>
      <input class="veld" id="energy-<?= $stat->value ?>" name="energy" type="number" inputmode="numeric" min="1" max="<?= $player->energy ?>" value="<?= $player->energy ?>">
      <button class="knop">Trainen</button>
    </form>
<?php else: ?>
    <p class="knop-slot mt-4 w-full"><?= icon('lock', 'size-4') ?>Geen energie meer</p>
<?php endif ?>
  </section>
<?php endforeach ?>
</div>
