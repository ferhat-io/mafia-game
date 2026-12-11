<?php

/**
 * VIP: wat het doet en welke pakketten er zijn.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

use App\Game\Vip;

$euro = static fn (float $price): string => '€ ' . number_format($price, 2, ',', '.');
$left = $player->isVip ? (int) ceil((strtotime($player->vipUntil) - time()) / 86400) : 0;
$minutes = intdiv((int) config('regen.seconds'), 60);
?>
<?= partial('partials/page-head', [
    'title' => 'VIP',
    'intro' => 'Als VIP herstel je ongeveer dubbel zo snel. Meer energie, lef, leven en wil, dus meer misdaden en meer gevechten per dag.',
    'image' => 'dame',
    'tiles' => $player->isVip
        ? [['Je bent VIP', $left === 1 ? 'Nog 1 dag' : 'Nog ' . num($left) . ' dagen', 'crown'], ['Tot en met', day($player->vipUntil), 'calendar']]
        : [['Jouw status', 'Geen VIP', 'crown'], ['Herstel om de', "{$minutes} min", 'clock']],
]) ?>

<section class="kaart mb-5 overflow-hidden">
  <h2 class="kop kaart-kop">Zo snel <b>herstel</b> je</h2>
  <table class="tabel">
    <thead><tr><th>Elke <?= $minutes ?> minuten</th><th>Gewoon</th><th class="!text-gold">VIP</th></tr></thead>
    <tbody>
<?php foreach ($regen as [$label, $icon, $normal, $vip]): ?>
      <tr><td><span class="flex items-center gap-2"><?= icon($icon, 'size-4 text-blood-400') ?><?= $label ?></span></td><td class="tabular-nums">+<?= num($normal) ?></td><td class="font-bold text-gold tabular-nums">+<?= num($vip) ?></td></tr>
<?php endforeach ?>
    </tbody>
  </table>
</section>

<?php foreach ([['VIP-<b>pakketten</b>', $packs], ['Los te <b>koop</b>', $extras]] as [$head, $list]): ?>
<h2 class="kop mb-3 text-2xl"><?= $head ?></h2>
<ul class="mb-6 grid gap-4 sm:grid-cols-2 <?= count($list) > 2 ? 'lg:grid-cols-3' : '' ?>">
<?php foreach ($list as $key => $pack): $contents = Vip::contents($pack); ?>
  <li class="<?= $key === 'don' ? 'kaart-rood' : 'kaart' ?> flex flex-col p-5">
    <h3 class="text-xl font-semibold"><?= e($pack['name']) ?></h3>
    <p class="mt-1 text-2xl font-bold text-gold tabular-nums"><?= $euro($pack['price']) ?></p>
    <ul class="mt-3 grid gap-1.5">
<?php foreach ($contents as $line): ?>
      <li class="flex items-start gap-2"><?= icon('check', 'mt-1 size-4 text-money') ?><?= e($line) ?></li>
<?php endforeach ?>
<?php if (($pack['item'] ?? '') === 'Wildrank'): ?>
      <li class="text-ash">Vult je wil in een keer helemaal bij. Zo slaag je vaker in misdaden.</li>
<?php endif ?>
    </ul>
    <div class="mt-auto pt-4">
<?php if ($isOpen): ?>
      <form method="post" action="/vip/<?= e($key) ?>" data-confirm="Proefbestelling van <?= e($pack['name']) ?>? Er wordt niets betaald."><?= csrf_field() ?><button class="knop w-full">Bestellen</button></form>
<?php else: ?>
      <p class="knop-slot w-full"><?= icon('lock', 'size-4') ?>Binnenkort</p>
<?php endif ?>
    </div>
  </li>
<?php endforeach ?>
</ul>
<?php endforeach ?>
<p class="text-sm text-ash"><?= $isOpen ? 'Testmodus: bestellingen worden meteen geleverd en er wordt niets betaald. Spelers zien hier "Binnenkort".' : 'Betalen kan binnenkort. Tot dan kan je VIP niet kopen.' ?></p>
