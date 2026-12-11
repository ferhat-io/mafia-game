<?php

/**
 * Straffen geven en opheffen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player $player
 * @var App\Game\Player $target
 * @var bool $mine mag dit crewlid aan deze speler komen
 * @var array<string, array> $running
 */

use App\Game\Admin\{Gate, Rights};

$kinds = config('beheer.punishments');
$allowed = $mine && $target->id !== $player->id;
?>
<?= partial('pages/beheer/deel-dossier', ['player' => $player, 'target' => $target]) ?>
<section class="kaart<?= $running === [] ? '' : '-rood' ?> mb-4 overflow-hidden">
  <h2 class="kop kaart-kop">Lopende <b>straffen</b></h2>
<?php if ($running === []): ?>
  <p class="flex items-center gap-3 p-4"><?= icon('circle-check', 'size-5 text-money') ?> <?= e($target->name) ?> heeft geen straf.</p>
<?php else: ?>
  <ul>
<?php foreach ($running as $kind => ['until' => $until, 'reason' => $reason]): $rule = $kinds[$kind]; ?>
    <li class="rij grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center">
      <div class="flex min-w-0 items-start gap-3"><?= icon($rule['icon'], 'mt-1 size-5 text-gold') ?><div class="min-w-0"><b class="text-white"><?= e($rule['label']) ?></b><p class="text-sm text-bone/85"><?= $until === Gate::FOREVER ? 'Voor altijd' : 'Tot ' . day($until) ?><?= $reason === '' ? '' : '. ' . e($reason) ?></p></div></div>
<?php if ($allowed && Rights::can($player, $rule['right'])): ?>
      <form method="post" action="/beheer/speler/<?= $target->id ?>/opheffen" class="grid" data-confirm="Hef je deze straf van <?= e($target->name) ?> op: <?= e(lcfirst($rule['label'])) ?>?"><?= csrf_field() ?><input type="hidden" name="kind" value="<?= $kind ?>"><button class="knop-zacht"><?= icon('lock-open', 'size-4') ?> Opheffen</button></form>
<?php endif ?>
    </li>
<?php endforeach ?>
  </ul>
<?php endif ?>
</section>

<?php if (!$allowed): ?>
<p class="knop-slot w-full"><?= icon('lock', 'size-4') ?><?= $target->id === $player->id ? 'Jezelf straffen kan niet' : 'Even hoog of hoger bij de crew' ?></p>
<?php else: ?>
<form method="post" action="/beheer/speler/<?= $target->id ?>/straffen" class="kaart grid gap-4 p-5 sm:grid-cols-2" data-zin="straf" data-naam="<?= e($target->name) ?>" data-confirm="Geef je <?= e($target->name) ?> deze straf?">
  <?= csrf_field() ?>
  <h2 class="kop text-xl sm:col-span-2">Straf <b>geven</b></h2>
  <div class="grid gap-2 sm:col-span-2 sm:grid-cols-2" role="radiogroup" aria-label="Soort straf">
<?php foreach ($kinds as $kind => $rule): ?>
<?php if (Rights::can($player, $rule['right'])): ?>
    <label class="flex min-h-11 cursor-pointer items-start gap-3 rounded-ui border border-coal-600 bg-coal-800 px-4 py-3 has-checked:border-blood-500 has-checked:bg-blood-800 has-focus-visible:outline-2 has-focus-visible:outline-gold"><input type="radio" name="kind" value="<?= $kind ?>" class="sr-only" required <?= old('kind') === $kind ? 'checked' : '' ?>><?= icon($rule['icon'], 'mt-0.5 size-5 text-blood-400') ?><span class="min-w-0"><b class="block text-white"><?= e($rule['label']) ?></b><span class="text-sm text-ash"><?= e($rule['text']) ?></span></span></label>
<?php else: ?>
    <div class="flex items-start gap-3 rounded-ui border border-coal-700 bg-coal-900 px-4 py-3"><?= icon('lock', 'mt-0.5 size-5 text-ash') ?><span class="min-w-0"><b class="block text-ash"><?= e($rule['label']) ?></b><span class="text-sm text-ash"><?= e(Rights::closed($rule['right'])) ?></span></span></div>
<?php endif ?>
<?php endforeach ?>
  </div>
  <?= partial('pages/beheer/deel-strafduur', ['forever' => Rights::can($player, 'ban')]) ?>
  <button class="knop sm:col-span-2"><?= icon('gavel', 'size-4') ?> Straf geven</button>
</form>

<?php if (Rights::can($player, 'ban')): ?>
<section class="kaart mt-4 grid gap-3 p-5 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center">
  <div><h2 class="kop text-xl">Overal <b>uitloggen</b></h2><p class="mt-1 text-bone/85"><?= e($target->name) ?> moet op elk toestel opnieuw inloggen.</p></div>
  <form method="post" action="/beheer/speler/<?= $target->id ?>/uitloggen" class="grid" data-confirm="Log je <?= e($target->name) ?> overal uit?"><?= csrf_field() ?><button class="knop-zacht"><?= icon('log-out', 'size-4') ?> Uitloggen</button></form>
</section>
<?php endif ?>
<?php endif ?>
