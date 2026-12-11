<?php

/**
 * Voorpagina van het beheer.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player $player
 * @var array<string, int> $players
 * @var array<string, int> $money
 * @var list<array> $newest
 * @var array{reports: int, contact: int} $reports
 * @var list<array> $notes
 * @var list<array>|null $logs
 * @var list<array>|null $crons
 */

$late = array_filter($crons ?? [], static fn (array $c): bool => $c['late']);
$todo = array_filter([
    $reports['reports'] > 0 ? ['flag', num($reports['reports']) . ($reports['reports'] === 1 ? ' melding over een speler' : ' meldingen over spelers'), '/beheer/meldingen'] : null,
    $reports['contact'] > 0 ? ['mail', num($reports['contact']) . ($reports['contact'] === 1 ? ' bericht' : ' berichten') . ' van het contactformulier', '/beheer/contact'] : null,
    $late !== [] ? ['clock', num(count($late)) . (count($late) === 1 ? ' taak loopt' : ' taken lopen') . ' achter', '/beheer/taken'] : null,
]);
$all = $money['cash'] + $money['bank'] + $money['gangs'] + $money['companies'];
?>
<?= partial('partials/page-head', [
    'title' => 'Beheer',
    'intro' => "Dag {$player->name}. Dit gebeurt er nu in de stad.",
    'image' => 'stad',
    'tiles' => [['Nu online', num($players['online']), 'wifi'], ['Vandaag gespeeld', num($players['today']), 'calendar'], ['Nieuw deze week', num($players['new_week']), 'user-plus'], ['Spelers', num($players['total']), 'users']],
]) ?>
<form method="get" action="/beheer/spelers" class="kaart mb-4 grid grid-cols-[minmax(0,1fr)_auto] gap-2 p-4">
  <label class="sr-only" for="naam">Speler zoeken</label>
  <input class="veld" id="naam" name="naam" autocomplete="off" autocapitalize="off" placeholder="Speler zoeken">
  <button class="knop" aria-label="Zoeken"><?= icon('search', 'size-4') ?><span class="max-sm:sr-only">Zoeken</span></button>
</form>

<div class="grid grid-cols-[minmax(0,1fr)] gap-4 md:grid-cols-2">
  <section class="kaart-rood overflow-hidden">
    <h2 class="kop kaart-kop">Nog te <b>doen</b></h2>
<?php if ($todo === []): ?>
    <p class="flex items-center gap-3 p-4"><?= icon('circle-check', 'size-5 text-money') ?> Alles is afgehandeld.</p>
<?php else: ?>
    <ul>
<?php foreach ($todo as [$icon, $text, $href]): ?>
      <li class="border-b border-blood-700 last:border-0"><a href="<?= $href ?>" class="flex min-h-13 items-center gap-3 px-4 py-3 font-semibold hover:bg-white/5"><?= icon($icon, 'size-5 text-gold') ?><span class="min-w-0 flex-1"><?= e($text) ?></span><?= icon('chevron-right', 'size-5 text-ash') ?></a></li>
<?php endforeach ?>
    </ul>
<?php endif ?>
  </section>

  <section class="kaart p-5">
    <h2 class="kop text-xl">Geld in <b>omloop</b></h2>
    <p class="mt-1 text-2xl font-bold text-money tabular-nums"><?= cash($all) ?></p>
    <dl class="mt-3 grid grid-cols-2 gap-2">
<?php foreach (['Op zak' => cash($money['cash']), 'Op de bank' => cash($money['bank']), 'Bij bendes' => cash($money['gangs']), 'Bij bedrijven' => cash($money['companies']), 'Kristallen' => num($money['crystals']), 'Per speler' => cash($players['total'] > 0 ? intdiv($all, $players['total']) : 0)] as $label => $value): ?>
      <div class="tegel"><dd class="font-bold tabular-nums"><?= $value ?></dd><dt class="text-sm text-ash"><?= $label ?></dt></div>
<?php endforeach ?>
    </dl>
  </section>

  <section class="kaart overflow-hidden" id="notities">
    <h2 class="kop kaart-kop">Notitieblok van de <b>crew</b></h2>
    <?= partial('pages/beheer/deel-notities', ['player' => $player, 'notes' => $notes, 'action' => '/beheer/notities', 'back' => '/beheer', 'empty' => 'Nog niets genoteerd.']) ?>
  </section>

  <section class="kaart overflow-hidden">
    <h2 class="kop kaart-kop">Nieuwe <b>spelers</b></h2>
    <ul>
<?php foreach ($newest as $row): ?>
      <li class="border-b border-coal-700 last:border-0"><a href="/beheer/speler/<?= (int) $row['id'] ?>" class="flex items-center gap-3 px-4 py-2.5 hover:bg-white/5"><img src="<?= e(avatar($row['avatar'])) ?>" alt="" class="size-9 rounded-full object-cover"><span class="min-w-0 flex-1"><b class="block text-white"><?= e($row['username']) ?></b><span class="text-sm text-ash">Level <?= num($row['level']) ?>, sinds <?= day($row['created_at']) ?></span></span><?= icon('chevron-right', 'size-5 text-ash') ?></a></li>
<?php endforeach ?>
    </ul>
  </section>

<?php if ($crons !== null): ?>
  <section class="kaart overflow-hidden md:col-span-2">
    <div class="kaart-kop flex flex-wrap items-center justify-between gap-2"><h2 class="kop">Taken van het <b>spel</b></h2><a href="/beheer/taken" class="font-sans text-sm font-semibold text-gold hover:underline">Nu draaien</a></div>
    <dl class="grid gap-x-8 px-4 py-2 sm:grid-cols-2">
<?php foreach ($crons as $cron): ?>
      <div class="flex justify-between gap-4 py-1.5"><dt class="min-w-0"><?= e($cron['label']) ?></dt><dd class="text-right text-sm whitespace-nowrap <?= $cron['late'] ? 'text-gold' : 'text-ash' ?>"><?= $cron['ran'] === null ? 'nog nooit' : day($cron['ran']) ?></dd></div>
<?php endforeach ?>
    </dl>
  </section>
<?php endif ?>

<?php if ($logs !== null): ?>
  <section class="kaart overflow-hidden md:col-span-2">
    <div class="kaart-kop flex flex-wrap items-center justify-between gap-2"><h2 class="kop">Laatste acties van de <b>crew</b></h2><a href="/beheer/logboek/crew" class="font-sans text-sm font-semibold text-gold hover:underline">Alles bekijken</a></div>
<?php if ($logs === []): ?>
    <p class="p-4 text-ash">De crew heeft nog niets gedaan.</p>
<?php else: ?>
    <?= partial('pages/beheer/deel-crewlog', ['logs' => $logs]) ?>
<?php endif ?>
  </section>
<?php endif ?>
</div>
