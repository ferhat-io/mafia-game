<?php

/**
 * Hoe lang en waarom.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var bool $forever voor altijd is ook mogelijk
 */

?>
<div><label class="veld-label" for="hours">Hoe lang</label>
  <select class="veld" id="hours" name="hours" required>
<?php foreach (config('beheer.terms') as $hours => $label): ?>
<?php if ($hours > 0 || $forever): ?>
    <option value="<?= $hours ?>" <?= (string) $hours === (old('hours') ?: '24') ? 'selected' : '' ?>><?= $label ?><?= $hours === 0 ? ', alleen bij een spelverbod' : '' ?></option>
<?php endif ?>
<?php endforeach ?>
  </select>
</div>
<div><label class="veld-label" for="reason">Waarom</label><input class="veld" id="reason" name="reason" required minlength="3" maxlength="150" value="<?= e(old('reason')) ?>" placeholder="De speler krijgt dit te lezen"></div>
