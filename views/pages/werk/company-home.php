<?php

/**
 * Overzicht van het bedrijf waar de speler werkt of directeur is.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Company $company
 * @var list<array>      $members
 * @var array|null       $mine
 * @var list<array>      $logs
 */

use App\Game\{Company, Gains};

$leads = $company->isLedBy($player->id);
$points = (int) config('werk.company.points');
$gains = $leads ? config('werk.company.director_gains') : Company::gains($mine);
?>
<?= partial('partials/page-head', [
    'title' => $company->name,
    'intro' => "{$company->type} van {$company->director}, " . ($company->days === 0 ? 'vandaag opgericht.' : ($company->days === 1 ? '1 dag oud.' : num($company->days) . ' dagen oud.')),
    'image' => 'stad',
    'tiles' => [
        ['In de kas', cash($company->cash), 'wallet'],
        ['Omzet vannacht', cash($company->profit), 'banknote'],
        ['Klanten vannacht', num($company->customers), 'footprints'],
        ['Werknemers', "{$company->staff} van {$company->spots}", 'users'],
    ],
]) ?>
<?= partial('pages/werk/deel-bedrijfstabs', ['company' => $company, 'player' => $player]) ?>
<?php if ($company->owed > 0): ?>
<section class="kaart-rood mb-4 overflow-hidden">
  <h2 class="kop kaart-kop">Loon <b>tegoed</b></h2>
  <div class="grid gap-4 p-4 md:grid-cols-[1fr_auto] md:items-center">
    <p class="text-bone/90">De kas was te leeg. Het personeel heeft nog <b class="text-white"><?= cash($company->owed) ?></b> loon tegoed. Boven <?= cash($company->price) ?> gaat het bedrijf failliet.</p>
<?php if ($leads): ?>
    <form method="post" action="/bedrijf/beheer/loon" data-confirm="Betaal je <?= cash($company->owed) ?> achterstallig loon uit de kas?"><?= csrf_field() ?><button class="knop w-full">Betalen uit de kas</button></form>
<?php endif ?>
  </div>
</section>
<?php endif ?>
<div class="grid gap-4 md:grid-cols-2">
  <section class="kaart flex flex-col overflow-hidden">
    <h2 class="kop kaart-kop">Jouw <b>plek</b></h2>
    <div class="flex flex-1 flex-col p-4">
      <dl class="mb-4 grid grid-cols-2 gap-2">
        <div class="tegel"><dd class="font-bold"><?= $leads ? 'Directeur' : e($mine['rank_name']) ?></dd><dt class="text-sm text-ash">Jouw rang</dt></div>
        <div class="tegel"><dd class="font-bold tabular-nums"><?= $leads ? 'De hele kas' : cash($mine['wage']) ?></dd><dt class="text-sm text-ash"><?= $leads ? 'Is van jou' : 'Loon per nacht' ?></dt></div>
        <div class="tegel col-span-2"><dd class="font-bold text-money"><?= e(Gains::text($gains)) ?></dd><dt class="text-sm text-ash">Win je elke nacht, plus <?= $points === 1 ? '1 punt' : "{$points} punten" ?></dt></div>
        <div class="tegel col-span-2 flex items-center justify-between gap-2"><div><dd><?= partial('pages/werk/deel-sterren', ['stars' => $company->stars]) ?></dd><dt class="text-sm text-ash">Naam in de stad</dt></div><b class="tabular-nums"><?= num($company->rating) ?></b></div>
      </dl>
<?php if ($leads): ?>
      <p class="mt-auto text-ash">Elke speler die op een dag langskomt, geeft je bedrijf een betere naam en meer klanten.</p>
<?php else: ?>
      <form method="post" action="/bedrijf/ontslag" class="mt-auto" data-confirm="Neem je ontslag bij <?= e($company->name) ?>? Je punten hou je."><?= csrf_field() ?><button class="knop-zacht w-full">Ontslag nemen</button></form>
<?php endif ?>
    </div>
  </section>
  <section class="kaart flex flex-col overflow-hidden">
    <h2 class="kop kaart-kop">De <b>kas</b></h2>
    <div class="flex flex-1 flex-col gap-4 p-4">
      <p class="text-bone/90">Elke nacht komt de omzet in de kas en gaan de lonen eraf.<?= $leads ? ' Hou genoeg over om iedereen te betalen.' : '' ?></p>
<?php if ($player->cash > 0): ?>
      <form method="post" action="/bedrijf/storten" class="mt-auto grid gap-2">
        <?= csrf_field() ?>
        <label class="veld-label mb-0" for="kas-in">Geld in de kas steken</label>
        <div class="grid grid-cols-[1fr_auto] gap-2"><input class="veld" id="kas-in" name="amount" inputmode="numeric" autocomplete="off" placeholder="Bedrag" required><button class="knop-zacht">Storten</button></div>
      </form>
<?php else: ?>
      <p class="knop-slot mt-auto w-full"><?= icon('lock', 'size-4') ?>Je hebt geen geld om in de kas te steken</p>
<?php endif ?>
<?php if ($leads && $company->cash > 0): ?>
      <form method="post" action="/bedrijf/beheer/opnemen" class="grid gap-2">
        <?= csrf_field() ?>
        <label class="veld-label mb-0" for="kas-uit">Geld uit de kas nemen</label>
        <div class="grid grid-cols-[1fr_auto] gap-2"><input class="veld" id="kas-uit" name="amount" inputmode="numeric" autocomplete="off" placeholder="Bedrag" required><button class="knop">Opnemen</button></div>
      </form>
<?php endif ?>
    </div>
  </section>
  <section class="kaart overflow-hidden">
    <h2 class="kop kaart-kop">Het <b>personeel</b></h2>
    <ul>
      <li class="rij"><?= player_link($company->director) ?><span class="block text-sm text-ash">Directeur</span></li>
<?php foreach ($members as $m): ?>
      <li class="rij"><?= player_link($m['username']) ?><span class="block text-sm text-ash"><?= e($m['rank_name']) ?>, <?= cash($m['wage']) ?> per nacht</span></li>
<?php endforeach ?>
    </ul>
<?php if ($leads && $company->staff < $company->spots): ?>
    <p class="px-4 pb-4 text-ash"><?= $company->isHiring ? 'Er is nog plaats. Vertel op het forum dat je mensen zoekt.' : 'Er is nog plaats, maar je zoekt nu niemand. Pas dat aan onder Beheer.' ?></p>
<?php endif ?>
  </section>
  <section class="kaart overflow-hidden">
    <h2 class="kop kaart-kop">Het <b>logboek</b></h2>
    <ul>
<?php foreach ($logs as $log): ?>
      <li class="rij"><?= e($log['message']) ?><span class="block text-sm text-ash"><?= day($log['created_at']) ?></span></li>
<?php endforeach ?>
    </ul>
  </section>
</div>
