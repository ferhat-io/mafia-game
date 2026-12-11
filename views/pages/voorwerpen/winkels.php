<?php

/**
 * Winkels in deze stad, en wat er in de andere steden te koop is.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

use App\Game\Gear;

$count = array_sum(array_map(static fn ($shop): int => count($stock[$shop->id] ?? []), $here));
?>
<?= partial('partials/page-head', [
    'title' => 'Winkels in ' . $player->city,
    'intro' => 'Koop wapens, bescherming, eten en verzorging. Elke stad verkoopt iets anders.',
    'image' => 'wapens',
    'tiles' => [['Winkels hier', num(count($here)), 'store'], ['Verschillende voorwerpen', num($count), 'package']],
]) ?>

<?php if ($here === []): ?>
<?= partial('partials/empty', ['icon' => 'store', 'text' => 'In deze stad zijn geen winkels. Reis naar een andere stad of kijk op de marktplaats.', 'href' => '/marktplaats', 'label' => 'Naar de marktplaats']) ?>
<?php endif ?>
<ul class="grid gap-4 sm:grid-cols-2">
<?php foreach ($here as $shop): $items = $stock[$shop->id] ?? [];
    $better = count(array_filter($items, static fn ($i): bool => (Gear::compare($i, $worn)[0] ?? 0) > 0));
    $names = implode(', ', array_map(static fn ($i): string => $i->name, $items)); ?>
  <li class="kaart flex flex-col p-5">
    <div class="flex items-center gap-3"><?= icon($shop->icon, 'size-7 text-blood-400') ?><h2 class="min-w-0 text-xl font-semibold"><?= e($shop->name) ?></h2></div>
    <p class="mt-2 text-bone/85"><?= e($shop->description) ?></p>
    <p class="mt-2 text-sm text-ash"><?= e($names) ?></p>
<?php if ($better > 0): ?>
    <p class="mt-2 flex items-start gap-1.5 text-sm text-money"><?= icon('trending-up', 'mt-0.5 size-4') ?><?= $better === 1 ? '1 voorwerp is' : "{$better} voorwerpen zijn" ?> sterker dan wat je draagt</p>
<?php endif ?>
    <div class="mt-auto pt-4"><a href="/winkel/<?= $shop->id ?>" class="knop w-full">Binnengaan</a></div>
  </li>
<?php endforeach ?>
</ul>

<section class="kaart mt-5 overflow-hidden">
  <h2 class="kop kaart-kop">In andere <b>steden</b></h2>
  <ul>
<?php foreach ($elsewhere as $city => $shops): $level = $shops[0]->cityLevel; $open = $player->level >= $level; ?>
    <li class="rij grid gap-2 sm:grid-cols-[10rem_minmax(0,1fr)]">
      <div>
        <p class="font-semibold"><?= e($city) ?></p>
        <p class="flex items-center gap-1.5 text-sm <?= $open ? 'text-money' : 'text-ash' ?>"><?= $open ? icon('plane', 'size-3.5') . 'Je mag erheen' : icon('lock', 'size-3.5') . 'Vanaf level ' . $level ?></p>
      </div>
      <p class="flex flex-wrap gap-x-4"><?php foreach ($shops as $shop): ?><a href="/winkel/<?= $shop->id ?>" class="inline-flex min-h-11 items-center gap-1.5 hover:underline"><?= icon($shop->icon, 'size-4 text-blood-400') ?><?= e($shop->name) ?></a><?php endforeach ?></p>
    </li>
<?php endforeach ?>
  </ul>
</section>
