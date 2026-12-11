<?php

/**
 * Roulette.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

use App\Game\Casino\{House, Roulette};

$on = $last['on'] ?? 'rood';
$look = [
    'rood' => 'bg-blood-600 text-white',
    'zwart' => 'bg-coal-800 text-white',
    'groen' => 'bg-[#1f7a45] text-white',
];
$cell = 'flex min-h-11 cursor-pointer items-center justify-center rounded-ui border border-white/10 px-1 text-center font-semibold tabular-nums select-none hover:border-ash has-checked:border-gold has-checked:ring-2 has-checked:ring-gold has-focus-visible:border-white';
?>
<?= partial('pages/voorwerpen/deel-casino-kop', [
    'title' => 'Roulette',
    'intro' => 'Kies waarop je inzet en laat het wiel draaien. Valt het op nul, dan winnen alleen de spelers die op nul inzetten.',
    'tiles' => [['Hoogste inzet', cash(House::maxBet($player, 'roulette'))], ['Voordeel van het huis', House::edge(config('casino.roulette.number') / 37), 'scale']],
]) ?>
<div class="grid gap-5 lg:grid-cols-[22rem_minmax(0,1fr)] lg:items-stretch">
  <section class="kaart-rood grid place-items-center p-4"><div id="scherm" class="w-full scroll-mt-32"><?= partial('pages/voorwerpen/scherm-roulette', ['last' => $last]) ?></div></section>
  <form method="post" action="/casino/roulette" data-casino class="kaart flex flex-col gap-4 p-4 sm:p-5">
    <?= csrf_field() ?>
    <fieldset class="min-w-0">
      <legend class="veld-label">Een vak, betaalt <?= Roulette::pays('rood') ?> keer (dozijn <?= Roulette::pays('dozijn1') ?> keer)</legend>
      <div class="grid grid-cols-3 gap-2">
<?php foreach (Roulette::BETS as $bet => $label): ?>
        <label class="<?= $cell ?> <?= $bet === 'rood' ? $look['rood'] : ($bet === 'zwart' ? $look['zwart'] : 'bg-white/5') ?>"><input type="radio" name="on" value="<?= $bet ?>" class="sr-only" <?= $on === $bet ? 'checked' : '' ?>><?= $label ?></label>
<?php endforeach ?>
      </div>
    </fieldset>
    <fieldset class="min-w-0">
      <legend class="veld-label">Of een getal, betaalt <?= Roulette::pays('0') ?> keer</legend>
      <div class="grid grid-cols-6 gap-2 sm:grid-cols-9">
<?php for ($n = 0; $n <= 36; $n++): ?>
        <label class="<?= $cell ?> <?= $look[Roulette::color($n)] ?> <?= $n === 0 ? 'col-span-6 sm:col-span-9' : '' ?>"><input type="radio" name="on" value="<?= $n ?>" class="sr-only" <?= $on === (string) $n ? 'checked' : '' ?>><?= $n ?></label>
<?php endfor ?>
      </div>
    </fieldset>
    <div class="mt-auto max-lg:sticky max-lg:bottom-[calc(4.1rem+env(safe-area-inset-bottom))] max-lg:z-10 max-lg:-mx-4 max-lg:-mb-4 max-lg:border-t max-lg:border-blood-700 max-lg:bg-coal-900 max-lg:p-4 sm:max-lg:-mx-5 sm:max-lg:-mb-5">
      <?= partial('pages/voorwerpen/deel-inzet', ['player' => $player, 'game' => 'roulette', 'compact' => true]) ?>
      <button class="knop mt-2 w-full lg:min-h-14 lg:text-lg">Draaien</button>
    </div>
  </form>
</div>
<script type="module" src="<?= asset('js/casino.js') ?>"></script>
