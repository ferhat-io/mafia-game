<?php

/**
 * Vastgoed: het huis van de speler en alles wat beter is.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\House       $current
 * @var App\Game\House       $first
 * @var list<App\Game\House> $better
 */

$chance = $current->chance($player);
$home = $current->id === $first->id;
?>
<?= partial('partials/page-head', [
    'title' => 'Vastgoed',
    'intro' => 'Hoe beter je woont, hoe meer wil je kan hebben. Met meer wil lukken je misdaden vaker en train je sneller.',
    'image' => 'vastgoed',
    'tiles' => [['Hoogste wil', num($current->willMax), 'brain'], ['Slaagkans', $chance . '%', 'skull']],
]) ?>
<section class="kaart mb-4 overflow-hidden">
  <h2 class="kop kaart-kop">Je woont in: <b><?= e($current->name) ?></b></h2>
<?php if ($home): ?>
  <p class="p-4 text-bone/90">Het lekt, het tocht en het is niet van jou. Koop iets beters en je merkt het verschil meteen.</p>
<?php else: ?>
  <div class="grid gap-4 p-4 md:grid-cols-[1fr_auto] md:items-center">
    <p class="text-bone/90">Koop je iets beters, dan ruil je dit in voor <?= cash($current->resale()) ?>. Verkoop je gewoon, dan slaap je weer in het <?= e(lcfirst($first->name)) ?> en zakt je hoogste wil naar <?= num($first->willMax) ?>.</p>
    <form method="post" action="/vastgoed/verkopen" data-confirm="Verkoop je je huis (<?= e($current->name) ?>) voor <?= cash($current->resale()) ?>? Je hoogste wil zakt van <?= num($current->willMax) ?> naar <?= num($first->willMax) ?>."><?= csrf_field() ?><input type="hidden" name="house" value="<?= $current->id ?>"><button class="knop-zacht w-full">Verkopen voor <?= cash($current->resale()) ?></button></form>
  </div>
<?php endif ?>
</section>
<?php if ($better === []): ?>
<?= partial('partials/empty', ['icon' => 'crown', 'text' => 'Beter wonen dan jij kan niemand. Je hebt het beste huis van de stad.']) ?>
<?php else: ?>
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
<?php foreach ($better as $house): $cost = $house->cost($current); $photo = $house->photo(); ?>
  <section class="kaart flex flex-col overflow-hidden">
    <div class="relative flex h-24 flex-col justify-center border-b border-coal-700 bg-black px-4">
<?php if ($photo !== null): ?>
      <img src="<?= e($photo) ?>" alt="" loading="lazy" class="kopbeeld max-sm:opacity-70">
<?php endif ?>
      <h2 class="relative text-xl font-semibold"><?= e($house->name) ?></h2>
      <p class="relative font-bold tabular-nums"><?= cash($cost) ?><?= $home ? '' : ' <span class="text-sm font-normal text-bone/85">na inruil</span>' ?></p>
    </div>
    <div class="flex flex-1 flex-col p-4">
      <dl class="grid grid-cols-2 gap-2">
        <div class="tegel"><dd class="font-bold tabular-nums"><?= num($house->willMax) ?></dd><dt class="text-sm text-ash">Hoogste wil</dt></div>
        <div class="tegel"><dd class="font-bold tabular-nums"><?= $house->chance($player) ?>%</dd><dt class="text-sm text-ash">Slaagkans</dt></div>
      </dl>
      <p class="mt-3 mb-4 text-bone/85">Nu is dat <?= num($current->willMax) ?> en <?= $chance ?>%. In de sportschool win je <b class="text-white"><?= num($house->gymBonus($current)) ?>%</b> meer.</p>
      <div class="mt-auto">
<?php if ($player->cash >= $cost): ?>
        <form method="post" action="/vastgoed/<?= $house->id ?>" data-confirm="Koop je dit huis (<?= e($house->name) ?>) voor <?= cash($cost) ?>?"><?= csrf_field() ?><button class="knop w-full">Kopen</button></form>
<?php else: ?>
        <p class="knop-slot w-full"><?= icon('lock', 'size-4') ?>Nog <?= cash($cost - $player->cash) ?> nodig</p>
<?php endif ?>
      </div>
    </div>
  </section>
<?php endforeach ?>
</div>
<?php endif ?>
