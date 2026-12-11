<?php

/**
 * Instellingen van het account: wachtwoord, e-mail en naam.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var string      $email
 * @var string|null $nameWait vanaf wanneer een nieuwe naam mag
 */

?>
<?= partial('partials/page-head', ['title' => 'Instellingen', 'intro' => 'Je naam, je wachtwoord en je e-mailadres.', 'image' => 'vastgoed']) ?>
<?= partial('pages/spelers/parts/tabs-settings') ?>
<div class="grid gap-5 md:grid-cols-2">
  <section class="kaart flex flex-col p-5">
    <h2 class="kop text-xl">Je <b>wachtwoord</b></h2>
    <p class="mt-1 text-ash">Gebruik een wachtwoord dat je nergens anders hebt.</p>
    <form method="post" action="/instellingen/wachtwoord" class="mt-4 flex flex-1 flex-col gap-3">
      <?= csrf_field() ?>
      <?= partial('pages/spelers/parts/password-field', ['id' => 'ww-oud', 'name' => 'wachtwoord', 'label' => 'Huidig wachtwoord', 'new' => false]) ?>
      <?= partial('pages/spelers/parts/password-field', ['id' => 'ww-nieuw', 'name' => 'nieuw', 'label' => 'Nieuw wachtwoord', 'new' => true]) ?>
      <?= partial('pages/spelers/parts/password-field', ['id' => 'ww-herhaal', 'name' => 'herhaal', 'label' => 'Nog een keer', 'new' => true]) ?>
      <button class="knop mt-auto"><?= icon('key-round', 'size-4') ?> Wachtwoord wijzigen</button>
    </form>
  </section>

  <section class="kaart flex flex-col p-5">
    <h2 class="kop text-xl">Je <b>e-mailadres</b></h2>
    <p class="mt-1 break-words text-ash">Nu: <?= e($email) ?>. Alleen jij ziet dit.</p>
    <form method="post" action="/instellingen/email" class="mt-4 flex flex-1 flex-col gap-3">
      <?= csrf_field() ?>
      <div><label class="veld-label" for="email">Nieuw e-mailadres</label><input class="veld" id="email" name="email" type="email" required maxlength="190" autocomplete="email" value="<?= e(old('email')) ?>"></div>
      <?= partial('pages/spelers/parts/password-field', ['id' => 'ww-email', 'name' => 'wachtwoord', 'label' => 'Je wachtwoord', 'new' => false]) ?>
      <button class="knop mt-auto"><?= icon('at-sign', 'size-4') ?> E-mail wijzigen</button>
    </form>
  </section>

  <section class="kaart p-5 md:col-span-2">
    <h2 class="kop text-xl">Je <b>naam</b></h2>
    <p class="mt-1 text-ash">Je heet nu <?= e($player->name) ?>. Met je nieuwe naam log je ook in. Veranderen kan om de <?= (int) config('spelers.name_days') ?> dagen.</p>
<?php if ($nameWait !== null): ?>
    <p class="knop-slot mt-4 w-full"><?= icon('lock', 'size-4') ?>Weer mogelijk vanaf <?= e($nameWait) ?></p>
<?php else: ?>
    <form method="post" action="/instellingen/naam" class="mt-4 grid gap-3 sm:grid-cols-2" data-confirm="Verander je je naam? Daarna kan het <?= (int) config('spelers.name_days') ?> dagen niet meer.">
      <?= csrf_field() ?>
      <div><label class="veld-label" for="naam">Nieuwe naam</label><input class="veld" id="naam" name="naam" required minlength="4" maxlength="20" pattern="[A-Za-z0-9_\-]{4,20}" autocomplete="off" autocapitalize="off" value="<?= e(old('naam')) ?>" placeholder="4 tot 20 letters of cijfers"></div>
      <?= partial('pages/spelers/parts/password-field', ['id' => 'ww-naam', 'name' => 'wachtwoord', 'label' => 'Je wachtwoord', 'new' => false]) ?>
      <button class="knop sm:justify-self-start"><?= icon('pencil', 'size-4') ?> Naam veranderen</button>
    </form>
<?php endif ?>
  </section>
</div>
