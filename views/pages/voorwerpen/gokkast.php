<?php

/**
 * Gokkast.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

use App\Game\Casino\House;

$symbols = config('casino.slots.symbols');
$pair = $symbols[config('casino.slots.pair')];
?>
<?= partial('pages/voorwerpen/deel-casino-kop', [
    'title' => 'Gokkast',
    'intro' => 'Drie gelijke tekens betalen het meest, twee kersen ook. Je wint ' . round($odds['won'] * 100) . ' van de 100 keer iets.',
    'tiles' => [['Hoogste inzet', cash(House::maxBet($player, 'gokkast'))], ['Voordeel van het huis', House::edge($odds['returned']), 'scale']],
]) ?>
<div class="grid gap-5 md:grid-cols-[minmax(0,1fr)_18rem]">
  <section class="kaart-rood p-4 sm:p-6">
    <div id="scherm" class="scroll-mt-32"><?= partial('pages/voorwerpen/scherm-gokkast', ['last' => $last]) ?></div>
    <form method="post" action="/casino/gokkast" data-casino class="mx-auto mt-2 max-w-md">
      <?= csrf_field() ?>
      <?= partial('pages/voorwerpen/deel-inzet', ['player' => $player, 'game' => 'gokkast']) ?>
      <button class="knop mt-3 w-full !min-h-14 text-lg">Draaien</button>
    </form>
  </section>
  <section class="kaart overflow-hidden">
    <h2 class="kop kaart-kop">Wat je <b>wint</b></h2>
    <ul>
<?php foreach ($symbols as $symbol): ?>
      <li class="rij flex items-center justify-between gap-3"><span class="flex gap-1 <?= $symbol['color'] ?>" aria-label="Drie keer <?= e($symbol['name']) ?>"><?= str_repeat(icon($symbol['icon'], 'size-6'), 3) ?></span><b class="tabular-nums"><?= num($symbol['pays']) ?> keer je inzet</b></li>
<?php endforeach ?>
      <li class="rij flex items-center justify-between gap-3"><span class="flex gap-1 <?= $pair['color'] ?>" aria-label="Twee keer <?= e($pair['name']) ?>"><?= str_repeat(icon($pair['icon'], 'size-6'), 2) ?></span><b class="tabular-nums"><?= num(config('casino.slots.pair_pays')) ?> keer je inzet</b></li>
    </ul>
  </section>
</div>
<script type="module" src="<?= asset('js/casino.js') ?>"></script>
