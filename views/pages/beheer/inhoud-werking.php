<?php

/**
 * Wat een voorwerp met de speler doet.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var array|null $row
 */

use App\Core\Db;
use App\Game\Admin\Catalog;

$kept = old('kept') === '1';
$effects = $row === null ? [] : Db::all('SELECT stat, amount, unit FROM item_effects WHERE item_id = ? ORDER BY id', [(int) $row['id']]);
?>
<fieldset class="min-w-0 sm:col-span-full">
  <legend class="mb-1 font-serif text-lg text-gold">Wat het doet als iemand het gebruikt</legend>
  <p class="mb-3 text-sm text-ash">Laat leeg wat je niet nodig hebt. Een voorwerp dat iets doet, verdwijnt na gebruik. Procent telt op het hoogste dat de speler kan hebben.</p>
  <div class="grid gap-4 xl:grid-cols-2">
<?php for ($i = 0; $i < Catalog::EFFECTS; $i++):
    $stat = $kept ? old("effect_{$i}_stat") : ($effects[$i]['stat'] ?? '');
    $amount = $kept ? old("effect_{$i}_amount") : (isset($effects[$i]) ? num($effects[$i]['amount']) : '');
    $unit = $kept ? old("effect_{$i}_unit") : ($effects[$i]['unit'] ?? 'fixed'); ?>
    <div class="grid grid-cols-2 gap-2 sm:grid-cols-[minmax(0,1fr)_6rem_8rem]">
      <select class="veld max-sm:col-span-2" name="effect_<?= $i ?>_stat" aria-label="Eigenschap <?= $i + 1 ?>">
        <option value="">Niets</option>
<?php foreach (Catalog::STATS as $key => $label): ?>
        <option value="<?= $key ?>" <?= $key === $stat ? 'selected' : '' ?>><?= $label ?></option>
<?php endforeach ?>
      </select>
      <input class="veld" name="effect_<?= $i ?>_amount" aria-label="Hoeveel <?= $i + 1 ?>" inputmode="numeric" value="<?= e($amount) ?>" placeholder="0">
      <select class="veld" name="effect_<?= $i ?>_unit" aria-label="Eenheid <?= $i + 1 ?>"><option value="fixed">punten</option><option value="percent" <?= $unit === 'percent' ? 'selected' : '' ?>>procent</option></select>
    </div>
<?php endfor ?>
  </div>
</fieldset>
