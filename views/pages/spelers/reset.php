<?php

/**
 * Nieuw wachtwoord kiezen via de link uit de mail.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var string     $token
 * @var array|null $user
 */

?>
<section class="kaart-rood mx-auto max-w-md p-6">
<?php if ($user === null): ?>
  <h1 class="kop text-2xl font-semibold">Deze link <b>werkt niet meer</b></h1>
  <p class="mt-1 text-bone/90">Een link werkt <?= (int) config('spelers.reset_minutes') ?> minuten en maar een keer. Vraag gewoon een nieuwe aan.</p>
  <a href="/wachtwoord-vergeten" class="knop mt-4 w-full"><?= icon('mail', 'size-4') ?> Nieuwe link aanvragen</a>
<?php else: ?>
  <h1 class="kop text-2xl font-semibold">Nieuw <b>wachtwoord</b></h1>
  <p class="mt-1 text-bone/90">Kies een nieuw wachtwoord voor <?= e($user['username']) ?>.</p>
  <form method="post" action="/wachtwoord-herstellen/<?= e($token) ?>" class="mt-4 grid gap-4">
    <?= csrf_field() ?>
    <input type="text" name="username" autocomplete="username" value="<?= e($user['username']) ?>" hidden>
    <?= partial('pages/spelers/parts/password-field', ['id' => 'nieuw', 'name' => 'nieuw', 'label' => 'Nieuw wachtwoord', 'new' => true]) ?>
    <?= partial('pages/spelers/parts/password-field', ['id' => 'herhaal', 'name' => 'herhaal', 'label' => 'Nog een keer', 'new' => true]) ?>
    <button class="knop w-full"><?= icon('key-round', 'size-4') ?> Wachtwoord bewaren</button>
  </form>
<?php endif ?>
</section>
