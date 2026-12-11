<?php

/**
 * Kop van een pagina: titel, uitleg, beeld en tegels met cijfers.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

/**
 * @var string      $title
 * @var string|null $intro
 * @var string|null $image beeld uit assets/img, rechts in de kop
 * @var list<array{0: string, 1: string, 2?: string}>|null $tiles label, waarde, icoon
 */
?>
<section class="kaart-rood relative mb-5 overflow-hidden">
<?php if (!empty($image)): ?>
  <img src="<?= img($image) ?>" alt="" class="kopbeeld">
<?php endif ?>
  <div class="relative p-5">
    <h1 class="text-2xl font-semibold sm:text-3xl"><?= e($title) ?></h1>
<?php if (!empty($intro)): ?>
    <p class="mt-1 max-w-xl text-bone/90"><?= e($intro) ?></p>
<?php endif ?>
<?php if (!empty($tiles)): ?>
    <dl class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-[repeat(auto-fit,minmax(8.5rem,1fr))]">
<?php foreach ($tiles as $tile): ?>
      <div class="rounded-ui bg-black/55 px-3 py-2"><dd class="flex items-center gap-2 text-lg font-bold tabular-nums"><?= isset($tile[2]) ? icon($tile[2], 'size-4 text-blood-400') : '' ?><?= e($tile[1]) ?></dd><dt class="text-sm text-ash"><?= e($tile[0]) ?></dt></div>
<?php endforeach ?>
    </dl>
<?php endif ?>
  </div>
</section>
