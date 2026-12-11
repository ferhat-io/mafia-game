<?php

/**
 * Bank en cyberbank.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\BankAccount $account
 * @var int|null             $balance
 * @var list<array>          $entries
 */

$price = (int) $account->rule('price');
$kinds = ['open' => ['Rekening geopend', 'key-round'], 'deposit' => ['Gestort', 'arrow-down'], 'withdraw' => ['Opgenomen', 'arrow-up'], 'interest' => ['Rente', 'percent'], 'sent' => ['Overgeschreven naar', 'send'], 'received' => ['Gekregen van', 'hand-coins']];
$path = $account->path();
$cyber = $path === '/cyberbank';
?>
<?= partial('partials/page-head', [
    'title' => $account->label(),
    'intro' => $balance === null
        ? ($cyber ? 'De duurste bank van de stad, met de hoogste rente.' : 'Geld op de bank kan niemand van je stelen, en het brengt elke nacht rente op.')
        : 'Elke nacht krijg je ' . $account->percent('interest') . ' rente. Storten kost ' . $account->percent('fee') . ', opnemen is gratis.',
    'image' => 'stad',
    'tiles' => $balance === null
        ? [['Rente per nacht', $account->percent('interest'), 'percent'], ['Kost per storting', $account->percent('fee'), 'banknote']]
        : [['Op je rekening', cash($balance), 'landmark'], ['Rente vannacht', cash($account->interest($balance)), 'percent']],
]) ?>
<?= partial('partials/tabs', ['tabs' => [['Bank', '/bank'], ['Cyberbank', '/cyberbank']]]) ?>
<?php if ($balance === null): ?>
<section class="kaart overflow-hidden">
  <h2 class="kop kaart-kop">Open een <b>rekening</b></h2>
  <ul>
    <li class="rij flex gap-3"><?= icon('shield', 'mt-0.5 size-5 text-blood-400') ?><span>Je geld ligt veilig. Wie je aanvalt of berooft, kan er niet aan.</span></li>
    <li class="rij flex gap-3"><?= icon('percent', 'mt-0.5 size-5 text-blood-400') ?><span>Elke nacht komt er <?= $account->percent('interest') ?> rente bij, hoogstens <?= cash($account->rule('interest_max')) ?>.</span></li>
    <li class="rij flex gap-3"><?= icon('banknote', 'mt-0.5 size-5 text-blood-400') ?><span>Storten kost <?= $account->percent('fee') ?>, hoogstens <?= cash($account->rule('fee_max')) ?>. Opnemen is gratis.</span></li>
  </ul>
  <div class="p-4">
<?php if ($player->cash >= $price): ?>
    <form method="post" action="<?= $path ?>/openen" data-confirm="Open je een rekening bij de <?= strtolower($account->label()) ?> voor <?= cash($price) ?>?"><?= csrf_field() ?><button class="knop w-full sm:w-auto">Open voor <?= cash($price) ?></button></form>
<?php else: ?>
    <p class="knop-slot w-full sm:w-auto"><?= icon('lock', 'size-4') ?>Kost <?= cash($price) ?>, nog <?= cash($price - $player->cash) ?> nodig</p>
<?php endif ?>
  </div>
</section>
<?php else: ?>
<div class="grid gap-4 md:grid-cols-2">
  <section class="kaart flex flex-col overflow-hidden">
    <h2 class="kaart-kop flex items-center gap-2.5"><?= icon('arrow-down', 'size-5 text-blood-400') ?>Storten</h2>
    <div class="flex flex-1 flex-col p-4">
      <p class="mb-4 text-ash">De bank houdt <?= $account->percent('fee') ?> in, hoogstens <?= cash($account->rule('fee_max')) ?>.</p>
