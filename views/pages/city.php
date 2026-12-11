<?php

/**
 * De stad: elke plek een tegel.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

$places = [
    ['Misdaden', 'misdaad', '/misdaden', $openCrimes > 0 ? "{$openCrimes} klussen mogelijk" : 'Je lef is op', 'col-span-2 sm:row-span-2 min-h-60', 'object-right'],
    ['Sportschool', 'sportschool', '/sportschool', "{$player->energy} energie klaar", 'col-span-2 min-h-36', 'object-right'],
    ['Winkels', 'wapens', '/winkels', 'Wapens, eten en meer', 'min-h-36', 'object-right'],
    ['Casino', 'casino', '/casino', 'Waag een gok', 'min-h-36', ''],
    ['Gevangenis', 'cel', '/gevangenis', $counts['jailed'] . ' opgesloten', 'min-h-36', ''],
    ['Ziekenhuis', 'ziekenhuis', '/ziekenhuis', $player->hospitalSeconds > 0 ? 'Je ligt hier' : 'Je bent gezond', 'min-h-36', ''],
    ['Vastgoed', 'vastgoed', '/vastgoed', 'Nu: ' . $player->house, 'col-span-2 min-h-36', 'object-right'],
    ['Achterbuurt', 'straat', '/straat', 'Zoek naar buit', 'min-h-36', ''],
    ['Vliegveld', 'vliegveld', '/reisbureau', 'Reis naar 7 steden', 'min-h-36', ''],
    ['Krant', 'krant', '/krant', 'Lees het nieuws', 'col-span-2 min-h-36', ''],
];
?>
<h1 class="mb-3 text-2xl font-semibold"><?= e($player->city) ?></h1>
<nav class="grid grid-cols-2 gap-3 sm:grid-cols-4" aria-label="Plekken in de stad">
<?php foreach ($places as [$label, $image, $href, $info, $size, $pos]): ?>
  <a href="<?= $href ?>" class="noir flex flex-col justify-end rounded-ui border border-white/10 p-3 sm:p-4 hover:border-blood-400 <?= $size ?>">
    <img src="<?= img($image) ?>" alt="" class="<?= $pos ?>">
    <b class="font-serif leading-tight <?= $label === 'Misdaden' ? 'text-3xl' : 'text-lg sm:text-xl' ?>"><?= $label ?></b>
    <span class="text-bone/90 <?= $label === 'Misdaden' ? '' : 'text-sm' ?>"><?= e($info) ?></span>
<?php if ($label === 'Misdaden'): ?>
    <span class="knop mt-3 self-start">Bekijk de klussen</span>
<?php endif ?>
  </a>
<?php endforeach ?>
</nav>

