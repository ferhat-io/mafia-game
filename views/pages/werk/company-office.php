<?php

/**
 * Beheer van je bedrijf: uitbreiden, beveiligen, gegevens en sluiten.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Company $company
 */

$rules = config('werk.company');
$max = (int) $rules['max_spots'];
$more = min($max, $company->spots + (int) $rules['extra_spots']);
$owed = $company->owed > 0 ? 'Betaal eerst het loon' : null;
$lockSpots = $company->spots >= $max ? 'Meer dan ' . $max . ' kan niet' : $owed ?? ($company->cash < $company->spotPrice ? 'Nog ' . cash($company->spotPrice - $company->cash) . ' in de kas nodig' : null);
$lockSecurity = $owed ?? ($company->cash < $company->securityPrice ? 'Nog ' . cash($company->securityPrice - $company->cash) . ' in de kas nodig' : null);
?>
<?= partial('partials/page-head', [
    'title' => 'Beheer',
    'intro' => 'Maak je bedrijf groter en veiliger. Alles betaal je uit de kas.',
    'image' => 'stad',
    'tiles' => [['In de kas', cash($company->cash), 'wallet'], ['Plaatsen', num($company->spots), 'users'], ['Beveiliging', num($company->security), 'shield'], ['Sterren', "{$company->stars} van 5", 'star']],
]) ?>
<?= partial('pages/werk/deel-bedrijfstabs', ['company' => $company, 'player' => $player]) ?>
<div class="grid gap-4 md:grid-cols-2">
  <section class="kaart flex flex-col overflow-hidden">
    <h2 class="kaart-kop flex items-center gap-2.5"><?= icon('users', 'size-5 text-blood-400') ?>Uitbreiden</h2>
    <div class="flex flex-1 flex-col p-4">
      <p class="mb-4 text-bone/90">Van <?= $company->spots ?> naar <?= $more ?> plaatsen voor <?= cash($company->spotPrice) ?>. Meer werknemers die elke dag spelen, betekent meer klanten.</p>
<?php if ($lockSpots === null): ?>
      <form method="post" action="/bedrijf/beheer/uitbreiden" class="mt-auto" data-confirm="Breid je uit naar <?= $more ?> plaatsen voor <?= cash($company->spotPrice) ?> uit de kas?"><?= csrf_field() ?><button class="knop w-full">Uitbreiden</button></form>
<?php else: ?>
      <p class="knop-slot mt-auto w-full"><?= icon('lock', 'size-4') ?><?= e($lockSpots) ?></p>
<?php endif ?>
    </div>
  </section>
  <section class="kaart flex flex-col overflow-hidden">
    <h2 class="kaart-kop flex items-center gap-2.5"><?= icon('shield', 'size-5 text-blood-400') ?>Beveiligen</h2>
    <div class="flex flex-1 flex-col p-4">
      <p class="mb-4 text-bone/90">Van <?= num($company->security) ?> naar <?= num($company->security + $rules['extra_security']) ?> voor <?= cash($company->securityPrice) ?>. Wie minder roofkunst heeft, wordt opgepakt als hij je overvalt.</p>
<?php if ($lockSecurity === null): ?>
      <form method="post" action="/bedrijf/beheer/beveiligen" class="mt-auto" data-confirm="Versterk je de beveiliging voor <?= cash($company->securityPrice) ?> uit de kas?"><?= csrf_field() ?><button class="knop w-full">Beveiligen</button></form>
<?php else: ?>
      <p class="knop-slot mt-auto w-full"><?= icon('lock', 'size-4') ?><?= e($lockSecurity) ?></p>
<?php endif ?>
    </div>
  </section>
  <section class="kaart flex flex-col overflow-hidden">
    <h2 class="kaart-kop flex items-center gap-2.5"><?= icon('megaphone', 'size-5 text-blood-400') ?>Naam en advertentie</h2>
    <form method="post" action="/bedrijf/beheer/gegevens" class="grid flex-1 content-start gap-3 p-4">
      <?= csrf_field() ?>
      <div><label class="veld-label" for="naam">Naam</label><input class="veld" id="naam" name="name" minlength="3" maxlength="40" required autocomplete="off" value="<?= e($company->name) ?>"></div>
      <div><label class="veld-label" for="omschrijving">Wat iedereen leest op je bedrijfspagina</label><textarea class="veld min-h-28 py-2" id="omschrijving" name="description" maxlength="500" placeholder="Wat doe je, wat betaal je en wie zoek je?"><?= e($company->description) ?></textarea></div>
      <label class="flex min-h-11 items-center gap-3"><input type="checkbox" name="hiring" value="1" class="size-5 accent-blood-500" <?= $company->isHiring ? 'checked' : '' ?>>Spelers mogen solliciteren</label>
      <button class="knop">Bewaren</button>
    </form>
  </section>
  <section class="kaart flex flex-col overflow-hidden">
    <h2 class="kaart-kop flex items-center gap-2.5"><?= icon('door-closed', 'size-5 text-blood-400') ?>Sluiten</h2>
    <div class="flex flex-1 flex-col p-4">
      <p class="mb-4 text-bone/90">Iedereen verliest zijn werk en het bedrijf verdwijnt voorgoed. Je krijgt wat er na het achterstallige loon nog in de kas zit, maar niet de <?= cash($company->price) ?> die je betaalde. Liever doorgeven? Maak een werknemer directeur onder Personeel.</p>
      <form method="post" action="/bedrijf/beheer/sluiten" class="mt-auto" data-confirm="Sluit je <?= e($company->name) ?> voorgoed? Je krijgt <?= cash(max(0, $company->cash - $company->owed)) ?> uit de kas, en dit kan je niet terugdraaien."><?= csrf_field() ?><button class="knop-zacht w-full">Bedrijf sluiten</button></form>
    </div>
  </section>
</div>
