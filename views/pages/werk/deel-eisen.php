<?php

/**
 * Eisen van een rang, met een balk per eigenschap.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\JobRank $rank
 * @var App\Game\Player  $player
 */

use App\Game\Gains;

?>
<ul class="grid gap-3">
<?php foreach (array_filter($rank->needs) as $stat => $need): $has = $player->$stat; $ok = $has >= $need; ?>
  <li>
    <div class="mb-1 flex items-center justify-between gap-2 text-sm">
      <span class="flex items-center gap-1.5"><?= icon($ok ? 'circle-check' : 'lock', $ok ? 'size-4 text-money' : 'size-4 text-ash') ?><?= ucfirst(Gains::label($stat)) ?></span>
      <span class="tabular-nums"><b><?= num(floor($has)) ?></b> <span class="text-ash">van <?= num($need) ?></span></span>
    </div>
    <div class="blokjes h-2 bg-white/10"><i class="block h-full <?= $ok ? 'bg-money' : 'bg-blood-500' ?>" style="width:<?= min(100, floor($has / $need * 100)) ?>%"></i></div>
  </li>
<?php endforeach ?>
</ul>
