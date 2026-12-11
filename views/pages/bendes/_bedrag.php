<?php

/**
 * Velden voor geld en kristallen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var string   $id       begin van de veldnamen op deze pagina
 * @var int|null $cash     bedrag voor de knop "Alles"
 * @var int|null $crystals
 */

?>
<div class="grid grid-cols-2 gap-3">
<?php foreach (['cash' => ['Geld', $cash ?? null], 'crystals' => ['Kristallen', $crystals ?? null]] as $name => [$label, $all]): ?>
  <div class="grid content-start gap-2">
    <div>
      <label class="veld-label" for="<?= $id ?>-<?= $name ?>"><?= $label ?></label>
      <input class="veld" id="<?= $id ?>-<?= $name ?>" name="<?= $name ?>" inputmode="numeric" autocomplete="off" placeholder="0">
    </div>
<?php if ($all !== null): ?>
    <button type="button" class="knop-zacht px-2" data-fill="<?= $name ?>:<?= $all ?>">Alles</button>
<?php endif ?>
  </div>
<?php endforeach ?>
</div>