<?php if ($player->cash > 1): ?>
      <form method="post" action="<?= $path ?>/storten" class="mt-auto grid gap-2">
        <?= csrf_field() ?>
        <label class="sr-only" for="storten">Bedrag om te storten</label>
        <div class="grid grid-cols-[1fr_auto] gap-2"><input class="veld" id="storten" name="amount" inputmode="numeric" autocomplete="off" placeholder="Bedrag"><button type="button" class="knop-zacht" data-fill="amount:<?= $player->cash ?>">Alles</button></div>
        <button class="knop">Storten</button>
      </form>
<?php else: ?>
      <p class="knop-slot mt-auto w-full"><?= icon('lock', 'size-4') ?>Je hebt geen geld op zak</p>
<?php endif ?>
    </div>
  </section>
  <section class="kaart flex flex-col overflow-hidden">
    <h2 class="kaart-kop flex items-center gap-2.5"><?= icon('arrow-up', 'size-5 text-blood-400') ?>Opnemen</h2>
    <div class="flex flex-1 flex-col p-4">
      <p class="mb-4 text-ash">Gratis. Let op: geld op zak kan gestolen worden.</p>
<?php if ($balance > 0): ?>
      <form method="post" action="<?= $path ?>/opnemen" class="mt-auto grid gap-2">
        <?= csrf_field() ?>
        <label class="sr-only" for="opnemen">Bedrag om op te nemen</label>
        <div class="grid grid-cols-[1fr_auto] gap-2"><input class="veld" id="opnemen" name="amount" inputmode="numeric" autocomplete="off" placeholder="Bedrag"><button type="button" class="knop-zacht" data-fill="amount:<?= $balance ?>">Alles</button></div>
        <button class="knop">Opnemen</button>
      </form>
<?php else: ?>
      <p class="knop-slot mt-auto w-full"><?= icon('lock', 'size-4') ?>Je rekening is leeg</p>
<?php endif ?>
    </div>
  </section>
  <section class="kaart flex flex-col overflow-hidden">
    <h2 class="kaart-kop flex items-center gap-2.5"><?= icon('send', 'size-5 text-blood-400') ?>Overschrijven</h2>
    <div class="flex flex-1 flex-col p-4">
      <p class="mb-4 text-ash">Gratis naar iedereen met een rekening bij de <?= strtolower($account->label()) ?>.</p>
<?php if ($balance > 0): ?>
      <form method="post" action="<?= $path ?>/overschrijven" class="mt-auto grid gap-2" data-confirm="Schrijf je dit geld over? Je kan het niet terughalen.">
        <?= csrf_field() ?>
        <label class="sr-only" for="naar">Naam van de speler</label>
        <input class="veld" id="naar" name="name" maxlength="20" autocomplete="off" placeholder="Naam van de speler" required>
        <label class="sr-only" for="overschrijven">Bedrag om over te schrijven</label>
        <input class="veld" id="overschrijven" name="amount" inputmode="numeric" autocomplete="off" placeholder="Bedrag" required>
        <button class="knop">Overschrijven</button>
      </form>
<?php else: ?>
      <p class="knop-slot mt-auto w-full"><?= icon('lock', 'size-4') ?>Je rekening is leeg</p>
<?php endif ?>
    </div>
  </section>
  <section class="kaart overflow-hidden">
    <h2 class="kop kaart-kop">Laatste <b>verrichtingen</b></h2>
    <ul>
<?php foreach ($entries as $entry): [$label, $icon] = $kinds[$entry['kind']]; $out = in_array($entry['kind'], ['open', 'withdraw', 'sent'], true); ?>
      <li class="rij flex items-center gap-3">
        <?= icon($icon, 'size-4 text-ash') ?>
        <span class="min-w-0 flex-1"><?= $label ?><?= $entry['other_name'] !== null ? ' ' . player_link($entry['other_name']) : '' ?><span class="block text-sm text-ash"><?= day($entry['created_at']) ?></span></span>
        <b class="tabular-nums <?= $out ? '' : 'text-money' ?>"><?= ($out ? '-' : '+') . cash($entry['amount']) ?></b>
      </li>
<?php endforeach ?>
    </ul>
  </section>
</div>
<?php endif ?>
