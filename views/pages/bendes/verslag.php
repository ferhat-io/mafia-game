<?php

/**
 * Verslag van een afgelopen bendemisdaad.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Gang $gang
 * @var array         $job
 * @var int           $waiting
 */

$won = $job['outcome'] === 'success';
?>
<?= partial('pages/bendes/_kop', ['gang' => $gang, 'waiting' => $waiting, 'intro' => 'Zo liep de klus af.']) ?>

<section class="kaart-rood p-5">
  <p class="font-semibold <?= $won ? 'text-money' : 'text-blood-400' ?>"><?= $won ? 'Gelukt' : 'Mislukt' ?></p>
  <h2 class="text-2xl font-semibold"><?= e($job['name']) ?></h2>
  <p class="mt-3 text-lg leading-relaxed text-bone"><?= e($job['report']) ?></p>
  <dl class="mt-4 grid gap-2 sm:grid-cols-3">
    <div class="rounded-ui bg-black/55 px-3 py-2"><dd class="font-bold tabular-nums <?= $won ? 'text-money' : '' ?>"><?= cash($job['cash']) ?></dd><dt class="text-sm text-ash">In de kas</dt></div>
    <div class="rounded-ui bg-black/55 px-3 py-2"><dd class="font-bold"><?= day($job['finished_at']) ?></dd><dt class="text-sm text-ash">Uitgevoerd</dt></div>
    <div class="rounded-ui bg-black/55 px-3 py-2"><dd class="font-bold"><?= $job['starter'] === null ? 'Onbekend' : player_link($job['starter']) ?></dd><dt class="text-sm text-ash">Gekozen door</dt></div>
  </dl>
  <a href="/bende/misdaad" class="knop-zacht mt-4 w-full sm:w-auto"><?= icon('chevron-left', 'size-4') ?> Terug naar de klussen</a>
</section>
