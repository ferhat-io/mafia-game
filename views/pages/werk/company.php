<?php

/**
 * Een bedrijf van buitenaf: solliciteren of overvallen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Company $company
 * @var list<array>      $members
 * @var bool             $mine
 * @var bool             $applied
 * @var string|null      $cannotApply
 * @var string|null      $cannotRob
 */

[$minJail, $maxJail] = config('werk.company.rob_jail');
[$minShare, $maxShare] = config('werk.company.rob_share');
?>
<?= partial('partials/page-head', [
    'title' => $company->name,
    'intro' => $company->type . ' van ' . $company->director . '. Elke nacht krijgt het personeel loon.',
    'image' => 'stad',
    'tiles' => [['Sterren', "{$company->stars} van 5", 'star'], ['Omzet vannacht', cash($company->profit), 'banknote'], ['Klanten vannacht', num($company->customers), 'footprints'], ['Werknemers', "{$company->staff} van {$company->spots}", 'users']],
]) ?>
<?php if ($mine): ?><?= partial('pages/werk/deel-bedrijfstabs', ['company' => $company, 'player' => $player]) ?><?php endif ?>
<div class="grid gap-4 md:grid-cols-2">
  <section class="kaart overflow-hidden">
    <h2 class="kop kaart-kop">Over het <b>bedrijf</b></h2>
    <p class="p-4 text-bone/90"><?= $company->description === '' ? 'De directeur heeft nog niets geschreven.' : nl2br(e($company->description)) ?></p>
    <ul class="border-t border-coal-700">
      <li class="rij"><?= player_link($company->director) ?><span class="block text-sm text-ash">Directeur</span></li>
<?php foreach ($members as $m): ?>
      <li class="rij"><?= player_link($m['username']) ?><span class="block text-sm text-ash"><?= e($m['rank_name']) ?>, <?= cash($m['wage']) ?> per nacht</span></li>
<?php endforeach ?>
    </ul>
  </section>
  <div class="grid grid-rows-[auto_1fr] gap-4">
    <section class="kaart-rood overflow-hidden">
      <h2 class="kop kaart-kop">Hier <b>werken</b></h2>
      <div class="p-4">
<?php if ($mine): ?>
        <p class="text-bone/90">Je werkt hier al.</p>
        <a href="/bedrijf" class="knop mt-4 w-full">Naar je bedrijf</a>
<?php elseif ($applied): ?>
        <p class="text-bone/90">Je sollicitatie ligt bij de directeur. Je krijgt bericht zodra hij beslist.</p>
        <form method="post" action="/bedrijf/<?= $company->id ?>/intrekken" class="mt-4"><?= csrf_field() ?><button class="knop-zacht w-full">Sollicitatie intrekken</button></form>
<?php elseif ($cannotApply !== null): ?>
        <p class="text-bone/90">Als werknemer krijg je elke nacht loon, een bedrijfspunt en betere eigenschappen.</p>
        <p class="knop-slot mt-4 w-full"><?= icon('lock', 'size-4') ?><?= e($cannotApply) ?></p>
<?php else: ?>
        <form method="post" action="/bedrijf/<?= $company->id ?>/solliciteren" class="grid gap-3">
          <?= csrf_field() ?>
          <label class="veld-label mb-0" for="brief">Waarom moeten ze jou nemen?</label>
          <textarea class="veld min-h-24 py-2" id="brief" name="message" maxlength="500" required placeholder="De directeur ziet ook je level, kracht, werkkracht en IQ."><?= e(old('message')) ?></textarea>
          <button class="knop">Solliciteren</button>
        </form>
<?php endif ?>
      </div>
    </section>
<?php if (!$mine): ?>
    <section class="kaart overflow-hidden">
      <h2 class="kop kaart-kop">De kas <b>overvallen</b></h2>
      <div class="p-4">
        <p class="text-bone/90">Het lukt als je roofkunst hoger is dan hun beveiliging. Jij hebt <?= num(floor($player->robSkill)) ?> roofkunst. Je pakt 1 op de <?= $minShare ?> tot <?= $maxShare ?> dollar uit de kas, of je zit <?= $minJail ?> tot <?= $maxJail ?> minuten in de cel. Eén keer per dag.</p>
<?php if ($cannotRob === null): ?>
        <form method="post" action="/bedrijf/<?= $company->id ?>/overvallen" class="mt-4"><?= csrf_field() ?><button class="knop-zacht w-full"><?= icon('siren', 'size-4') ?>Overvallen</button></form>
<?php else: ?>
        <p class="knop-slot mt-4 w-full"><?= icon('lock', 'size-4') ?><?= e($cannotRob) ?></p>
<?php endif ?>
      </div>
    </section>
<?php endif ?>
  </div>
</div>
