<?php

/**
 * Keuze van het uithangbord van een spelerswinkel.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

/** @var string $picked gekozen beeld */
?>
<fieldset>
  <legend class="veld-label">Uithangbord</legend>
  <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
<?php foreach (config('voorwerpen.player_shop.signs') as $sign => $label): ?>
    <label class="noir flex min-h-20 cursor-pointer items-end rounded-ui border border-white/10 p-2 text-sm font-semibold has-checked:border-gold has-checked:ring-2 has-checked:ring-gold has-focus-visible:border-white">
      <input type="radio" name="sign" value="<?= e($sign) ?>" class="sr-only" required<?= $sign === $picked ? ' checked' : '' ?>>
      <img src="<?= img($sign) ?>" alt="" class="object-top"><?= e($label) ?>
    </label>
<?php endforeach ?>
  </div>
</fieldset>
