<?php

/**
 * Veld voor een wachtwoord.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var string $id
 * @var string $name
 * @var string $label
 * @var bool   $new
 */

?>
<div>
  <label class="veld-label" for="<?= e($id) ?>"><?= e($label) ?></label>
  <input class="veld" id="<?= e($id) ?>" name="<?= e($name) ?>" type="password" required autocomplete="<?= $new ? 'new-password' : 'current-password' ?>" <?= $new ? 'minlength="8" placeholder="Minstens 8 tekens"' : '' ?>>
</div>
