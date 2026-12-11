<?php

/**
 * De achterbuurt doorzoeken.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

/**
 * @var App\Game\Player       $player
 * @var array<string, array>  $places
 * @var array                 $today
 * @var list<array>           $recent
 */
$found = array_filter([
    $today['cash'] > 0 ? cash($today['cash']) : '',
    $today['crystals'] > 0 ? num($today['crystals']) . ($today['crystals'] === 1 ? ' kristal' : ' kristallen') : '',
    $today['items'] > 0 ? num($today['items']) . ($today['items'] === 1 ? ' voorwerp' : ' voorwerpen') : '',
]);
$looks = ['nothing' => ['wind', 'text-ash'], 'cash' => ['banknote', 'text-money'], 'item' => ['package-open', 'text-gold'], 'crystals' => ['gem', 'text-will'], 'jail' => ['lock', 'text-blood-400'], 'hospital' => ['cross', 'text-blood-400']];
?>
<?= partial('partials/page-head', [
    'title' => 'De achterbuurt',
    'intro' => 'Zoek tussen het vuil naar geld en spullen. Elke zoektocht kost een beurt, om middernacht krijg je er nieuwe.',
    'image' => 'straat',
    'tiles' => [
        ['Beurten over', num($player->streetTurns) . ' van ' . num(config('straat.street.turns')), 'footprints'],
        ['Buit van vandaag', $found === [] ? 'Nog niets' : implode(', ', $found), 'banknote'],
    ],
]) ?>

<div class="grid gap-4 lg:grid-cols-3">
<?php foreach ($places as $key => $place): ?>
  <section class="kaart flex flex-col p-5">
    <h2 class="flex items-center gap-2.5 text-xl"><?= icon($place['icon'], 'size-5 text-blood-400') ?><?= e($place['name']) ?></h2>
    <p class="mt-2 text-ash"><?= e($place['text']) ?></p>
    <dl class="my-4 grid grid-cols-2 gap-2">
      <div class="tegel"><dd class="font-bold"><?= e($place['loot']) ?></dd><dt class="text-sm text-ash">Vooral te vinden</dt></div>
      <div class="tegel"><dd class="font-bold <?= $place['risk'] >= 20 ? 'text-blood-400' : ($place['risk'] >= 10 ? 'text-gold' : 'text-money') ?>"><?= $place['risk'] ?>%</dd><dt class="text-sm text-ash">Kans dat het misloopt</dt></div>
    </dl>
<?php if ($player->streetTurns > 0): ?>
    <form method="post" action="/straat" class="mt-auto"><?= csrf_field() ?><input type="hidden" name="plek" value="<?= e($key) ?>"><button class="knop w-full"><?= icon('search') ?> Zoeken</button></form>
<?php else: ?>
    <p class="knop-slot mt-auto w-full"><?= icon('lock', 'size-4') ?>Morgen weer</p>
<?php endif ?>
  </section>
<?php endforeach ?>
</div>

<?php if ($recent !== []): ?>
<section class="kaart mt-5 overflow-hidden">
  <h2 class="kop kaart-kop">Jouw laatste <b>zoektochten</b></h2>
  <ul>
<?php foreach ($recent as $row): [$icon, $color] = $looks[$row['outcome']]; ?>
    <li class="rij flex items-start gap-3"><?= icon($icon, "mt-0.5 size-5 {$color}") ?><span class="min-w-0"><?= e($row['message']) ?><span class="block text-sm text-ash"><?= e($places[$row['place']]['name'] ?? '') ?>, <?= e(day($row['created_at'])) ?></span></span></li>
<?php endforeach ?>
  </ul>
</section>
<?php endif ?>
