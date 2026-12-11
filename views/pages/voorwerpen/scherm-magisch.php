<?php

/**
 * Scherm van de magische kasten met hun pot.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

/** @var array|null $last vorige beurt */

use App\Game\Casino\MagicSlots;
?>
<div data-wacht="<?= isset($last['digits']) ? 1700 : 0 ?>" style="--wacht:<?= isset($last['digits']) ? '1.6s' : '0s' ?>" class="grid gap-4 lg:grid-cols-3">
<?php foreach (MagicSlots::machines() as $key => $machine): $played = isset($last['digits']) && $last['machine'] === $key; $said = ($last['machine'] ?? '') === $key; $digits = $played ? $last['digits'] : '159'; ?>
  <section class="kaart-rood flex flex-col p-5 text-center <?= $played && $last['won'] > 0 ? 'winst' : '' ?>">
    <h2 class="text-xl font-semibold"><?= e($machine['name']) ?></h2>
    <p class="mt-1 text-sm text-ash">In de pot</p>
    <p class="font-serif text-3xl font-semibold text-gold tabular-nums"><?= cash($machine['pot']) ?></p>
    <div class="rollen relative mx-auto mt-3 grid w-full max-w-60 grid-cols-3 gap-2 rounded-ui border-2 border-gold/50 bg-black p-2 [--cel:3rem] <?= $played ? '' : 'rol-stil' ?>">
<?php foreach (str_split($digits) as $i => $hit): $n = 10 + $i * 5; ?>
      <div class="rol rounded-ui" style="--n:<?= $n ?>;--tijd:<?= .8 + $i * .35 ?>s">
        <div class="rol-band font-serif text-3xl font-semibold">
<?php for ($c = 0; $c < $n; $c++): ?>
          <span><?= $c === $n - 2 ? $hit : random_int(1, 9) ?></span>
<?php endfor ?>
        </div>
        <i class="winlijn"></i>
      </div>
<?php endforeach ?>
    </div>
    <p class="mt-3 flex min-h-12 items-center justify-center text-sm <?= $said ? 'uitslag font-semibold ' . (($last['won'] ?? 0) > 0 ? 'text-gold' : 'text-bone') : 'text-ash' ?>" <?= $said ? 'role="status"' : '' ?>><?= $said ? e($last['text']) : ($machine['winner'] !== null ? 'Laatste winnaar: ' . e($machine['winner']) . ' met ' . cash($machine['won_amount']) : 'Nog niemand won hier') ?></p>
    <div class="mt-auto pt-3">
<?php if ($player->cash < $machine['stake']): ?>
      <p class="knop-slot w-full"><?= icon('lock', 'size-4') ?>Nog <?= cash($machine['stake'] - $player->cash) ?> nodig</p>
<?php else: ?>
      <form method="post" action="/casino/magisch/<?= e($key) ?>" data-casino><?= csrf_field() ?><button class="knop w-full">Speel voor <?= cash($machine['stake']) ?></button></form>
<?php endif ?>
    </div>
  </section>
<?php endforeach ?>
</div>
