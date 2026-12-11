<?php

/**
 * Reisbureau: kies een stad en hoe je reist.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var array        $here
 * @var list<array>  $cities
 */

use App\Game\Travel;

?>
<?= partial('partials/page-head', [
    'title' => 'Reisbureau',
    'intro' => 'In elke stad vind je andere winkels en andere spelers. Onderweg kan je weinig doen, dus kies: snel en duur, of traag en goedkoop.',
    'image' => 'vliegveld',
    'tiles' => [['Je bent in', $here['name'], 'map'], ['Op zak', cash($player->cash), 'wallet']],
]) ?>
<div class="grid gap-4 md:grid-cols-2">
<?php foreach ($cities as $city): $open = $player->level >= $city['level']; ?>
  <section class="kaart flex flex-col overflow-hidden">
    <h2 class="kaart-kop"><?= e($city['name']) ?></h2>
    <div class="flex flex-1 flex-col p-4">
      <p class="text-bone/85"><?= e($city['description']) ?></p>
      <p class="mt-1 mb-4 text-sm text-ash"><?= match ($city['people']) { 0 => 'Er is nu niemand', 1 => 'Er is nu 1 speler', default => 'Er zijn nu ' . num($city['people']) . ' spelers' } ?></p>
<?php if (!$open): ?>
      <p class="knop-slot mt-auto w-full"><?= icon('lock', 'size-4') ?>Vanaf level <?= $city['level'] ?></p>
<?php else: ?>
      <form method="post" action="/reisbureau/<?= $city['id'] ?>" class="mt-auto grid gap-2">
        <?= csrf_field() ?>
<?php foreach (Travel::WAYS as $way => [$label, $icon, $how]): $price = Travel::price($way); ?>
<?php if ($player->cash >= $price): ?>
        <button name="way" value="<?= $way ?>" class="knop-zacht grid w-full grid-cols-[1fr_3.5rem_4rem] gap-1 px-3 text-left sm:px-5" <?= $price > 10000 ? 'data-confirm="Reis je ' . $how . ' naar ' . e($city['name']) . ' voor ' . cash($price) . '?"' : '' ?>>
          <span class="flex items-center gap-2"><?= icon($icon, 'size-4') ?><?= $label ?></span>
          <span class="tabular-nums"><?= Travel::minutes($here, $city, $way) ?> min</span>
          <span class="text-right tabular-nums"><?= cash($price) ?></span>
        </button>
<?php else: ?>
        <p class="knop-slot w-full justify-between px-3 text-left sm:px-5"><span class="flex items-center gap-2"><?= icon('lock', 'size-4') ?><?= $label ?></span><span class="tabular-nums">Nog <?= cash($price - $player->cash) ?> nodig</span></p>
<?php endif ?>
<?php endforeach ?>
      </form>
<?php endif ?>
    </div>
  </section>
<?php endforeach ?>
</div>
