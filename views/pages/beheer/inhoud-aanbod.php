<?php

/**
 * Wat een winkel verkoopt.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var array|null $row
 */

use App\Core\Db;
use App\Game\Admin\Catalog;

$kept = old('kept') === '1';
$stock = $row === null ? [] : array_map(intval(...), array_column(Db::all('SELECT item_id FROM shop_items WHERE shop_id = ?', [(int) $row['id']]), 'item_id'));
$prices = array_column(Db::all('SELECT id, IF(is_buyable, buy_price, NULL) AS price FROM items'), 'price', 'id');
?>
<fieldset class="min-w-0 sm:col-span-full">
  <legend class="mb-1 font-serif text-lg text-gold">Wat de winkel verkoopt</legend>
<?php foreach (Catalog::itemsByType() as $type => $list): ?>
  <p class="mt-3 mb-1 font-semibold text-ash"><?= e($type) ?></p>
  <div class="grid gap-x-4 sm:grid-cols-2">
<?php foreach ($list as $id => $name): $on = $kept ? old("stock_{$id}") === '1' : in_array($id, $stock, true); ?>
    <label class="flex min-h-11 items-center gap-3"><input type="checkbox" name="stock_<?= $id ?>" value="1" class="size-5 shrink-0 scheme-dark accent-blood-500" <?= $on ? 'checked' : '' ?>><span class="min-w-0"><?= e($name) ?> <span class="text-sm text-ash"><?= $prices[$id] === null ? 'niet te koop' : cash($prices[$id]) ?></span></span></label>
<?php endforeach ?>
  </div>
<?php endforeach ?>
</fieldset>
