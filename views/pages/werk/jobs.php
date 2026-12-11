<?php

/**
 * Banen voor wie nog geen werk heeft.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var list<App\Game\Job> $jobs
 * @var string|null        $busy
 */

?>
<?= partial('partials/page-head', [
    'title' => 'Baan',
    'intro' => 'Elke dag krijg je loon en word je sterker of slimmer. Word je beter, dan vraag je promotie.',
    'image' => 'stad',
    'tiles' => [['Kracht', num(floor($player->strength)), 'dumbbell'], ['Werkkracht', num(floor($player->labour)), 'hammer'], ['IQ', num(floor($player->iq)), 'brain'], ['Hoogste loon', cash(max(array_map(static fn (App\Game\Job $j): int => array_last($j->ranks)->wage, $jobs))), 'banknote']],
]) ?>
<div class="grid gap-4 md:grid-cols-2">
<?php foreach ($jobs as $job): $first = array_first($job->ranks); $top = array_last($job->ranks); $lock = $busy ?? $first->locked($player); ?>
  <section class="kaart flex flex-col overflow-hidden">
    <h2 class="kaart-kop flex items-center gap-2.5"><?= icon($job->icon, 'size-5 text-blood-400') ?><?= e($job->name) ?></h2>
    <div class="flex flex-1 flex-col p-4">
      <p class="text-bone/85"><?= e($job->description) ?> Je baas: <?= e($job->boss) ?>.</p>
      <dl class="mt-3 grid grid-cols-2 gap-2">
        <div class="tegel"><dd class="font-bold text-money tabular-nums"><?= cash($first->wage) ?> per dag</dd><dt class="text-sm text-ash">als <?= e(lcfirst($first->name)) ?></dt></div>
        <div class="tegel"><dd class="font-bold text-money tabular-nums"><?= cash($top->wage) ?> per dag</dd><dt class="text-sm text-ash">als <?= e(lcfirst($top->name)) ?></dt></div>
      </dl>
      <h3 class="mt-4 mb-2 font-sans text-sm font-semibold text-ash">Nodig om te beginnen</h3>
      <?= partial('pages/werk/deel-eisen', ['rank' => $first, 'player' => $player]) ?>
      <div class="mt-auto pt-4">
<?php if ($lock === null): ?>
        <form method="post" action="/baan/<?= $job->id ?>"><?= csrf_field() ?><button class="knop w-full">Solliciteren</button></form>
<?php else: ?>
        <p class="knop-slot w-full"><?= icon('lock', 'size-4') ?><?= e(rtrim($lock, '.')) ?></p>
<?php endif ?>
      </div>
    </div>
  </section>
<?php endforeach ?>
</div>
