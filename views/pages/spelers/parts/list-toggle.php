<?php

/**
 * Knop op een profiel om een speler op een lijst te zetten of eraf te halen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var string $name  naam van de andere speler
 * @var string $kind  contact, friend, blocked of muted
 * @var bool   $on    staat al op de lijst
 * @var string $icon
 * @var string $label
 * @var string $title wat de knop doet
 */

?>
<form method="post" action="/contacten/<?= $on ? 'verwijderen' : 'toevoegen' ?>" class="grid">
  <?= csrf_field() ?>
  <input type="hidden" name="lijst" value="<?= e($kind) ?>">
  <input type="hidden" name="naam" value="<?= e($name) ?>">
  <input type="hidden" name="terug" value="profiel">
  <button class="knop-zacht flex-col gap-1.5 px-2 py-3 text-sm whitespace-normal" aria-pressed="<?= $on ? 'true' : 'false' ?>" title="<?= e($title) ?>"><?= icon($icon, $on ? 'size-5 text-gold' : 'size-5 text-ash') ?><span><?= e($label) ?></span></button>
</form>
