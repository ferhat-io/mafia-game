<?php

/**
 * De vechtladder van deze week.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

use App\Game\{Duration, Ladder};

/**
 * @var App\Game\Player    $player
 * @var array<int, array>  $ladders
 * @var array              $ladder
 * @var array|null         $mine
 * @var list<array>        $ranking
 * @var list<array>        $results
 * @var int                $seconds
 */
$id = (int) $ladder['id'];
$here = $mine !== null && (int) $mine['ladder_id'] === $id;
$levels = static fn (array $l): string => $l['max_level'] === null ? "Vanaf level {$l['min_level']}" : "Level {$l['min_level']} tot {$l['max_level']}";
[$low, $high] = config('straat.ladder.points');
$lock = match (true) {
    $mine !== null => "Je doet al mee met de {$mine['name']}",
    $player->level < $ladder['min_level'] => "Vanaf level {$ladder['min_level']}",
    !Ladder::fits($ladder, $player->level) => "Alleen tot level {$ladder['max_level']}",
    default => null,
};
?>
<?= partial('pages/straat/_tabs', ['group' => 'vechten']) ?>
<?= partial('partials/page-head', [
    'title' => 'Vechtladder',
    'intro' => "Versla andere spelers op jouw ladder: de winnaar krijgt {$low} tot {$high} punten, de verliezer raakt ze kwijt. Elke maandag volgt de prijs en begint iedereen opnieuw.",
    'image' => 'knuppelman',
    'tiles' => [
        ['Einde over', Duration::text($seconds), 'clock'],
        [$mine === null ? 'Jouw plaats' : "Plaats bij {$mine['name']}", $mine === null ? 'Geen' : num($mine['place']), 'trophy'],
        ['Jouw punten', $mine === null ? '0' : num($mine['score']), 'star'],
        ['Eerste prijs', cash($ladder['prize_cash'])],
    ],
]) ?>

<nav class="mb-4 grid grid-cols-2 gap-2 md:grid-cols-4" aria-label="Ladders">
<?php foreach ($ladders as $l): ?>
  <a href="/ladder?ladder=<?= (int) $l['id'] ?>" <?= (int) $l['id'] === $id ? 'aria-current="true"' : '' ?> class="rounded-ui border px-4 py-3 <?= (int) $l['id'] === $id ? 'border-blood-500 bg-blood-800' : 'border-coal-700 bg-coal-850 hover:border-ash' ?>"><b class="block"><?= e($l['name']) ?></b><span class="block text-sm text-ash"><?= e($levels($l)) ?></span><span class="block text-sm text-ash"><?= num($l['members']) ?> <?= (int) $l['members'] === 1 ? 'speler' : 'spelers' ?></span></a>
<?php endforeach ?>
</nav>

<div class="grid gap-5 md:grid-cols-[minmax(0,1fr)_minmax(260px,320px)]">
  <section class="kaart overflow-hidden">
    <h2 class="kop kaart-kop">De <b><?= e($ladder['name']) ?></b></h2>
<?php if ($ranking === []): ?>
    <p class="px-4 py-8 text-center text-ash">Nog niemand doet mee deze week. De eerste plaats ligt voor het rapen.</p>
<?php else: ?>
    <ol>
<?php foreach ($ranking as $i => $row): $self = (int) $row['user_id'] === $player->id; ?>
      <li class="flex min-h-16 items-center gap-3 border-b border-coal-700 px-4 py-2.5 last:border-0 <?= $self ? 'bg-blood-900' : '' ?>">
        <b class="w-7 text-center text-lg tabular-nums <?= $i < 3 ? 'text-gold' : 'text-ash' ?>"><?= $i + 1 ?></b>
        <span class="min-w-0 flex-1"><span class="block truncate"><?= player_link($row['username']) ?></span><span class="block text-sm text-ash">Level <?= num($row['level']) ?>, <?= num($row['wins']) ?> gewonnen, <?= num($row['losses']) ?> verloren</span><b class="block text-sm text-gold tabular-nums"><?= num($row['score']) ?> punten</b></span>
<?php if ($here && !$self): ?>
        <a href="/aanvallen/<?= rawurlencode($row['username']) ?>" class="grid size-11 place-items-center rounded-ui border border-coal-600 bg-coal-800 text-blood-400 hover:border-ash" aria-label="<?= e($row['username']) ?> aanvallen"><?= icon('swords') ?></a>
<?php endif ?>
      </li>
<?php endforeach ?>
    </ol>
<?php endif ?>
  </section>

  <div class="grid gap-5">
    <section class="kaart p-5">
      <h2 class="kop text-xl">De <b>prijs</b></h2>
      <dl class="mt-3 grid gap-2">
<?php foreach ([1, 2, 3] as $place): [$cash, $crystals] = Ladder::prize($ladder, $place); ?>
        <div class="tegel"><dt class="text-sm text-ash">Plaats <?= $place ?></dt><dd class="font-bold"><span class="text-money"><?= cash($cash) ?></span> en <?= num($crystals) ?> <?= $crystals === 1 ? 'kristal' : 'kristallen' ?></dd></div>
<?php endforeach ?>
      </dl>
      <p class="mt-3 text-sm text-ash">Tot plaats <?= num(config('straat.ladder.winners')) ?> is er iets te winnen, als je minstens één gevecht won.</p>
<?php if ($here): ?>
      <p class="knop-slot mt-4 w-full"><?= icon('check', 'size-4 text-money') ?>Je doet mee</p>
<?php elseif ($lock !== null): ?>
      <p class="knop-slot mt-4 w-full"><?= icon('lock', 'size-4') ?><?= e($lock) ?></p>
<?php else: ?>
      <form method="post" action="/ladder" class="mt-4"><?= csrf_field() ?><input type="hidden" name="ladder" value="<?= $id ?>"><button class="knop w-full"><?= icon('trophy') ?> Doe mee</button></form>
<?php endif ?>
    </section>
<?php if ($results !== []): ?>
    <section class="kaart overflow-hidden">
      <h2 class="kop kaart-kop">Vorige <b>week</b></h2>
      <ol>
<?php foreach ($results as $row): ?>
        <li class="rij"><b class="text-gold"><?= num($row['place']) ?>.</b> <?= player_link($row['username']) ?><span class="block text-sm text-ash"><?= num($row['score']) ?> punten, <?= cash($row['cash']) ?> en <?= num($row['crystals']) ?> <?= (int) $row['crystals'] === 1 ? 'kristal' : 'kristallen' ?></span></li>
<?php endforeach ?>
      </ol>
    </section>
<?php endif ?>
  </div>
</div>
