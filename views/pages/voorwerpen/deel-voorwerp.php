<?php

/**
 * Icoon, naam en kracht van een voorwerp in een lijst.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

/**
 * @var App\Game\Item           $item
 * @var int|null                $quantity
 * @var string|null             $extra tekst achter de kracht
 * @var array{int, string}|null $compare verschil met wat de speler draagt
 */
$line = implode(' · ', array_filter([$item->power(), $extra ?? '']));
?>
<div class="flex min-w-0 items-start gap-3">
  <span class="grid size-11 shrink-0 place-items-center rounded-ui bg-blood-900 text-blood-400"><?= icon($item->icon, 'size-6') ?></span>
  <div class="min-w-0">
    <p class="leading-snug"><a href="/voorwerp/<?= $item->id ?>" class="font-semibold text-white hover:underline"><?= e($item->name) ?></a><?= ($quantity ?? 1) > 1 ? ' <span class="font-semibold whitespace-nowrap text-gold">x ' . num($quantity) . '</span>' : '' ?></p>
<?php if ($line !== ''): ?>
    <p class="text-sm text-ash"><?= e($line) ?></p>
<?php endif ?>
<?php if (!empty($compare)): ?>
    <p class="flex items-start gap-1 text-sm <?= $compare[0] > 0 ? 'text-money' : 'text-ash' ?>"><?= $compare[0] > 0 ? icon('trending-up', 'mt-1 size-3.5') : '' ?><?= e(ucfirst($compare[1])) ?></p>
<?php endif ?>
  </div>
</div>
