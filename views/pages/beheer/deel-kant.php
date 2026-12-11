<?php

/**
 * Geven of afnemen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

$take = old('way') === 'take';
?>
<div class="grid grid-cols-2 gap-2" role="radiogroup" aria-label="Geven of afnemen">
<?php foreach (['give' => ['Geven', 'gift'], 'take' => ['Afnemen', 'hand-coins']] as $way => [$label, $icon]): ?>
  <label class="flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-ui border border-coal-600 bg-coal-800 px-3 font-semibold text-ash has-checked:border-blood-500 has-checked:bg-blood-700 has-checked:text-white has-focus-visible:outline-2 has-focus-visible:outline-gold"><input type="radio" name="way" value="<?= $way ?>" class="sr-only" <?= ($way === 'take') === $take ? 'checked' : '' ?>><?= icon($icon, 'size-4') ?><?= $label ?></label>
<?php endforeach ?>
</div>
