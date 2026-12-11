<?php

/**
 * Personeel van je bedrijf: sollicitaties, rangen, loon en ontslag.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Company $company
 * @var list<array>      $members
 * @var list<array>      $applications
 * @var list<array>      $ranks
 */

use App\Game\Gains;

$wages = array_sum(array_map(intval(...), array_column($members, 'wage')));
$full = $company->staff >= $company->spots;
?>
<?= partial('partials/page-head', [
    'title' => 'Personeel',
    'intro' => 'Neem mensen aan, geef ze een rang en bepaal hun loon.',
    'image' => 'stad',
    'tiles' => [['Werknemers', "{$company->staff} van {$company->spots}", 'users'], ['Loon per nacht', cash($wages), 'banknote'], ['Omzet vannacht', cash($company->profit), 'coins'], ['In de kas', cash($company->cash), 'wallet']],
]) ?>
<?= partial('pages/werk/deel-bedrijfstabs', ['company' => $company, 'player' => $player]) ?>
<?php if ($applications !== []): ?>
<div class="mb-4 grid gap-4 <?= count($applications) > 1 ? 'md:grid-cols-2' : '' ?>">
<?php foreach ($applications as $app): ?>
  <section class="kaart-rood flex flex-col overflow-hidden">
    <h2 class="kaart-kop"><?= e($app['username']) ?> <b class="text-blood-400">solliciteert</b></h2>
    <div class="flex flex-1 flex-col p-4">
      <p class="break-words text-bone/90"><?= nl2br(e($app['message'])) ?></p>
      <dl class="mt-3 mb-4 grid grid-cols-2 gap-2 sm:grid-cols-4">
<?php foreach (['Level' => $app['level'], 'Kracht' => floor((float) $app['strength']), 'Werkkracht' => floor((float) $app['labour']), 'IQ' => floor((float) $app['iq'])] as $label => $value): ?>
        <div class="tegel"><dd class="font-bold tabular-nums"><?= num($value) ?></dd><dt class="text-sm text-ash"><?= $label ?></dt></div>
<?php endforeach ?>
      </dl>
      <div class="mt-auto grid grid-cols-2 gap-2">
        <form method="post" action="/bedrijf/personeel/weigeren"><?= csrf_field() ?><input type="hidden" name="application" value="<?= (int) $app['id'] ?>"><button class="knop-zacht w-full">Weigeren</button></form>
<?php if ($full): ?>
        <p class="knop-slot"><?= icon('lock', 'size-4') ?>Geen plaats</p>
<?php else: ?>
        <form method="post" action="/bedrijf/personeel/aannemen"><?= csrf_field() ?><input type="hidden" name="application" value="<?= (int) $app['id'] ?>"><button class="knop w-full">Aannemen</button></form>
<?php endif ?>
      </div>
    </div>
  </section>
<?php endforeach ?>
</div>
<?php endif ?>
<?php if ($members === []): ?>
<?= partial('partials/empty', ['icon' => 'users', 'text' => $applications === [] ? 'Je werkt nog alleen. Spelers vinden je bedrijf in de lijst en kunnen daar solliciteren.' : 'Je werkt nog alleen.']) ?>
<?php else: ?>
<div class="grid gap-3">
<?php foreach ($members as $m): $id = (int) $m['user_id']; $hidden = csrf_field() . '<input type="hidden" name="member" value="' . $id . '">'; ?>
  <details class="kaart group overflow-hidden">
    <summary class="flex min-h-14 items-center gap-3 px-4 py-3 [&::-webkit-details-marker]:hidden">
      <span class="min-w-0 flex-1">
        <b class="text-white"><?= e($m['username']) ?></b> <span class="text-sm text-ash">level <?= (int) $m['level'] ?></span>
        <span class="block text-sm text-ash"><?= e($m['rank_name']) ?>, <?= cash($m['wage']) ?> per nacht<?= (int) $m['owed'] > 0 ? ', nog ' . cash($m['owed']) . ' tegoed' : '' ?></span>
        <span class="block text-sm text-ash"><?= $m['last_seen_at'] === null ? 'Nog nooit gezien' : (ago($m['last_seen_at']) === 'net' ? 'Nu in de stad' : 'Laatst gezien ' . ago($m['last_seen_at']) . ' geleden') ?></span>
      </span>
      <span class="text-sm font-semibold text-ash max-sm:hidden">Beheren</span>
      <?= icon('chevron-down', 'size-5 text-ash transition group-open:rotate-180') ?>
    </summary>
    <div class="grid gap-4 border-t border-coal-700 p-4 lg:grid-cols-3">
      <form method="post" action="/bedrijf/personeel/rang" class="grid content-start gap-2">
        <?= $hidden ?>
        <label class="veld-label mb-0" for="rang-<?= $id ?>">Rang, met het gewone loon</label>
        <select class="veld" id="rang-<?= $id ?>" name="rank">
<?php foreach ($ranks as $rank): ?>
          <option value="<?= $rank['id'] ?>" <?= $rank['id'] === (int) $m['rank_id'] ? 'selected' : '' ?>><?= e($rank['name']) ?>, <?= cash($rank['wage']) ?> (<?= e(Gains::text($rank['gains'])) ?>)</option>
<?php endforeach ?>
        </select>
        <button class="knop-zacht">Rang geven</button>
      </form>
      <form method="post" action="/bedrijf/personeel/loon" class="grid content-start gap-2">
        <?= $hidden ?>
        <label class="veld-label mb-0" for="loon-<?= $id ?>">Eigen loon per nacht</label>
        <input class="veld" id="loon-<?= $id ?>" name="wage" inputmode="numeric" autocomplete="off" value="<?= num($m['wage']) ?>" required>
        <button class="knop-zacht">Loon aanpassen</button>
      </form>
      <form method="post" action="/bedrijf/personeel/bonus" class="grid content-start gap-2" data-confirm="Geef je deze bonus uit de kas aan <?= e($m['username']) ?>?">
        <?= $hidden ?>
        <label class="veld-label mb-0" for="bonus-<?= $id ?>">Bonus uit de kas</label>
        <input class="veld" id="bonus-<?= $id ?>" name="amount" inputmode="numeric" autocomplete="off" placeholder="Bedrag" required>
        <button class="knop-zacht">Bonus geven</button>
      </form>
      <form method="post" action="/bedrijf/personeel/ontslaan" data-confirm="Ontsla je <?= e($m['username']) ?>?"><?= $hidden ?><button class="knop-zacht w-full"><?= icon('user-minus', 'size-4') ?>Ontslaan</button></form>
      <form method="post" action="/bedrijf/personeel/directeur" data-confirm="Maak je <?= e($m['username']) ?> directeur? Jij wordt gewone werknemer en geeft het hele bedrijf weg, met de kas."><?= $hidden ?><button class="knop-zacht w-full"><?= icon('crown', 'size-4') ?>Directeur maken</button></form>
      <a href="<?= e(profile_url($m['username'])) ?>" class="knop-zacht"><?= icon('user', 'size-4') ?>Profiel</a>
    </div>
  </details>
<?php endforeach ?>
</div>
<?php endif ?>
