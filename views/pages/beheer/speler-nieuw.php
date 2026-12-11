<?php

/**
 * Nieuw account maken.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

?>
<?= partial('partials/page-head', ['title' => 'Nieuw account', 'intro' => 'Maak een speler aan. Hij kan daarna zelf zijn wachtwoord veranderen.']) ?>
<form method="post" action="/beheer/spelers/nieuw" class="kaart grid gap-4 p-5 sm:grid-cols-2">
  <?= csrf_field() ?>
  <div><label class="veld-label" for="name">Naam</label><input class="veld" id="name" name="name" required minlength="4" maxlength="20" autocomplete="off" autocapitalize="off" value="<?= e(old('name')) ?>"></div>
  <div><label class="veld-label" for="email">E-mailadres</label><input class="veld" id="email" name="email" type="email" required maxlength="190" autocomplete="off" value="<?= e(old('email')) ?>"></div>
  <div><label class="veld-label" for="password">Wachtwoord</label><input class="veld" id="password" name="password" type="password" required minlength="8" autocomplete="new-password"></div>
  <div><label class="veld-label" for="gender">Personage</label><select class="veld" id="gender" name="gender"><option value="male">Man</option><option value="female" <?= old('gender') === 'female' ? 'selected' : '' ?>>Vrouw</option></select></div>
  <button class="knop sm:col-span-2 sm:justify-self-start"><?= icon('user-plus', 'size-4') ?> Account maken</button>
</form>
