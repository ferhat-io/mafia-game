<?php

/**
 * Uitslag van een poll als balken.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Poll $poll
 */

$best = $poll->best();
?>
<ul class="grid gap-3.5">
<?php foreach ($poll->options as $option): $mine = $option['id'] === $poll->mine; $wins = $best > 0 && $option['votes'] === $best; ?>
  <li>
    <div class="mb-1 flex items-baseline justify-between gap-3">
      <span class="min-w-0 break-words <?= $wins ? 'font-semibold text-white' : '' ?>"><?= e($option['label']) ?><?= $mine ? ' <span class="text-sm whitespace-nowrap text-gold">jouw stem</span>' : '' ?></span>
      <span class="text-sm whitespace-nowrap text-ash tabular-nums"><b class="text-bone"><?= $option['percent'] ?>%</b> (<?= num($option['votes']) ?>)</span>
    </div>
    <div class="blokjes h-2.5 bg-white/10"><i class="block h-full <?= $wins ? 'bg-gold' : 'bg-blood-500' ?>" style="width:<?= $option['percent'] ?>%"></i></div>
  </li>
<?php endforeach ?>
</ul>
