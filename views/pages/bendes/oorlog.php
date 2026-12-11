<?php

/**
 * Oorlogen van je bende: verklaren, volgen en vrede sluiten.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Gang            $gang
 * @var list<App\Game\GangRight> $rights
 * @var list<array>              $wars
 * @var list<array>              $targets
 * @var list<array>              $fights
 * @var int                      $against gekozen tegenstander
 * @var int                      $waiting
 */

use App\Game\GangRight;

$canWar = in_array(GangRight::War, $rights, true);
$perWin = (int) config('bendes.respect_per_win');
?>
<?= partial('pages/bendes/_kop', ['gang' => $gang, 'waiting' => $waiting, 'intro' => "Win je van een vijandig lid, dan pak je {$perWin} respect af. Wie op 0 staat, valt uiteen."]) ?>

<?php if ($wars !== []): ?>
<div class="mb-4 grid gap-4 <?= count($wars) > 1 ? 'md:grid-cols-2' : '' ?>">
<?php foreach ($wars as $war): ?>
  <section class="kaart-rood flex flex-col p-5">
    <div class="grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] gap-3 text-center">
      <div class="flex min-w-0 flex-col"><h2 class="text-lg break-words"><?= e($gang->name) ?></h2><p class="mt-auto text-sm text-ash"><?= num($gang->respect) ?> respect</p><p class="mt-2 text-3xl font-bold tabular-nums"><?= num($war['our_wins']) ?></p></div>
      <p class="grid size-11 place-items-center rounded-full bg-black/50"><?= icon('swords', 'size-5 text-blood-400') ?></p>
      <div class="flex min-w-0 flex-col"><h2 class="text-lg break-words"><a href="/bende/<?= $war['enemy_id'] ?>" class="underline decoration-blood-400 underline-offset-4"><?= e($war['enemy']) ?></a></h2><p class="mt-auto text-sm text-ash"><?= num($war['enemy_respect']) ?> respect</p><p class="mt-2 text-3xl font-bold tabular-nums"><?= num($war['their_wins']) ?></p></div>
    </div>
    <p class="mt-2 mb-4 text-center text-sm text-ash">Gewonnen gevechten sinds <?= day($war['started_at']) ?>, <?= $war['declared'] ? 'verklaard door jullie' : 'verklaard door hen' ?></p>
<?php if ($war['offer'] === 'theirs'): ?>
    <div class="mt-auto rounded-ui border border-gold/40 bg-black/55 p-4">
      <p class="font-semibold text-gold">Ze willen zich overgeven</p>
<?php if ($war['message'] !== ''): ?>
      <p class="mt-1 break-words"><?= e($war['message']) ?></p>
<?php endif ?>
<?php if ($canWar): ?>
      <div class="mt-3 grid grid-cols-2 gap-2">
        <form method="post" action="/bende/oorlog/<?= $war['id'] ?>/aanvaarden" class="grid" data-confirm="Aanvaard je de overgave van <?= e($war['enemy']) ?>? De oorlog is dan voorbij."><?= csrf_field() ?><button class="knop px-2">Aanvaarden</button></form>
        <form method="post" action="/bende/oorlog/<?= $war['id'] ?>/weigeren" class="grid"><?= csrf_field() ?><button class="knop-zacht px-2">Weigeren</button></form>
      </div>
<?php else: ?>
      <p class="mt-1 text-sm text-ash">De leiding beslist.</p>
<?php endif ?>
    </div>
<?php elseif ($war['offer'] === 'ours'): ?>
    <div class="mt-auto rounded-ui bg-black/55 p-4">
      <p class="font-semibold">Jullie overgave ligt bij hen</p>
      <p class="text-sm text-ash">Tot <?= e($war['enemy']) ?> beslist, gaat de oorlog door.</p>
<?php if ($canWar): ?>
      <form method="post" action="/bende/oorlog/<?= $war['id'] ?>/intrekken" class="mt-3"><?= csrf_field() ?><button class="knop-zacht w-full">Overgave intrekken</button></form>
