<?php

/**
 * Een bedrijf oprichten: soorten in een lijst, de gekozen soort ernaast.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var list<array> $types
 * @var array       $picked
 * @var list<array> $ranks
 * @var string|null $busy
 */

use App\Game\Gains;

$level = (int) config('werk.company.min_level');
$price = (int) $picked['price'];
[$low, $high] = config('werk.company.customers');
$lock = match (true) {
    $busy !== null => rtrim($busy, '.'),
    $player->level < $level => "Vanaf level {$level}",
    $player->cash < $price => 'Nog ' . cash($price - $player->cash) . ' nodig',
    default => null,
};
?>
<?= partial('partials/page-head', [
    'title' => 'Bedrijf oprichten',
    'intro' => 'Kies wat je wil beginnen. De omzet komt elke nacht in de kas, het loon van je mensen gaat eraf en de rest is voor jou.',
    'image' => 'stad',
    'tiles' => [['Op zak', cash($player->cash), 'wallet'], ['Jouw level', num($player->level), 'star']],
]) ?>
<div class="grid gap-4 md:grid-cols-[minmax(0,1fr)_minmax(300px,400px)]">
  <section class="kaart overflow-hidden">
    <h2 class="kop kaart-kop">Kies een <b>soort</b></h2>
    <ul>
<?php foreach ($types as $type): $on = $type['id'] === $picked['id']; ?>
      <li class="border-b border-coal-700 last:border-0">
        <a href="/bedrijf/oprichten?soort=<?= (int) $type['id'] ?>#dossier" <?= $on ? 'aria-current="true"' : '' ?> class="flex min-h-14 items-center gap-3 border-l-4 px-4 py-2 <?= $on ? 'border-blood-400 bg-blood-900' : 'border-transparent hover:bg-white/5' ?>">
          <?= icon($type['icon'], 'size-5 text-blood-400') ?>
          <span class="min-w-0 flex-1"><b class="block"><?= e($type['name']) ?></b><span class="text-sm text-ash"><?= (int) $type['total'] === 1 ? '1 in de stad' : num($type['total']) . ' in de stad' ?></span></span>
          <span class="font-semibold tabular-nums <?= $player->cash >= (int) $type['price'] ? 'text-money' : 'text-ash' ?>"><?= cash($type['price']) ?></span>
        </a>
      </li>
<?php endforeach ?>
    </ul>
  </section>
  <section class="kaart-rood scroll-mt-32 overflow-hidden" id="dossier">
    <h2 class="kaart-kop flex items-center gap-2.5"><?= icon($picked['icon'], 'size-5 text-blood-400') ?><?= e($picked['name']) ?></h2>
    <div class="p-4">
      <p class="text-bone/90"><?= e($picked['description']) ?></p>
      <dl class="mt-4 grid grid-cols-2 gap-2">
        <div class="tegel"><dd class="font-bold tabular-nums"><?= cash($price) ?></dd><dt class="text-sm text-ash">Oprichten</dt></div>
        <div class="tegel"><dd class="font-bold tabular-nums"><?= num($picked['start_spots']) ?></dd><dt class="text-sm text-ash">Werknemers</dt></div>
        <div class="tegel col-span-2"><dd class="font-bold text-money tabular-nums"><?= cash($price * $low) ?> tot <?= cash($price * $high) ?></dd><dt class="text-sm text-ash">Omzet per nacht in het begin</dt></div>
      </dl>
      <h3 class="mt-4 mb-2 font-sans text-sm font-semibold text-ash">Wat werknemers per nacht krijgen</h3>
      <ul class="grid gap-2">
<?php foreach ($ranks as $rank): ?>
        <li class="tegel"><b><?= e($rank['name']) ?>: <?= cash($rank['wage']) ?></b><span class="block text-sm text-ash"><?= e(Gains::text($rank['gains'])) ?></span></li>
<?php endforeach ?>
      </ul>
<?php if ($lock === null): ?>
      <form method="post" action="/bedrijf/oprichten" class="mt-4 grid gap-2" data-confirm="Richt je dit bedrijf (<?= e($picked['name']) ?>) op voor <?= cash($price) ?>?">
        <?= csrf_field() ?>
        <input type="hidden" name="type" value="<?= (int) $picked['id'] ?>">
        <label class="veld-label mb-0" for="naam">Naam van je bedrijf</label>
        <input class="veld" id="naam" name="name" minlength="3" maxlength="40" required autocomplete="off" value="<?= e(old('name')) ?>">
        <button class="knop">Oprichten</button>
      </form>
<?php else: ?>
      <p class="knop-slot mt-4 w-full"><?= icon('lock', 'size-4') ?><?= e($lock) ?></p>
<?php endif ?>
    </div>
  </section>
</div>
