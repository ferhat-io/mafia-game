<?php

/**
 * Misdaden met een lijst links en het dossier van de gekozen klus rechts.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

$lock = $picked->locked($player);
$chance = $picked->chance($player);
?>
<h1 class="mb-4 text-3xl font-semibold">Misdaden</h1>
<div class="grid gap-5 md:grid-cols-[minmax(0,1fr)_minmax(300px,380px)]">
  <section class="kaart-rood h-max overflow-hidden md:sticky md:top-[calc(var(--kop)+5.75rem)] md:order-2" id="dossier">
    <div class="relative h-28 bg-black">
      <img src="<?= img('misdaad') ?>" alt="" class="size-full object-cover object-right">
      <p class="absolute bottom-3 left-5 flex items-center gap-2 rounded-ui bg-black/70 px-2.5 py-1 text-sm font-semibold"><?= icon($picked->icon, 'size-4 text-blood-400') ?><?= e($picked->group) ?></p>
    </div>
    <div class="p-5">
      <div class="flex items-center gap-4">
        <div class="ring-kans size-20" style="--p:<?= $chance ?>"><span><span><b class="block text-xl leading-none tabular-nums"><?= $chance ?>%</b><span class="text-xs text-ash">kans</span></span></span></div>
        <h2 class="min-w-0 text-2xl font-semibold"><?= e($picked->name) ?></h2>
      </div>
      <p class="mt-3 text-bone/85"><?= e($picked->description) ?></p>
      <dl class="mt-4 grid grid-cols-3 gap-2 text-center">
        <div class="tegel"><dd class="font-bold text-money"><?= e($picked->reward()) ?></dd><dt class="text-sm text-ash">Buit</dt></div>
        <div class="tegel"><dd class="font-bold"><?= num($picked->brave) ?></dd><dt class="text-sm text-ash">Lef</dt></div>
        <div class="tegel"><dd class="font-bold"><?= $picked->jailMinutes ?> min</dd><dt class="text-sm text-ash">Cel</dt></div>
      </dl>
<?php if ($lock === null): ?>
      <form method="post" action="/misdaden/<?= $picked->id ?>" class="mt-4"><?= csrf_field() ?><button class="knop w-full">Plegen</button></form>
<?php else: ?>
      <p class="knop-slot mt-4 w-full"><?= icon('lock', 'size-4') ?><?= e($lock) ?></p>
<?php endif ?>
    </div>
  </section>

  <div class="grid min-w-0 content-start gap-4">
<?php foreach ($groups as $group): ?>
    <section class="kaart overflow-hidden">
      <h2 class="flex items-center gap-2.5 border-b border-coal-700 px-4 py-2.5 text-lg"><?= icon($group['icon'], 'size-5 text-blood-400') ?><?= e($group['name']) ?></h2>
      <ul>
<?php foreach ($group['crimes'] as $crime): $shut = $crime->locked($player); $on = $crime->id === $picked->id; ?>
        <li class="border-b border-coal-700 last:border-0">
          <a href="/misdaden?c=<?= $crime->id ?>#dossier" <?= $on ? 'aria-current="true"' : '' ?> class="flex min-h-12 items-center gap-3 border-l-4 px-4 py-2 <?= $on ? 'border-blood-400 bg-blood-900' : 'border-transparent hover:bg-white/5' ?>">
            <span class="min-w-0 flex-1 <?= $shut ? 'text-ash' : 'font-semibold' ?>"><?= e($crime->name) ?><?= $shut !== null ? '<span class="flex items-center gap-1.5 text-sm">' . icon('lock', 'size-3.5') . e($shut) . '</span>' : '' ?></span>
            <span class="text-sm font-semibold tabular-nums <?= $shut ? 'text-ash' : 'text-money' ?>"><?= e($crime->reward()) ?></span>
            <span class="w-11 text-right text-sm text-ash tabular-nums"><?= $crime->chance($player) ?>%</span>
          </a>
        </li>
<?php endforeach ?>
      </ul>
    </section>
<?php endforeach ?>
  </div>
</div>
