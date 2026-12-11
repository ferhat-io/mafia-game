<?php

/**
 * Opleidingen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var list<App\Game\School> $courses
 * @var App\Game\School|null  $current
 * @var list<int>             $completed
 */

use App\Game\{Gains, School};

$seconds = $current === null ? 0 : max(0, strtotime($player->courseUntil) - time());
$order = static fn (School $c): int => in_array($c->id, $completed, true) ? 1 : 0;
usort($courses, static fn (School $a, School $b): int => [$order($a), $a->price] <=> [$order($b), $b->price]);
?>
<?= partial('partials/page-head', [
    'title' => 'School',
    'intro' => 'Betaal het inschrijfgeld en wacht tot je klaar bent. Intussen speel je gewoon verder. Elke opleiding volg je maar een keer.',
    'image' => 'krant',
    'tiles' => [['Jouw IQ', num(floor($player->iq)), 'brain'], ['Diploma\'s', count($completed) . ' van ' . count($courses), 'graduation-cap']],
]) ?>
<?php if ($current !== null): ?>
<section class="kaart-rood mb-4 p-5">
  <h2 class="flex items-center gap-2.5 text-xl"><?= icon($current->icon, 'size-5 text-blood-400') ?><?= e($current->name) ?></h2>
  <p class="mt-1 text-bone/90">Je bent klaar op <?= day($player->courseUntil) ?> en wint dan <?= Gains::text($current->gains) ?>.</p>
  <div class="blokjes mt-3 h-2.5 bg-white/12"><i class="block h-full bg-gold" style="width:<?= round(100 - $seconds / ($current->days * 86400) * 100) ?>%"></i></div>
</section>
<?php endif ?>
<div class="grid gap-4 md:grid-cols-2">
<?php foreach ($courses as $course): if ($current?->id === $course->id) { continue; } $done = in_array($course->id, $completed, true); ?>
  <section class="kaart flex flex-col overflow-hidden">
    <h2 class="kaart-kop flex items-center gap-2.5"><?= icon($course->icon, 'size-5 text-blood-400') ?><?= e($course->name) ?></h2>
    <div class="flex flex-1 flex-col p-4">
      <p class="text-bone/85"><?= e($course->description) ?></p>
      <dl class="mt-3 mb-4 grid grid-cols-2 gap-2">
        <div class="tegel"><dd class="font-bold tabular-nums"><?= cash($course->price) ?></dd><dt class="text-sm text-ash">Inschrijfgeld</dt></div>
        <div class="tegel"><dd class="font-bold"><?= e($course->duration()) ?></dd><dt class="text-sm text-ash">Duur</dt></div>
        <div class="tegel col-span-2"><dd class="font-bold text-money"><?= e(Gains::text($course->gains)) ?></dd><dt class="text-sm text-ash">Wat je wint</dt></div>
      </dl>
      <div class="mt-auto">
<?php if ($done): ?>
        <p class="knop-slot w-full"><?= icon('circle-check', 'size-4 text-money') ?>Je hebt dit diploma</p>
<?php elseif ($current !== null): ?>
        <p class="knop-slot w-full"><?= icon('lock', 'size-4') ?>Eerst je andere opleiding</p>
<?php elseif ($player->cash < $course->price): ?>
        <p class="knop-slot w-full"><?= icon('lock', 'size-4') ?>Nog <?= cash($course->price - $player->cash) ?> nodig</p>
<?php else: ?>
        <form method="post" action="/school/<?= $course->id ?>" <?= $course->price > 10000 ? 'data-confirm="Begin je aan ' . e($course->name) . ' voor ' . cash($course->price) . '? Het duurt ' . $course->duration() . '."' : '' ?>><?= csrf_field() ?><button class="knop w-full">Begin de opleiding</button></form>
<?php endif ?>
      </div>
    </div>
  </section>
<?php endforeach ?>
</div>
