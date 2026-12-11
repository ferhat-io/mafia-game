<?php

/**
 * Kas van de bende: storten, uitbetalen en verdelen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player          $player
 * @var App\Game\Gang            $gang
 * @var list<App\Game\GangRight> $rights
 * @var list<array>              $members
 * @var list<array>              $events
 * @var int                      $waiting
 */

use App\Game\{GangRight, GangVault};

$canPay = in_array(GangRight::Vault, $rights, true);
$empty = $gang->cash === 0 && $gang->crystals === 0;
$each = GangVault::text(intdiv($gang->cash, max(1, $gang->size)), intdiv($gang->crystals, max(1, $gang->size)));
$mine = GangVault::text($player->cash, $player->crystals);
?>
<?= partial('pages/bendes/_kop', ['gang' => $gang, 'waiting' => $waiting, 'intro' => 'Iedereen mag storten. De leiding betaalt uit.']) ?>

<div class="grid gap-4 md:grid-cols-2">
  <section class="kaart-rood flex flex-col p-5">
    <h2 class="kop text-xl">In de kas <b>storten</b></h2>
    <p class="mt-1 text-bone/85"><?= $mine === '' ? 'Je hebt nu niets op zak om te storten.' : 'Je hebt ' . e($mine) . ' op zak.' ?></p>
    <form method="post" action="/bende/kas/storten" class="mt-4 flex flex-1 flex-col gap-3" data-confirm="Stort je dit in de kas? Alleen de leiding kan het er weer uithalen.">
      <?= csrf_field() ?>
      <?= partial('pages/bendes/_bedrag', ['id' => 'storten', 'cash' => $player->cash, 'crystals' => $player->crystals]) ?>
<?php if ($mine === ''): ?>
      <p class="knop-slot mt-auto w-full"><?= icon('lock', 'size-4') ?>Niets op zak</p>
<?php else: ?>
      <button class="knop mt-auto w-full"><?= icon('hand-coins') ?> Storten</button>
<?php endif ?>
    </form>
  </section>

  <section class="kaart flex flex-col p-5">
    <h2 class="kop text-xl">Aan een lid <b>uitbetalen</b></h2>
    <p class="mt-1 mb-4 text-bone/85">Een lid krijgt geld of kristallen uit de kas, meteen op zak.</p>
<?php if (!$canPay): ?>
    <p class="knop-slot mt-auto w-full"><?= icon('lock', 'size-4') ?>Alleen wie de kas mag uitbetalen</p>
<?php else: ?>
    <form method="post" action="/bende/kas/uitbetalen" class="flex flex-1 flex-col gap-3" data-confirm="Betaal je dit uit de kas aan het gekozen lid?">
      <?= csrf_field() ?>
      <div>
        <label class="veld-label" for="uit-member">Lid</label>
        <select class="veld" id="uit-member" name="member" required>
          <option value="">Kies een lid</option>
<?php foreach ($members as $member): ?>
          <option value="<?= $member['id'] ?>"><?= e($member['name']) ?></option>
<?php endforeach ?>
        </select>
      </div>
      <?= partial('pages/bendes/_bedrag', ['id' => 'uitbetalen']) ?>
<?php if ($empty): ?>
      <p class="knop-slot mt-auto w-full"><?= icon('lock', 'size-4') ?>De kas is leeg</p>
<?php else: ?>
      <button class="knop mt-auto w-full"><?= icon('banknote') ?> Uitbetalen</button>
<?php endif ?>
    </form>
<?php endif ?>
  </section>

  <section class="kaart flex flex-col p-5">
    <h2 class="kop text-xl">Onder iedereen <b>verdelen</b></h2>
    <p class="mt-1 mb-4 text-bone/85">Elk lid krijgt hetzelfde.<?= $each === '' ? '' : ' Er is hoogstens ' . e($each) . ' per lid.' ?></p>
<?php if (!$canPay): ?>
    <p class="knop-slot mt-auto w-full"><?= icon('lock', 'size-4') ?>Alleen wie de kas mag uitbetalen</p>
<?php else: ?>
    <form method="post" action="/bende/kas/verdelen" class="flex flex-1 flex-col gap-3" data-confirm="Geef je elk lid dit? Het gaat <?= $gang->size ?> keer uit de kas.">
      <?= csrf_field() ?>
      <?= partial('pages/bendes/_bedrag', ['id' => 'verdelen']) ?>
<?php if ($empty): ?>
      <p class="knop-slot mt-auto w-full"><?= icon('lock', 'size-4') ?>De kas is leeg</p>
<?php else: ?>
      <button class="knop mt-auto w-full"><?= icon('users') ?> Aan elk lid geven</button>
<?php endif ?>
    </form>
<?php endif ?>
  </section>

  <section class="kaart">
    <h2 class="kop kaart-kop">Het <b>kasboek</b></h2>
    <?= partial('pages/bendes/_gebeurtenissen', ['events' => $events]) ?>
  </section>
</div>
