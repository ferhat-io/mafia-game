<?php

/**
 * Een winkel in de stad.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

use App\Game\{Gear, Shop};

$image = ['sword' => 'wapens', 'crosshair' => 'wapens', 'zap' => 'wapens', 'gem' => 'stralen', 'shield' => 'knuppelman', 'cross' => 'ziekenhuis', 'sandwich' => 'stad'][$shop->icon] ?? 'stad';
$neighbours = array_filter(Shop::all(), static fn (Shop $s): bool => $s->cityId === $shop->cityId);
?>
<?= partial('partials/tabs', ['tabs' => [['Alle winkels', '/winkels'], ...array_map(static fn (Shop $s): array => [$s->name, "/winkel/{$s->id}"], array_values($neighbours))]]) ?>
<?= partial('partials/page-head', [
    'title' => $shop->name,
    'intro' => $shop->description,
    'image' => $image,
    'tiles' => [['Stad', $shop->city], ['Te koop', num(count($items)), 'package']],
]) ?>

<?php if ($locked !== null): ?>
<p class="kaart mb-4 flex items-start gap-2.5 p-4 text-bone/85"><?= icon('lock', 'mt-0.5 size-5 text-gold') ?><span>Je kan hier nu alleen rondkijken. <?= e($locked) ?>. <?php if ($player->level >= $shop->cityLevel && $player->cityId !== $shop->cityId): ?><a href="/reisbureau" class="text-gold underline">Naar het reisbureau</a><?php endif ?></span></p>
<?php endif ?>
<?php if ($items === []): ?>
<?= partial('partials/empty', ['icon' => 'store', 'text' => 'De rekken zijn leeg. Kijk in een andere winkel.', 'href' => '/winkels', 'label' => 'Alle winkels']) ?>
<?php endif ?>
<ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
<?php foreach ($items as $item): ?>
  <?= partial('pages/voorwerpen/deel-koopkaart', [
      'item' => $item,
      'player' => $player,
      'price' => $item->buyPrice,
      'action' => "/winkel/{$shop->id}",
      'max' => (int) config('voorwerpen.max_quantity'),
      'locked' => $locked,
      'compare' => Gear::compare($item, $worn),
      'extra' => isset($owned[$item->id]) ? 'je hebt er ' . num($owned[$item->id]) : '',
  ]) ?>
<?php endforeach ?>
</ul>
<script type="module" src="<?= asset('js/voorwerpen.js') ?>"></script>
