<?php

/**
 * Misdaad met de hele bende: kiezen, voorbereiden en terugkijken.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Gang            $gang
 * @var list<App\Game\GangRight> $rights
 * @var list<App\Game\GangCrime> $crimes
 * @var array|null               $job
 * @var list<array>              $history
 * @var int                      $waiting
 */

use App\Game\GangRight;

$canPick = in_array(GangRight::Crime, $rights, true);
$hours = (int) config('bendes.crime_hours');
?>
<?= partial('pages/bendes/_kop', ['gang' => $gang, 'waiting' => $waiting, 'intro' => "Een klus vraagt {$hours} uur voorbereiding. Lukt hij, dan gaat de buit in de kas. Mislukt hij, dan verlies je alleen tijd."]) ?>

<?php if ($job !== null): ?>
<section class="kaart-rood mb-4 p-5">
  <div class="flex items-start gap-4">
    <span class="grid size-12 shrink-0 place-items-center rounded-ui bg-black/50"><?= icon($job['icon'], 'size-6 text-blood-400') ?></span>
    <div class="min-w-0">
      <h2 class="text-2xl font-semibold"><?= e($job['name']) ?></h2>
      <p class="text-bone/85"><?= $job['starter'] === null ? 'De voorbereiding loopt.' : 'Gekozen door ' . player_link($job['starter']) . '.' ?> Blijf met minstens <?= $job['members_needed'] ?> leden, anders gaat het mis.</p>
    </div>
  </div>
  <p class="mt-4 rounded-ui bg-black/55 px-4 py-3 text-center text-bone/85">Nog <b class="text-xl text-white"><?= $job['seconds'] > 0 ? countdown($job['seconds']) : 'heel even' ?></b></p>
<?php if ($canPick): ?>
  <form method="post" action="/bende/misdaad/afblazen" class="mt-3" data-confirm="Blaas je <?= e($job['name']) ?> af? De voorbereiding was dan voor niets."><?= csrf_field() ?><button class="knop-zacht w-full sm:w-auto">Afblazen</button></form>
<?php endif ?>
</section>
<?php endif ?>

<div class="grid gap-4 md:grid-cols-2">
<?php foreach ($crimes as $crime): $lock = $crime->locked($gang); ?>
  <section class="kaart flex flex-col p-5">
    <h2 class="flex items-center gap-2.5 text-xl"><?= icon($crime->icon, 'size-5 text-blood-400') ?><?= e($crime->name) ?></h2>
    <p class="mt-1 mb-4 text-bone/85"><?= e($crime->description) ?></p>
    <dl class="mt-auto grid grid-cols-2 gap-2">
      <div class="tegel col-span-2 flex flex-col-reverse"><dt class="text-sm text-ash">Buit als het lukt</dt><dd class="font-bold text-money tabular-nums"><?= cash($crime->cashMin) ?> tot <?= cash($crime->cashMax) ?></dd></div>
      <div class="tegel flex flex-col-reverse"><dt class="text-sm text-ash">Leden nodig</dt><dd class="font-bold tabular-nums"><?= $crime->members ?></dd></div>
      <div class="tegel flex flex-col-reverse"><dt class="text-sm text-ash">Kans</dt><dd class="font-bold tabular-nums"><?= $crime->chance ?>%</dd></div>
    </dl>
<?php if ($lock === null && $job === null && $canPick): ?>
    <form method="post" action="/bende/misdaad" class="mt-3"><?= csrf_field() ?><input type="hidden" name="crime" value="<?= $crime->id ?>"><button class="knop w-full">Voorbereiden</button></form>
<?php else: ?>
    <p class="knop-slot mt-3 w-full"><?= icon('lock', 'size-4') ?><?= e($lock ?? ($job !== null ? 'Er loopt al een klus' : 'De leiding kiest de klus')) ?></p>
<?php endif ?>
  </section>
<?php endforeach ?>

  <section class="kaart">
    <h2 class="kop kaart-kop">Vorige <b>klussen</b></h2>
    <ul>
<?php foreach ($history as $old): ?>
      <li class="rij">
<?php if ($old['outcome'] === 'cancelled'): ?>
        <p class="flex items-start gap-3 text-ash"><?= icon($old['icon'], 'mt-1 size-4') ?><span><?= e($old['name']) ?><span class="block text-sm">Afgeblazen op <?= day($old['finished_at']) ?></span></span></p>
<?php else: ?>
        <a href="/bende/misdaad/<?= $old['id'] ?>" class="flex items-start gap-3 hover:underline"><?= icon($old['icon'], 'mt-1 size-4 text-gold') ?><span class="min-w-0 flex-1"><b><?= e($old['name']) ?></b><span class="block text-sm <?= $old['outcome'] === 'success' ? 'text-money' : 'text-blood-400' ?>"><?= $old['outcome'] === 'success' ? 'Gelukt: ' . cash($old['cash']) : 'Mislukt' ?></span><span class="block text-sm text-ash"><?= day($old['finished_at']) ?></span></span><?= icon('chevron-right', 'mt-1 size-4 text-ash') ?></a>
<?php endif ?>
      </li>
<?php endforeach ?>
<?php if ($history === []): ?>
      <li class="rij text-ash">Jullie hebben nog geen klus gedaan.</li>
<?php endif ?>
    </ul>
  </section>
</div>
