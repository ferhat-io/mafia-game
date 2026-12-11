<?php

/**
 * De dozen van vandaag en wat er in de laatste zat.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

/**
 * @var array|null      $last vorige beurt
 * @var App\Game\Player $player
 */

use App\Game\Casino\LuckyBox;
use App\Game\Trade;

$perDay = (int) config('casino.box.per_day');
$price = (int) config('casino.box.price');
$left = LuckyBox::left($player->id);
$opened = $perDay - $left;
$prize = $last['prize'] ?? null;
$found = ['cash' => 'banknote', 'crystals' => 'gem', 'item' => 'sparkles', 'thief' => 'venetian-mask', 'nothing' => 'package-open'];
$good = ($last['type'] ?? '') === 'good';
$short = Trade::short($player, $price);
?>
<div data-wacht="<?= $prize === null ? 0 : 1000 ?>" style="--wacht:<?= $prize === null ? '0s' : '.9s' ?>">
  <div class="mx-auto flex max-w-lg justify-center gap-2 sm:gap-3">
<?php for ($i = 1; $i <= $perDay; $i++): $open = $i <= $opened; $now = $prize !== null && $i === $opened; ?>
    <span class="grid aspect-square min-w-0 flex-1 place-items-center rounded-ui border <?= $now ? 'doos-open border-gold bg-blood-900 ' . ($good ? 'text-gold' : 'text-bone') : ($open ? 'border-white/10 bg-black/40 text-coal-600' : 'border-blood-500 bg-blood-800 text-gold') ?>">
      <?= $now ? icon($found[$prize], 'size-7 sm:size-10') : ($open ? icon('package-open', 'size-7 sm:size-10') : icon('gift', 'size-7 sm:size-10')) ?>
    </span>
<?php endfor ?>
  </div>
  <p class="uitslag mt-4 flex min-h-14 items-center justify-center text-center text-xl font-semibold <?= $good ? 'text-gold' : 'text-bone' ?>" role="status" aria-live="polite"><?= e($last['text'] ?? ($left === 0 ? 'Je dozen voor vandaag zijn op.' : '"Psst. Eentje proberen?"')) ?></p>
<?php if ($left === 0): ?>
  <p class="knop-slot w-full"><?= icon('lock', 'size-4') ?>Morgen krijg je <?= $perDay ?> nieuwe dozen</p>
<?php elseif ($short !== null): ?>
  <p class="knop-slot w-full"><?= icon('lock', 'size-4') ?><?= e($short) ?></p>
<?php else: ?>
  <form method="post" action="/casino/geluksdoos" data-casino><?= csrf_field() ?><button class="knop w-full !min-h-14 text-lg">Open een doos voor <?= cash($price) ?></button></form>
<?php endif ?>
</div>
