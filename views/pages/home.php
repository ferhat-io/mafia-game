<?php

/**
 * Overzicht met de volgende stap voorop.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

$best = max(1, ...array_column($skills, 3));
?>
<div class="grid gap-5 md:grid-cols-5">
  <section class="kaart-rood flex flex-col p-5 md:col-span-3">
    <h1 class="text-lg text-gold">Jouw volgende zet</h1>
<?php if ($player->blocked !== null): ?>
    <p class="mt-3 text-bone/85"><?= e($player->blocked['text']) ?>. Nog <b class="text-white"><?= countdown($player->blocked['seconds']) ?></b>.</p>
    <a href="/postvak" class="knop-zacht mt-auto w-full"><?= icon('mail') ?> Lees je post</a>
<?php elseif ($bestCrime !== null): $chance = $bestCrime->chance($player); ?>
    <div class="mt-3 flex items-center gap-5">
      <div class="ring-kans size-24 sm:size-28" style="--p:<?= $chance ?>"><span><b class="text-2xl leading-none tabular-nums"><?= $chance ?>%</b></span></div>
      <div class="min-w-0">
        <h2 class="text-2xl font-semibold sm:text-3xl"><?= e($bestCrime->name) ?></h2>
        <p class="mt-1 font-bold text-money"><?= e($bestCrime->reward()) ?></p>
      </div>
    </div>
    <p class="mt-3 text-bone/85"><?= e($bestCrime->description) ?></p>
    <form method="post" action="/misdaden/<?= $bestCrime->id ?>" class="mt-auto pt-4"><?= csrf_field() ?><button class="knop w-full"><?= icon('flame') ?> Plegen voor <?= $bestCrime->brave ?> lef</button></form>
<?php else: ?>
    <p class="mt-3 text-bone/85">Je lef is op. Over <b class="text-white"><?= countdown($player->regenSeconds) ?></b> krijg je nieuw lef.</p>
    <a href="/sportschool" class="knop mt-auto w-full"><?= icon('dumbbell') ?> Ga intussen trainen</a>
<?php endif ?>
  </section>
  <nav class="grid grid-cols-2 gap-3 md:col-span-2" aria-label="Snelle acties">
<?php foreach ([
    ['Misdaden', 'skull', '/misdaden', $openCrimes . ' mogelijk'],
    ['Trainen', 'dumbbell', '/sportschool', $player->energy . ' energie'],
    ['Baan', 'briefcase', '/baan', $player->jobRankId === null ? 'Geen baan' : 'Aan het werk'],
    ['Bende', 'users', '/bende', $player->gangId === null ? 'Geen bende' : 'Lid'],
    ['Bank', 'landmark', '/bank', $player->bank === null ? 'Geen rekening' : cash($player->bank)],
    ['Woning', 'key-round', '/vastgoed', $player->house],
] as [$label, $icon, $href, $info]): ?>
    <a href="<?= $href ?>" class="kaart p-4 transition hover:border-blood-500"><?= icon($icon, 'size-6 text-blood-400') ?><b class="mt-2 block"><?= $label ?></b><span class="text-sm text-ash"><?= e($info) ?></span></a>
<?php endforeach ?>
  </nav>
</div>

<div class="mt-5 grid gap-5 md:grid-cols-2">
  <section class="kaart p-5">
    <h2 class="kop text-xl">Jouw <b>kracht</b></h2>
    <dl class="mt-4 grid gap-3.5">
<?php foreach ($skills as [$label, $icon, , $value, $rank]): ?>
      <div>
        <div class="mb-1 flex items-baseline justify-between gap-2"><dt><?= $label ?> <span class="text-sm text-ash">plaats <?= $rank ?></span></dt><dd class="font-bold tabular-nums"><?= num($value) ?></dd></div>
        <div class="blokjes h-2 bg-white/10"><i class="block h-full bg-blood-500" style="width:<?= round($value / $best * 100) ?>%"></i></div>
      </div>
<?php endforeach ?>
    </dl>
  </section>
  <section class="kaart flex flex-col p-5">
    <h2 class="kop text-xl">Jouw <b>dossier</b></h2>
    <dl class="mt-4 grid grid-cols-2 gap-3">
<?php foreach (['Klussen' => num($record['total']), 'Gelukt' => num($record['won']), 'Verdiend' => cash($record['cash']), 'Dagen in de stad' => num($player->days)] as $label => $value): ?>
      <div class="tegel"><dd class="text-lg font-bold tabular-nums"><?= $value ?></dd><dt class="text-sm text-ash"><?= $label ?></dt></div>
<?php endforeach ?>
    </dl>
    <ul class="mt-4 grid gap-2">
<?php foreach ($events as $event): ?>
      <li class="flex items-start gap-2.5 text-ash"><?= icon($event['icon'], 'mt-1 size-4 text-gold') ?><span><?= e($event['message']) ?></span></li>
<?php endforeach ?>
    </ul>
  </section>
</div>
