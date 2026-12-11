<?php

/**
 * Wachtwoord vergeten.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

?>
<section class="kaart-rood mx-auto max-w-md p-6">
  <h1 class="kop text-2xl font-semibold">Wachtwoord <b>vergeten</b></h1>
  <p class="mt-1 text-bone/90">Vul het e-mailadres van je account in. Je krijgt een link om een nieuw wachtwoord te kiezen.</p>
  <form method="post" action="/wachtwoord-vergeten" class="mt-4 grid gap-4">
    <?= csrf_field() ?>
    <div><label class="veld-label" for="email">E-mailadres</label><input class="veld" id="email" name="email" type="email" required autocomplete="email" value="<?= e(old('email')) ?>"></div>
    <button class="knop w-full"><?= icon('mail', 'size-4') ?> Stuur me een link</button>
  </form>
  <a href="/?inloggen" class="mt-3 flex min-h-11 items-center justify-center text-ash underline underline-offset-4 hover:text-white">Terug naar inloggen</a>
</section>
