<?php

/**
 * De winkel van een speler.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

use App\Game\Gear;

$worn = Gear::worn($player);
$mine = (int) $shop['user_id'] === $player->id;
?>
<?= partial('partials/page-head', [
    'title' => $shop['name'],
    'intro' => $shop['description'],
    'image' => $shop['sign'],
    'tiles' => [['Te koop', num(array_sum(array_column($stock, 'quantity'))), 'package'], ['Al verkocht', num($shop['sold']), 'shopping-bag']],
]) ?>
<div class="mb-5 flex flex-wrap gap-2">
  <a href="/spelerswinkels" class="knop-zacht"><?= icon('chevron-left', 'size-4') ?>Alle winkels</a>
<?php if ($mine): ?>
  <a href="/mijn-winkel" class="knop">Mijn winkel beheren</a>
<?php else: ?>
  <a href="<?= e(profile_url($shop['owner'])) ?>" class="knop-zacht"><?= icon('user', 'size-4') ?><?= e($shop['owner']) ?></a>
<?php endif ?>
</div>
<?php if ($stock === []): ?>
<?= partial('partials/empty', ['icon' => 'shopping-bag', 'text' => 'Alles is verkocht. Kom later nog eens terug.', 'href' => '/spelerswinkels', 'label' => 'Andere winkels']) ?>
<?php endif ?>
<ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
<?php foreach ($stock as $row): ?>
  <?= partial('pages/voorwerpen/deel-koopkaart', [
      'item' => $row['item'],
      'player' => $player,
      'price' => $row['price'],
      'action' => "/spelerswinkel/{$shop['id']}",
      'max' => $row['quantity'],
      'locked' => $mine ? 'Dit is je eigen winkel' : null,
      'compare' => Gear::compare($row['item'], $worn),
      'extra' => $row['quantity'] > 1 ? 'nog ' . num($row['quantity']) . ' stuks' : 'het laatste stuk',
  ]) ?>
<?php endforeach ?>
</ul>
<script type="module" src="<?= asset('js/voorwerpen.js') ?>"></script>
