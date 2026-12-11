<?php

/**
 * Kaart van een voorwerp dat te koop is, met aantal en knop.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

/**
 * @var App\Game\Item           $item
 * @var App\Game\Player         $player
 * @var int                     $price prijs per stuk
 * @var string                  $action pad van het formulier
 * @var int                     $max hoogste aantal
 * @var string|null             $locked reden waarom kopen nu niet kan
 * @var string|null             $extra
 * @var array{int, string}|null $compare
 */

use App\Game\Trade;

$reason = $locked ?? Trade::short($player, $price);
?>
<li class="kaart flex flex-col p-4">
  <?= partial('pages/voorwerpen/deel-voorwerp', ['item' => $item, 'compare' => $compare ?? null, 'extra' => $extra ?? '']) ?>
  <p class="mt-2 text-sm text-bone/85"><?= e($item->description) ?></p>
  <p class="mt-auto pt-3 text-lg font-bold text-money tabular-nums"><?= cash($price) ?></p>
<?php if ($reason !== null): ?>
  <p class="knop-slot mt-2 w-full"><?= icon('lock', 'size-4') ?><?= e($reason) ?></p>
<?php else: ?>
  <form method="post" action="<?= e($action) ?>" class="mt-2 flex gap-2" data-prijs="<?= $price ?>" data-grens="10000" data-vraag="Koop je {aantal} x <?= e($item->name) ?> voor {totaal}?">
    <?= csrf_field() ?>
    <input type="hidden" name="item" value="<?= $item->id ?>">
<?php if ($max > 1): ?>
    <input class="veld !w-20" name="quantity" type="number" inputmode="numeric" min="1" max="<?= $max ?>" value="1" aria-label="Aantal <?= e($item->name) ?>">
<?php else: ?>
    <input type="hidden" name="quantity" value="1">
<?php endif ?>
    <button class="knop min-w-0 flex-1">Kopen</button>
  </form>
<?php endif ?>
</li>