<?php endif ?>
    </div>
<?php else: ?>
    <a href="/bende/<?= $war['enemy_id'] ?>" class="knop mt-auto w-full"><?= icon('crosshair') ?> Kies een doelwit</a>
<?php if ($canWar): ?>
    <details class="group mt-2">
      <summary class="flex min-h-11 list-none items-center justify-center gap-2 text-sm text-ash hover:text-white [&::-webkit-details-marker]:hidden"><?= icon('flag', 'size-4') ?>Overgeven</summary>
      <form method="post" action="/bende/oorlog/<?= $war['id'] ?>/overgeven" class="hidden gap-3 group-open:grid" data-confirm="Bied je <?= e($war['enemy']) ?> je overgave aan? Aanvaarden ze, dan is de oorlog verloren.">
        <?= csrf_field() ?>
        <label class="veld-label mb-0" for="over-<?= $war['id'] ?>">Wat zeg je erbij?</label>
        <input class="veld" id="over-<?= $war['id'] ?>" name="message" maxlength="200" placeholder="Mag leeg blijven">
        <button class="knop-zacht w-full">Overgave aanbieden</button>
      </form>
    </details>
<?php endif ?>
<?php endif ?>
  </section>
<?php endforeach ?>
</div>
<?php endif ?>

<div class="grid gap-4 md:grid-cols-2">
  <section class="kaart flex flex-col p-5">
    <h2 class="kop text-xl">Oorlog <b>verklaren</b></h2>
    <p class="mt-1 mb-4 text-bone/85">Vanaf dan telt elk gevecht tussen jullie leden mee. Een oorlog stopt pas als een bende zich overgeeft of uiteenvalt.</p>
<?php if (!$canWar): ?>
    <p class="knop-slot mt-auto w-full"><?= icon('lock', 'size-4') ?>Alleen wie oorlog mag voeren</p>
<?php elseif ($targets === []): ?>
    <p class="knop-slot mt-auto w-full"><?= icon('lock', 'size-4') ?>Geen andere bende om te bevechten</p>
<?php else: ?>
    <form method="post" action="/bende/oorlog" class="mt-auto grid gap-3" data-confirm="Verklaar je deze bende de oorlog? Terugdraaien kan niet.">
      <?= csrf_field() ?>
      <div>
        <label class="veld-label" for="gang">Tegen welke bende?</label>
        <select class="veld" id="gang" name="gang" required>
          <option value="">Kies een bende</option>
<?php foreach ($targets as $target): ?>
          <option value="<?= $target['id'] ?>" <?= $target['id'] === $against ? 'selected' : '' ?>><?= e($target['name']) ?></option>
<?php endforeach ?>
        </select>
      </div>
      <button class="knop w-full"><?= icon('swords') ?> Oorlog verklaren</button>
    </form>
<?php endif ?>
  </section>

  <section class="kaart">
    <h2 class="kop kaart-kop">Laatste <b>gevechten</b></h2>
    <ul>
<?php foreach ($fights as $fight): $won = (int) $fight['winner_gang_id'] === $gang->id; ?>
      <li class="rij flex items-start gap-3"><?= icon($won ? 'trophy' : 'skull', 'mt-1 size-4 ' . ($won ? 'text-money' : 'text-blood-400')) ?><p class="min-w-0"><?= player_link($fight['winner']) ?> versloeg <?= player_link($fight['loser']) ?><span class="block text-sm text-ash"><?= e(($won ? $fight['loser_gang'] : $fight['winner_gang']) ?? 'Geen bende') ?><?= (int) $fight['respect'] > 0 ? ', ' . $fight['respect'] . ' respect ' . ($won ? 'erbij' : 'kwijt') : '' ?>, <?= day($fight['created_at']) ?></span></p></li>
<?php endforeach ?>
<?php if ($fights === []): ?>
      <li class="rij text-ash">Nog geen gevechten van jullie leden.</li>
<?php endif ?>
    </ul>
  </section>
</div>
