<?php

/**
 * Formulier om in te loggen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

?>
<form method="post" action="/inloggen" class="grid gap-4">
  <?= csrf_field() ?>
  <div>
    <label class="veld-label" for="username">Gebruikersnaam</label>
    <input class="veld" id="username" name="username" autocomplete="username" required value="<?= e(old('username')) ?>">
  </div>
  <div>
    <label class="veld-label" for="password">Wachtwoord</label>
    <input class="veld" id="password" name="password" type="password" autocomplete="current-password" required>
  </div>
  <button class="knop w-full"><?= icon('log-in') ?> Inloggen</button>
  <a href="/wachtwoord-vergeten" class="text-sm text-ash underline underline-offset-4 hover:text-white">Wachtwoord vergeten?</a>
</form>
