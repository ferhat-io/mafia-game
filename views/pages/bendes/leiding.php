<?php

/**
 * Leiding van de bende: sollicitaties, rollen, teksten en plaatsen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player          $player
 * @var App\Game\Gang            $gang
 * @var list<App\Game\GangRight> $rights
 * @var list<array>              $members
 * @var list<array>              $applications
 * @var int                      $waiting
 */

use App\Game\{GangRight, Markup};

$isLeader = $gang->leaderId === $player->id;
$isBoss = $gang->isBoss($player->id);
$can = static fn (GangRight $right): bool => in_array($right, $rights, true);
$slot = (int) config('bendes.slot_price');
$affordable = min(intdiv($gang->cash, max(1, $slot)), (int) config('bendes.capacity_max') - $gang->capacity);
$staff = array_filter($members, static fn (array $m): bool => $m['role'] !== 'Lid' || $m['rights'] !== []);
$others = array_filter($members, static fn (array $m): bool => $m['id'] !== $gang->leaderId);
?>
<?= partial('pages/bendes/_kop', ['gang' => $gang, 'waiting' => $waiting, 'intro' => $rights === [] ? 'Wie hier beslist. Jij hebt nu geen rechten.' : 'Hier regel je alles wat je mag regelen.']) ?>

<?php if ($can(GangRight::Applications)): ?>
<section class="kaart-rood mb-4">
  <h2 class="kop kaart-kop">De <b>sollicitaties</b></h2>
<?php if ($applications === []): ?>
  <p class="p-4 text-bone/85">Niemand heeft gesolliciteerd.</p>
<?php else: ?>
<?php if ($gang->full()): ?>
  <p class="px-4 pt-3 text-gold">De bende zit vol. Koop eerst een plaats bij, dan kan je iemand aannemen.</p>
<?php endif ?>
  <ul>
<?php foreach ($applications as $application): ?>
    <li class="rij grid gap-3 md:grid-cols-[minmax(0,1fr)_18rem] md:items-center">
      <div class="flex min-w-0 items-start gap-3">
        <img src="<?= e(avatar($application['avatar'])) ?>" alt="" class="size-11 rounded-full object-cover">
        <div class="min-w-0"><?= player_link($application['username']) ?><p class="text-sm text-ash">Level <?= $application['level'] ?>, <?= day($application['created_at']) ?></p><div class="opmaak mt-1"><?= $application['motivation'] === '' ? '<p class="text-ash">Geen uitleg erbij.</p>' : Markup::html($application['motivation']) ?></div></div>
      </div>
      <div class="grid grid-cols-2 gap-2">
<?php if ($gang->full()): ?>
        <p class="knop-slot px-2"><?= icon('lock', 'size-4') ?>Vol</p>
<?php else: ?>
        <form method="post" action="/bende/leiding/sollicitatie/<?= $application['id'] ?>/aannemen" class="grid"><?= csrf_field() ?><button class="knop px-2">Aannemen</button></form>
<?php endif ?>
        <form method="post" action="/bende/leiding/sollicitatie/<?= $application['id'] ?>/weigeren" class="grid"><?= csrf_field() ?><button class="knop-zacht px-2">Weigeren</button></form>
      </div>
    </li>
<?php endforeach ?>
  </ul>
<?php endif ?>
</section>
<?php endif ?>

<div class="grid gap-4 md:grid-cols-2 md:[&>section:last-child:nth-child(odd)]:col-span-2">
<?php if ($isLeader): ?>
  <section class="kaart">
    <h2 class="kop kaart-kop">Rollen en <b>rechten</b></h2>
    <p class="px-4 pt-3 text-ash">De onderbaas mag alles, behalve rollen geven en de bende opheffen. Andere leden geef je alleen de rechten die jij wil.</p>
<?php if ($others === []): ?>
    <p class="p-4 text-ash">Je hebt nog geen andere leden.</p>
