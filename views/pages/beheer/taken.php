<?php

/**
 * Taken die vanzelf lopen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var list<array> $crons
 */

$late = count(array_filter($crons, static fn (array $c): bool => $c['late']));
?>
<?= partial('partials/page-head', [
    'title' => 'Taken',
    'intro' => 'Deze taken lopen vanzelf. Loopt er een achter, dan staat de cron op de server niet goed.',
    'tiles' => [['Taken', num(count($crons)), 'clock'], ['Lopen achter', num($late), 'triangle-alert']],
]) ?>
<ul class="kaart">
<?php foreach ($crons as $cron): ?>
  <li class="rij grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center">
    <div class="min-w-0"><b class="text-white"><?= e($cron['label']) ?></b><p class="text-bone/85"><?= e($cron['text']) ?></p><p class="text-sm text-ash"><?= e($cron['every']) ?>, <span class="<?= $cron['late'] ? 'font-semibold text-gold' : '' ?>"><?= $cron['ran'] === null ? 'nog nooit gelopen' : 'laatst op ' . day($cron['ran']) ?></span></p></div>
    <form method="post" action="/beheer/taken" class="grid" data-confirm="Draai je de taak <?= e($cron['label']) ?> nu meteen?"><?= csrf_field() ?><input type="hidden" name="name" value="<?= e($cron['name']) ?>"><button class="knop-zacht"><?= icon('play', 'size-4') ?> Nu draaien</button></form>
  </li>
<?php endforeach ?>
</ul>
