<?php

/**
 * Formulier om een account te maken.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

?>
<form method="post" action="/account-maken" class="grid gap-4">
  <?= csrf_field() ?>
  <div>
    <label class="veld-label" for="new_username">Naam in het spel</label>
    <input class="veld" id="new_username" name="new_username" minlength="4" maxlength="20" autocomplete="username" required value="<?= e(old('new_username')) ?>" placeholder="4 tot 20 letters of cijfers">
  </div>
  <div>
    <label class="veld-label" for="new_email">E-mailadres</label>
    <input class="veld" id="new_email" name="new_email" type="email" autocomplete="email" required value="<?= e(old('new_email')) ?>">
  </div>
  <div>
    <label class="veld-label" for="new_password">Wachtwoord</label>
    <input class="veld" id="new_password" name="new_password" type="password" minlength="8" autocomplete="new-password" required placeholder="Minstens 8 tekens">
  </div>
  <fieldset>
    <legend class="veld-label">Je personage</legend>
    <div class="grid grid-cols-2 gap-2">
<?php foreach (['male' => 'Man', 'female' => 'Vrouw'] as $value => $label): ?>
      <label class="flex min-h-11 cursor-pointer items-center justify-center rounded-ui border border-coal-600 bg-black/60 font-semibold has-checked:border-blood-400 has-checked:bg-blood-800 has-focus-visible:outline-2 has-focus-visible:outline-gold">
        <input class="sr-only" type="radio" name="new_gender" value="<?= $value ?>" <?= (old('new_gender') ?: 'male') === $value ? 'checked' : '' ?>><?= $label ?>
      </label>
<?php endforeach ?>
    </div>
  </fieldset>
  <button class="knop w-full"><?= icon('user-plus') ?> Gratis account maken</button>
</form>
