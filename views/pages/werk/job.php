<?php

/**
 * De baan van de speler: promotie en de ladder.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Job          $job
 * @var App\Game\JobRank      $rank
 * @var App\Game\JobRank|null $best
 * @var string                $nextPay
 */

use App\Game\Gains;

$next = array_find($job->ranks, static fn (App\Game\JobRank $r): bool => $r->wage > $rank->wage);
$canRise = $best !== null && $best->wage > $rank->wage;
$target = $canRise ? $best : $next;
?>
<?= partial('partials/page-head', [
    'title' => "{$rank->name} bij {$job->name}",
    'intro' => 'Je krijgt elke dag loon en je wordt beter in je werk. Het volgende loon komt op ' . day($nextPay) . '.',
    'image' => 'stad',
    'tiles' => [
        ['Loon per dag', cash($rank->wage), 'banknote'],
        ['Kracht per dag', '+' . num($rank->gains['strength']), 'dumbbell'],
        ['Werkkracht per dag', '+' . num($rank->gains['labour']), 'hammer'],
        ['IQ per dag', '+' . num($rank->gains['iq']), 'brain'],
    ],
]) ?>
<div class="grid gap-4 md:grid-cols-2">
  <section class="kaart-rood flex flex-col overflow-hidden">
    <h2 class="kop kaart-kop">Jouw <b>promotie</b></h2>
    <div class="flex flex-1 flex-col p-4">
<?php if ($target === null): ?>
      <p class="text-bone/90">Hoger kan niet. Je staat helemaal bovenaan bij <?= e($job->name) ?>.</p>
<?php else: ?>
      <p class="text-bone/90">Als <?= e(lcfirst($target->name)) ?> verdien je <b class="text-money"><?= cash($target->wage) ?></b> per dag en win je <?= Gains::text($target->gains) ?>.</p>
      <div class="mt-4"><?= partial('pages/werk/deel-eisen', ['rank' => $target, 'player' => $player]) ?></div>
      <div class="mt-auto pt-4">
<?php if ($canRise): ?>
        <form method="post" action="/baan/promotie"><?= csrf_field() ?><button class="knop w-full">Promotie vragen</button></form>
<?php else: ?>
        <p class="knop-slot w-full"><?= icon('lock', 'size-4') ?><?= e($target->locked($player)) ?></p>
<?php endif ?>
      </div>
<?php endif ?>
    </div>
  </section>
  <section class="kaart flex flex-col overflow-hidden">
    <h2 class="kop kaart-kop">De <b>ladder</b></h2>
    <ol>
<?php foreach (array_reverse($job->ranks) as $step): $on = $step->id === $rank->id; $past = $step->wage < $rank->wage; ?>
      <li <?= $on ? 'aria-current="true"' : '' ?> class="flex min-h-12 items-center gap-3 border-b border-l-4 border-b-coal-700 px-4 py-2 <?= $on ? 'border-l-blood-400 bg-blood-900' : 'border-l-transparent' ?>">
        <?= icon($on ? 'briefcase' : ($past ? 'check' : 'lock'), $on ? 'size-4 text-blood-400' : 'size-4 text-ash') ?>
        <span class="min-w-0 flex-1 <?= $on ? 'font-semibold' : 'text-ash' ?>"><?= e($step->name) ?></span>
        <span class="text-sm font-semibold tabular-nums <?= $on ? 'text-money' : 'text-ash' ?>"><?= cash($step->wage) ?></span>
      </li>
<?php endforeach ?>
    </ol>
    <form method="post" action="/baan/ontslag" class="mt-auto p-4" data-confirm="Neem je ontslag bij <?= e($job->name) ?>? Je bent je rang en je volgende loon kwijt."><?= csrf_field() ?><button class="knop-zacht w-full">Ontslag nemen</button></form>
  </section>
</div>
