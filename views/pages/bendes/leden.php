<?php

/**
 * Leden van je bende.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player          $player
 * @var App\Game\Gang            $gang
 * @var list<App\Game\GangRight> $rights
 * @var list<array>              $members
 * @var int                      $waiting
 */

use App\Game\GangRight;

$canKick = in_array(GangRight::Members, $rights, true);
$isLeader = $gang->leaderId === $player->id;
?>
<?= partial('pages/bendes/_kop', ['gang' => $gang, 'waiting' => $waiting, 'intro' => 'Wie erbij hoort en wie wat mag.']) ?>

<section class="kaart">
  <h2 class="kop kaart-kop">De <b>leden</b></h2>
  <ul>
<?php foreach ($members as $member): $me = $member['id'] === $player->id; ?>
    <li class="rij flex flex-col gap-3 sm:flex-row sm:items-center">
      <div class="flex min-w-0 flex-1 items-center gap-3">
        <img src="<?= e(avatar($member['avatar'])) ?>" alt="" class="size-12 rounded-full object-cover">
        <div class="min-w-0">
          <p class="flex flex-wrap items-center gap-x-2"><?= player_link($member['name']) ?><?php if ($member['role'] !== 'Lid'): ?><span class="flex items-center gap-1 text-sm font-semibold text-gold"><?= icon('crown', 'size-3.5') ?><?= $member['role'] ?></span><?php endif ?><?php if ($member['online']): ?><span class="text-sm text-money">online</span><?php endif ?></p>
          <p class="text-sm text-ash">Level <?= $member['level'] ?>, <?= match ($member['days']) { 0 => 'nieuw lid', 1 => '1 dag lid', default => num($member['days']) . ' dagen lid' } ?></p>
<?php if ($member['rights'] !== [] && $member['role'] === 'Lid'): ?>
          <p class="text-sm text-ash">Mag: <?= e(lcfirst(implode(', ', array_map(static fn (GangRight $r): string => lcfirst($r->label()), $member['rights'])))) ?></p>
<?php endif ?>
        </div>
      </div>
<?php if (!$me): ?>
      <div class="grid grid-cols-2 gap-2 sm:flex">
        <a href="/postvak/nieuw?aan=<?= rawurlencode($member['name']) ?>" class="knop-zacht px-3"><?= icon('mail', 'size-4') ?> Bericht</a>
<?php if ($canKick && !$gang->isBoss($member['id'])): ?>
        <form method="post" action="/bende/leden/<?= $member['id'] ?>/verwijderen" class="grid" data-confirm="Zet je <?= e($member['name']) ?> uit de bende? Geleende voorwerpen gaan terug naar de wapenkamer."><?= csrf_field() ?><button class="knop-zacht px-3"><?= icon('user-minus', 'size-4') ?> Verwijderen</button></form>
<?php endif ?>
      </div>
<?php endif ?>
    </li>
<?php endforeach ?>
  </ul>
</section>

<section class="kaart mt-4 p-5">
  <h2 class="kop text-xl">De bende <b>verlaten</b></h2>
<?php if ($isLeader && $gang->size > 1): ?>
  <p class="mt-1 text-bone/85">Jij hebt de leiding. Geef die eerst door bij <a href="/bende/leiding#overdragen" class="font-semibold text-white underline">Leiding</a>, dan kan je weg.</p>
  <p class="knop-slot mt-4 w-full sm:w-auto"><?= icon('lock', 'size-4') ?>Draag eerst de leiding over</p>
<?php else: ?>
  <p class="mt-1 text-bone/85"><?= $isLeader ? 'Je bent het enige lid. Ga je weg, dan wordt de bende opgeheven. De kas en de wapenkamer zijn dan van jou.' : 'Wat je van de wapenkamer leent, gaat terug. Wat je niet meer hebt, betaal je aan de kas.' ?></p>
  <form method="post" action="/bende/verlaten" class="mt-4" data-confirm="<?= $isLeader ? 'Hef je ' . e($gang->name) . ' op? De bende is dan voorgoed weg.' : 'Verlaat je ' . e($gang->name) . '? Je moet opnieuw solliciteren om terug te komen.' ?>"><?= csrf_field() ?><button class="knop-zacht w-full sm:w-auto"><?= icon('door-open', 'size-4') ?> <?= $isLeader ? 'Bende opheffen' : 'Bende verlaten' ?></button></form>
<?php endif ?>
</section>
