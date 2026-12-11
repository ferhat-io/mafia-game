<?php

/**
 * Geluksdoos.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

use App\Game\Casino\LuckyBox;

$rules = config('casino.box.prizes');
$odds = LuckyBox::odds();
$rows = [
    ['cash', 'banknote', cash($rules['cash']['min']) . ' tot ' . cash($rules['cash']['max'])],
    ['crystals', 'gem', "{$rules['crystals']['min']} tot {$rules['crystals']['max']} kristallen"],
    ['item', 'sparkles', 'Iets zeldzaams, soms het Duivelszwaard'],
    ['thief', 'venetian-mask', 'Je wordt bestolen, hoogstens ' . cash($rules['thief']['max'])],
    ['nothing', 'package-open', 'Een lege doos'],
];
?>
<?= partial('pages/voorwerpen/deel-casino-kop', [
    'title' => 'Geluksdoos',
    'intro' => 'Een man in een steegje heeft dozen. Niemand weet wat erin zit, hij ook niet.',
    'tiles' => [['Een doos kost', cash(config('casino.box.price'))], ['Per dag', config('casino.box.per_day') . ' dozen', 'gift']],
]) ?>
<div class="grid gap-5 md:grid-cols-[minmax(0,1fr)_20rem]">
  <section class="kaart-rood flex flex-col justify-center p-4 sm:p-6"><div id="scherm" class="scroll-mt-32"><?= partial('pages/voorwerpen/scherm-geluksdoos', ['last' => $last, 'player' => $player]) ?></div></section>
  <section class="kaart overflow-hidden">
    <h2 class="kop kaart-kop">Wat zit <b>erin</b></h2>
    <ul>
<?php foreach ($rows as [$key, $icon, $text]): ?>
      <li class="rij flex items-center gap-3"><?= icon($icon, 'size-5 text-blood-400') ?><span class="min-w-0 flex-1"><?= e($text) ?></span><b class="tabular-nums"><?= round($odds[$key]) ?>%</b></li>
<?php endforeach ?>
    </ul>
  </section>
</div>
<script type="module" src="<?= asset('js/casino.js') ?>"></script>
