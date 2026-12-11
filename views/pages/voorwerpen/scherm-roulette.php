<?php

/**
 * Het roulettewiel met de uitslag.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

/** @var array|null $last vorige beurt */

use App\Game\Casino\Roulette;

$count = count(Roulette::POCKETS);
$step = 360 / $count;
$fill = ['rood' => '#a61818', 'zwart' => '#141414', 'groen' => '#1f7a45'];
$number = $last['number'] ?? null;
$spun = $number !== null;
$won = $last['won'] ?? 0;
$angle = -(int) array_search($number ?? 0, Roulette::POCKETS, true) * $step;
$at = static fn (float $deg, float $r): string => round(110 + $r * sin(deg2rad($deg)), 2) . ' ' . round(110 - $r * cos(deg2rad($deg)), 2);
?>
<div data-wacht="<?= $spun ? 3500 : 0 ?>" style="--wacht:<?= $spun ? '3.3s' : '0s' ?>">
  <div class="relative mx-auto size-64 rounded-full sm:size-72 lg:size-80 <?= $won > 0 ? 'winst' : '' ?>">
    <svg viewBox="0 0 220 220" class="size-full" aria-hidden="true">
      <circle cx="110" cy="110" r="109" fill="#2b0505" stroke="#e2b24c" stroke-width="2"/>
      <g class="wiel <?= $spun ? '' : 'wiel-stil' ?>" style="--hoek:<?= round($angle, 2) ?>deg">
        <circle cx="110" cy="110" r="104" fill="#0c0c0c"/>
<?php foreach (Roulette::POCKETS as $i => $pocket): $mid = $i * $step; ?>
        <path d="M<?= $at($mid - $step / 2, 103) ?>A103 103 0 0 1 <?= $at($mid + $step / 2, 103) ?>L<?= $at($mid + $step / 2, 68) ?>A68 68 0 0 0 <?= $at($mid - $step / 2, 68) ?>Z" fill="<?= $fill[Roulette::color($pocket)] ?>" stroke="#e2b24c" stroke-opacity=".35" stroke-width=".6"/>
        <text transform="rotate(<?= round($mid, 2) ?> 110 110)" x="110" y="20" text-anchor="middle" font-size="10" font-weight="700" fill="#fff"><?= $pocket ?></text>
<?php endforeach ?>
      </g>
      <path d="M103 0h14l-7 15z" fill="#e2b24c"/>
    </svg>
    <span class="absolute inset-0 m-auto grid size-28 place-items-center rounded-full border-2 border-gold/50 bg-coal-900 text-center sm:size-32">
<?php if ($spun): ?>
      <span class="uitslag grid size-20 place-items-center rounded-full font-serif text-4xl font-semibold text-white" style="background:<?= $fill[Roulette::color($number)] ?>"><?= $number ?></span>
<?php else: ?>
      <span class="text-ash"><?= icon('dices', 'size-10') ?></span>
<?php endif ?>
    </span>
  </div>
  <p class="uitslag mt-4 flex min-h-14 items-center justify-center text-center text-xl font-semibold <?= $won > 0 ? 'text-gold' : 'text-bone' ?>" role="status" aria-live="polite"><?= e(ucfirst($last['text'] ?? 'Kies een vak en zet in.')) ?></p>
</div>
