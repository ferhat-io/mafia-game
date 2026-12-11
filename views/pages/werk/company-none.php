<?php

/**
 * Bedrijf voor wie er nog niet in werkt.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var string|null $busy
 * @var int         $total
 * @var list<array> $applications
 */

$level = (int) config('werk.company.min_level');
$lock = $busy ?? ($player->level < $level ? "Vanaf level {$level}" : null);
?>
<?= partial('partials/page-head', [
    'title' => 'Bedrijf',
    'intro' => 'Elke nacht betaalt een bedrijf loon, en je krijgt er een bedrijfspunt bij. Zelf oprichten kan ook: dan is de winst voor jou.',
    'image' => 'stad',
    'tiles' => [['Bedrijven in de stad', num($total), 'building-2'], ['Jouw punten', num($player->companyPoints), 'ticket']],
]) ?>
<div class="grid gap-4 md:grid-cols-2">
  <section class="kaart-rood flex flex-col overflow-hidden">
    <h2 class="kop kaart-kop">Ga <b>werken</b></h2>
    <div class="flex flex-1 flex-col p-4">
      <p class="mb-4 text-bone/90">Solliciteer bij het bedrijf van een andere speler. Je krijgt elke nacht loon en wordt sterker of slimmer, naargelang je rang.</p>
      <a href="/bedrijven" class="knop mt-auto w-full">Bekijk de bedrijven</a>
    </div>
  </section>
  <section class="kaart flex flex-col overflow-hidden">
    <h2 class="kop kaart-kop">Word <b>directeur</b></h2>
    <div class="flex flex-1 flex-col p-4">
      <p class="mb-4 text-bone/90">Richt een bedrijf op en neem spelers aan. Jij beslist over het loon, de kas en de beveiliging.</p>
<?php if ($lock === null): ?>
      <a href="/bedrijf/oprichten" class="knop-zacht mt-auto w-full">Een bedrijf oprichten</a>
<?php else: ?>
      <p class="knop-slot mt-auto w-full"><?= icon('lock', 'size-4') ?><?= e(rtrim($lock, '.')) ?></p>
<?php endif ?>
    </div>
  </section>
</div>
<?php if ($applications !== []): ?>
<section class="kaart mt-4 overflow-hidden">
  <h2 class="kop kaart-kop">Jouw <b>sollicitaties</b></h2>
  <ul>
<?php foreach ($applications as $app): ?>
    <li class="rij grid gap-2 sm:grid-cols-[1fr_auto] sm:items-center">
      <span><a href="/bedrijf/<?= (int) $app['id'] ?>" class="font-semibold text-white hover:underline"><?= e($app['name']) ?></a><span class="block text-sm text-ash">Verstuurd op <?= day($app['created_at']) ?></span></span>
      <form method="post" action="/bedrijf/<?= (int) $app['id'] ?>/intrekken"><?= csrf_field() ?><button class="knop-zacht w-full">Intrekken</button></form>
    </li>
<?php endforeach ?>
  </ul>
</section>
<?php endif ?>
<?php if ($player->companyPoints > 0): ?>
<p class="mt-4 text-ash">Je hebt nog <?= num($player->companyPoints) ?> bedrijfspunten. Inwisselen kan zodra je weer in een bedrijf werkt.</p>
<?php endif ?>