<?php endif ?>
<?php foreach ($others as $member): $boss = $member['role'] === 'Onderbaas'; ?>
    <details class="group rij">
      <summary class="flex min-h-11 list-none items-center gap-3 [&::-webkit-details-marker]:hidden">
        <span class="min-w-0 flex-1"><b><?= e($member['name']) ?></b><span class="block text-sm text-ash"><?= $boss ? 'Onderbaas, mag alles' : ($member['rights'] === [] ? 'Lid zonder rechten' : 'Lid met ' . (count($member['rights']) === 1 ? '1 recht' : count($member['rights']) . ' rechten')) ?></span></span>
        <?= icon('chevron-down', 'size-5 text-ash transition group-open:rotate-180') ?>
      </summary>
      <form method="post" action="/bende/leiding/lid/<?= $member['id'] ?>" class="hidden gap-2 pt-2 group-open:grid">
        <?= csrf_field() ?>
        <label class="veld-label mb-0" for="rol-<?= $member['id'] ?>">Rol</label>
        <select class="veld" id="rol-<?= $member['id'] ?>" name="role">
          <option value="member">Lid</option>
          <option value="underboss" <?= $boss ? 'selected' : '' ?>>Onderbaas, mag alles</option>
        </select>
<?php foreach (GangRight::cases() as $right): ?>
        <label class="flex min-h-11 items-start gap-3 rounded-ui bg-white/5 px-3 py-2">
          <input type="checkbox" name="rights[]" value="<?= $right->value ?>" class="mt-1 size-5 shrink-0 scheme-dark accent-blood-500" <?= in_array($right, $member['rights'], true) ? 'checked' : '' ?>>
          <span class="min-w-0"><b class="block"><?= $right->label() ?></b><span class="block text-sm text-ash"><?= $right->help() ?></span></span>
        </label>
<?php endforeach ?>
        <button class="knop w-full">Bewaren</button>
      </form>
    </details>
<?php endforeach ?>
  </section>
<?php else: ?>
  <section class="kaart">
    <h2 class="kop kaart-kop">Wie wat <b>mag</b></h2>
    <ul>
<?php foreach ($staff as $member): ?>
      <li class="rij"><?= player_link($member['name']) ?><p class="text-sm text-ash"><?= match ($member['role']) {
          'Leider' => 'Leider, mag alles',
          'Onderbaas' => 'Onderbaas, mag alles behalve rollen geven en opheffen',
          default => 'Mag: ' . e(implode(', ', array_map(static fn (GangRight $r): string => lcfirst($r->label()), $member['rights']))),
      } ?></p></li>
<?php endforeach ?>
    </ul>
<?php if ($rights === []): ?>
    <p class="p-4 text-ash">Wil je meehelpen? Vraag de leider om rechten.</p>
<?php endif ?>
  </section>
<?php endif ?>

<?php if ($can(GangRight::Texts)): ?>
  <section class="kaart p-5" id="teksten">
    <h2 class="kop text-xl">De <b>teksten</b></h2>
    <form method="post" action="/bende/leiding/teksten" class="mt-3 grid gap-3">
      <?= csrf_field() ?>
      <div>
        <label class="veld-label" for="announcement">Mededeling, alleen voor leden</label>
        <textarea class="veld py-2" id="announcement" name="announcement" rows="4" maxlength="<?= config('bendes.announcement_max') ?>"><?= e($gang->announcement) ?></textarea>
      </div>
      <div>
        <label class="veld-label" for="description">Omschrijving, voor iedereen</label>
        <textarea class="veld py-2" id="description" name="description" rows="5" maxlength="<?= config('bendes.description_max') ?>"><?= e($gang->description) ?></textarea>
      </div>
      <button class="knop w-full">Teksten bewaren</button>
    </form>
  </section>

  <section class="kaart flex flex-col p-5">
    <h2 class="kop text-xl">Bericht aan <b>alle leden</b></h2>
    <p class="mt-1 text-bone/85">Komt bij ieders gebeurtenissen te staan.</p>
    <form method="post" action="/bende/leiding/bericht" class="mt-3 flex flex-1 flex-col gap-3">
      <?= csrf_field() ?>
      <label class="sr-only" for="message">Je bericht</label>
      <textarea class="veld flex-1 py-2" id="message" name="message" rows="3" maxlength="<?= config('bendes.broadcast_max') ?>" required placeholder="Hoogstens <?= config('bendes.broadcast_max') ?> tekens"></textarea>
      <button class="knop w-full"><?= icon('megaphone') ?> Versturen</button>
    </form>
  </section>
<?php endif ?>

