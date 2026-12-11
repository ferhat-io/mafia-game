<?php

/**
 * Contactformulier, ook voor wie niet ingelogd is.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player|null $player
 * @var string               $name
 * @var string               $email
 */

?>
<?= partial('partials/page-head', [
    'title' => 'Contact',
    'intro' => 'Een vraag, een probleem met je account of een idee? De crew leest alles en antwoordt via e-mail.',
    'image' => 'stad',
]) ?>
<div class="grid gap-4 md:grid-cols-[minmax(0,1fr)_minmax(0,17rem)]">
  <form method="post" action="/contact" class="kaart relative grid gap-4 p-5">
    <h2 class="kop text-xl">Stuur een <b>bericht</b></h2>
    <?= csrf_field() ?>
    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label class="veld-label" for="name">Naam</label>
        <input class="veld" id="name" name="name" required minlength="2" maxlength="60" autocomplete="name" value="<?= e(old('name') ?: $name) ?>">
      </div>
      <div>
        <label class="veld-label" for="email">E-mailadres</label>
        <input class="veld" id="email" name="email" type="email" required maxlength="190" autocomplete="email" value="<?= e(old('email') ?: $email) ?>">
      </div>
    </div>
    <div>
      <label class="veld-label" for="subject">Onderwerp</label>
      <input class="veld" id="subject" name="subject" required minlength="3" maxlength="120" value="<?= e(old('subject')) ?>">
    </div>
    <div>
      <label class="veld-label" for="body">Bericht</label>
      <textarea class="veld py-2.5" id="body" name="body" rows="7" required minlength="10" maxlength="3000"><?= e(old('body')) ?></textarea>
    </div>
    <div class="absolute top-0 left-0 size-px overflow-hidden opacity-0" aria-hidden="true"><label>Laat dit leeg <input name="website" tabindex="-1" autocomplete="off"></label></div>
    <div><button class="knop max-sm:w-full"><?= icon('send', 'size-4') ?> Versturen</button></div>
  </form>
  <aside class="kaart p-5">
    <h2 class="kop text-xl">Misschien sneller <b>geholpen</b></h2>
    <div class="mt-4 grid gap-2">
      <a href="/hulp" class="knop-zacht"><?= icon('book-open', 'size-4') ?> Handleiding</a>
      <a href="/regels" class="knop-zacht"><?= icon('scale', 'size-4') ?> Spelregels</a>
<?php if ($player !== null): ?>
      <a href="/forum/bord/vragen" class="knop-zacht"><?= icon('messages-square', 'size-4') ?> Vraag het op het forum</a>
      <a href="/meldpunt" class="knop-zacht"><?= icon('flag', 'size-4') ?> Een speler melden</a>
<?php else: ?>
      <a href="/wachtwoord-vergeten" class="knop-zacht"><?= icon('key-round', 'size-4') ?> Wachtwoord vergeten</a>
<?php endif ?>
    </div>
    <p class="mt-4 text-sm text-ash">Stuur nooit je wachtwoord mee. De crew vraagt er ook nooit naar.</p>
  </aside>
</div>
