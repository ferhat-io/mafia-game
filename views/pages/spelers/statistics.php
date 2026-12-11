<?php

/**
 * Cijfers over het hele spel.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var array<string, int> $players
 * @var array<string, int> $money
 * @var array<string, int> $activity
 */

$share = static fn (int $part, int $whole): int => $whole > 0 ? (int) round($part / $whole * 100) : 0;
$cards = [
    ['De <b>spelers</b>', [
        ['Mannen', num($players['male'])], ['Vrouwen', num($players['female'])],
        ['Vandaag gespeeld', num($players['today'])], ['Nieuw deze week', num($players['fresh'])],
        ['VIP', num($players['vip'])], ['Hoogste level', num($players['top_level'])],
        ['In de cel', num($players['jailed'])], ['In het ziekenhuis', num($players['injured'])],
    ]],
    ['Het <b>geld</b>', [
        ['Op zak, samen', cash($money['cash'])], ['Op zak, gemiddeld', cash($money['cash_avg'])],
        ['Op de bank, samen', cash($money['bank'])], ['Op de bank, gemiddeld', cash($money['bank_avg'])],
        ['Op de cyberbank', cash($money['cyber'])], ['Bankrekeningen', num($money['accounts'])],
        ['Kristallen, samen', num($money['crystals'])], ['Kristallen, gemiddeld', num($money['crystals_avg'])],
    ]],
    ['De <b>onderwereld</b>', [
        ['Misdaden', num($activity['crimes'])], ['Buit', cash($activity['loot'])],
        ['Gelukt', $share($activity['crimes_won'], $activity['crimes']) . '%'], ['Opgepakt', $share($activity['crimes_jailed'], $activity['crimes']) . '%'],
        ['Gewonnen gevechten', num($players['fights'])], ['Op reis', num($players['travelling'])],
    ]],
    ['Het <b>verkeer</b>', [
        ['Berichten', num($activity['messages'])], ['Gebeurtenissen', num($activity['events'])],
        ['Voorwerpen in omloop', num($activity['items'])], ['Gemiddeld level', num($players['level'])],
        ['Briefjes op prikborden', num($activity['comments'])], ['Vriendschappen', num($activity['friends'])],
    ]],
];
$busiest = max(1, ...array_column($cities, 'total'));
?>
<?= partial('partials/page-head', [
    'title' => 'Statistieken',
    'intro' => 'De hele onderwereld in cijfers.',
    'image' => 'krant',
    'tiles' => [['Spelers', num($players['total']), 'users'], ['Nu online', num($online), 'wifi'], ['Misdaden', num($activity['crimes']), 'skull'], ['Bendes', num($activity['gangs']), 'flag']],
]) ?>
<?= partial('pages/spelers/parts/tabs-players') ?>
<div class="grid gap-5 md:grid-cols-2">
<?php foreach ($cards as [$head, $rows]): ?>
  <section class="kaart p-5">
    <h2 class="kop text-xl"><?= $head ?></h2>
    <dl class="mt-4 grid grid-cols-2 gap-2">
<?php foreach ($rows as [$label, $value]): ?>
      <div class="tegel"><dd class="text-lg font-bold break-all tabular-nums"><?= $value ?></dd><dt class="text-sm text-ash"><?= $label ?></dt></div>
<?php endforeach ?>
    </dl>
  </section>
<?php endforeach ?>
  <section class="kaart p-5 md:col-span-2">
    <h2 class="kop text-xl">Waar <b>iedereen</b> zit</h2>
    <dl class="mt-4 grid gap-x-8 gap-y-3 sm:grid-cols-2">
<?php foreach ($cities as $city): ?>
      <div>
        <div class="mb-1 flex items-baseline justify-between gap-2"><dt><?= e($city['name']) ?></dt><dd class="font-bold tabular-nums"><?= num($city['total']) ?></dd></div>
        <div class="h-2 rounded-full bg-white/10"><i class="block h-full rounded-full bg-blood-500" style="width:<?= round($city['total'] / $busiest * 100) ?>%"></i></div>
      </div>
<?php endforeach ?>
    </dl>
  </section>
</div>