<?php if ($can(GangRight::Capacity)): ?>
  <section class="kaart flex flex-col p-5">
    <h2 class="kop text-xl">Meer <b>plaatsen</b></h2>
    <p class="mt-1 mb-4 text-bone/85">Nu <?= $gang->size ?> van <?= $gang->capacity ?> plaatsen bezet. Een plaats kost <?= cash($slot) ?> uit de kas.</p>
<?php if ($affordable < 1): ?>
    <p class="knop-slot mt-auto w-full"><?= icon('lock', 'size-4') ?><?= $gang->capacity >= (int) config('bendes.capacity_max') ? 'Meer plaatsen zijn er niet' : 'Nog ' . cash($slot - $gang->cash) . ' in de kas nodig' ?></p>
<?php else: ?>
    <form method="post" action="/bende/leiding/plaatsen" class="mt-auto grid gap-3" data-confirm="Koop je deze plaatsen? Elke plaats kost de kas <?= cash($slot) ?>.">
      <?= csrf_field() ?>
      <div>
        <label class="veld-label" for="slots">Hoeveel plaatsen? Hoogstens <?= num($affordable) ?></label>
        <input class="veld" id="slots" name="slots" type="number" inputmode="numeric" min="1" max="<?= $affordable ?>" value="1" required>
      </div>
      <button class="knop w-full"><?= icon('users') ?> Plaatsen kopen</button>
    </form>
<?php endif ?>
  </section>
<?php endif ?>

<?php if ($isBoss): ?>
  <section class="kaart flex flex-col p-5">
    <h2 class="kop text-xl">Naam en <b>teken</b></h2>
    <form method="post" action="/bende/leiding/naam" class="mt-3 flex flex-1 flex-col gap-3">
      <?= csrf_field() ?>
      <div>
        <label class="veld-label" for="name">Naam</label>
        <input class="veld" id="name" name="name" required minlength="3" maxlength="<?= config('bendes.name_max') ?>" value="<?= e($gang->name) ?>">
      </div>
      <div>
        <label class="veld-label" for="tag">Teken, hoogstens <?= config('bendes.tag_max') ?> letters</label>
        <input class="veld uppercase" id="tag" name="tag" maxlength="<?= config('bendes.tag_max') ?>" pattern="[A-Za-z0-9]*" value="<?= e($gang->tag) ?>">
      </div>
      <button class="knop-zacht mt-auto w-full">Naam bewaren</button>
    </form>
  </section>
<?php endif ?>

<?php if ($isLeader): ?>
  <section class="kaart flex flex-col p-5" id="overdragen">
    <h2 class="kop text-xl">Leiding <b>overdragen</b></h2>
    <p class="mt-1 mb-4 text-bone/85">Iemand anders wordt de leider. Jij blijft als gewoon lid.</p>
<?php if ($others === []): ?>
    <p class="knop-slot mt-auto w-full"><?= icon('lock', 'size-4') ?>Je bent het enige lid</p>
<?php else: ?>
    <form method="post" action="/bende/leiding/overdragen" class="mt-auto grid gap-3" data-confirm="Draag je de leiding over? Alleen de nieuwe leider kan dat terugdraaien.">
      <?= csrf_field() ?>
      <div>
        <label class="veld-label" for="heir">Nieuwe leider</label>
        <select class="veld" id="heir" name="member" required>
          <option value="">Kies een lid</option>
<?php foreach ($others as $member): ?>
          <option value="<?= $member['id'] ?>"><?= e($member['name']) ?></option>
<?php endforeach ?>
        </select>
      </div>
      <button class="knop-zacht w-full"><?= icon('crown', 'size-4') ?> Leiding overdragen</button>
    </form>
<?php endif ?>
  </section>

  <section class="kaart flex flex-col p-5">
    <h2 class="kop text-xl">Bende <b>opheffen</b></h2>
    <p class="mt-1 mb-4 text-bone/85">De kas wordt gelijk verdeeld onder de leden. De wapenkamer is voor jou. Terugdraaien kan niet.</p>
    <form method="post" action="/bende/leiding/opheffen" class="mt-auto" data-confirm="Hef je <?= e($gang->name) ?> voorgoed op? Alle leden staan op straat en de kas wordt verdeeld."><?= csrf_field() ?><button class="knop-zacht w-full"><?= icon('trash-2', 'size-4') ?> Bende opheffen</button></form>
  </section>
<?php endif ?>
</div>
