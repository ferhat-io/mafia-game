<?php

/**
 * Wapenkamer van de bende: geven, uitlenen en terugnemen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player                                   $player
 * @var App\Game\Gang                                     $gang
 * @var list<App\Game\GangRight>                          $rights
 * @var list<array{item: App\Game\Item, quantity: int}>   $stock
 * @var list<array>                                       $loans
 * @var list<array{item: App\Game\Item, quantity: int}>   $own
 * @var list<array>                                       $members
 * @var list<array>                                       $events
 * @var int                                               $waiting
 */

use App\Game\{GangArmory, GangRight};

$canLend = in_array(GangRight::Armory, $rights, true);
?>
<?= partial('pages/bendes/_kop', ['gang' => $gang, 'waiting' => $waiting, 'intro' => 'Voorwerpen van de hele bende. Wat je leent, moet je later teruggeven.']) ?>

<section class="kaart">
  <h2 class="kop kaart-kop">In de <b>wapenkamer</b></h2>
<?php if ($stock === []): ?>
  <p class="p-4 text-ash">De wapenkamer is leeg. Geef iets uit je inventaris, dan kan een ander lid het lenen.</p>
<?php else: ?>
  <ul>
<?php foreach ($stock as ['item' => $item, 'quantity' => $quantity]): ?>
    <li class="rij grid gap-3 md:grid-cols-[minmax(0,1fr)_minmax(0,22rem)] md:items-center">
      <div class="flex min-w-0 items-center gap-3">
        <span class="grid size-11 shrink-0 place-items-center rounded-ui bg-black/50"><?= icon($item->icon, 'size-5 text-blood-400') ?></span>
        <div class="min-w-0"><a href="/voorwerp/<?= $item->id ?>" class="font-semibold text-white hover:underline"><?= e($item->name) ?></a><p class="text-sm text-ash"><?= num($quantity) ?> op voorraad<?= $item->power() !== '' ? ', ' . e($item->power()) : '' ?></p></div>
      </div>
<?php if ($canLend): ?>
      <form method="post" action="/bende/wapens/uitlenen" class="grid grid-cols-[minmax(0,1fr)_auto] gap-2">
        <?= csrf_field() ?>
        <input type="hidden" name="item" value="<?= $item->id ?>">
        <label class="sr-only" for="leen-<?= $item->id ?>">Wie leent <?= e($item->name) ?>?</label>
        <select class="veld" id="leen-<?= $item->id ?>" name="member" required>
          <option value="">Aan wie?</option>
<?php foreach ($members as $member): ?>
          <option value="<?= $member['id'] ?>"><?= e($member['name']) ?></option>
<?php endforeach ?>
        </select>
        <button class="knop px-4">Uitlenen</button>
      </form>
<?php else: ?>
      <p class="knop-slot"><?= icon('lock', 'size-4') ?>Vraag het aan de leiding</p>
<?php endif ?>
    </li>
<?php endforeach ?>
  </ul>
<?php endif ?>
</section>

<div class="mt-4 grid gap-4 md:grid-cols-2">
  <section class="kaart-rood flex flex-col p-5">
    <h2 class="kop text-xl">Iets aan de bende <b>geven</b></h2>
    <p class="mt-1 mb-4 text-bone/85">Het is dan van de hele bende. Je krijgt het niet vanzelf terug.</p>
<?php if ($own === []): ?>
    <p class="knop-slot mt-auto w-full"><?= icon('lock', 'size-4') ?>Je inventaris is leeg</p>
<?php else: ?>
    <form method="post" action="/bende/wapens/geven" class="flex flex-1 flex-col gap-3" data-confirm="Geef je dit aan <?= e($gang->name) ?>? Je krijgt het niet vanzelf terug.">
      <?= csrf_field() ?>
      <div>
        <label class="veld-label" for="geef-item">Voorwerp</label>
        <select class="veld" id="geef-item" name="item" required>
          <option value="">Kies uit je inventaris</option>
<?php foreach ($own as ['item' => $item, 'quantity' => $quantity]): ?>
          <option value="<?= $item->id ?>"><?= e($item->name) ?> (<?= num($quantity) ?>)</option>
<?php endforeach ?>
        </select>
      </div>
      <div>
        <label class="veld-label" for="geef-aantal">Aantal</label>
        <input class="veld" id="geef-aantal" name="quantity" type="number" inputmode="numeric" min="1" value="1" required>
      </div>
      <button class="knop mt-auto w-full"><?= icon('package') ?> Aan de bende geven</button>
    </form>
<?php endif ?>
  </section>

  <section class="kaart">
    <h2 class="kop kaart-kop">Nu <b>uitgeleend</b></h2>
    <ul>
<?php foreach ($loans as $loan): $mine = (int) $loan['user_id'] === $player->id; $value = cash(GangArmory::value($loan['item']) * $loan['quantity']); ?>
      <li class="rij grid gap-3">
        <div class="flex items-start gap-3"><?= icon($loan['item']->icon, 'mt-1 size-5 text-blood-400') ?><p class="min-w-0"><b><?= e(GangArmory::count($loan['quantity'], $loan['item']->name)) ?></b><span class="block text-sm text-ash"><?= $mine ? 'Jij leent dit' : 'Geleend door ' . player_link($loan['username']) ?>, sinds <?= day($loan['lent_at']) ?></span></p></div>
<?php if ($mine): ?>
        <form method="post" action="/bende/wapens/teruggeven" data-confirm="Geef je <?= e($loan['item']->name) ?> terug? Wat je niet meer hebt, betaal je aan de kas (hoogstens <?= $value ?>)."><?= csrf_field() ?><input type="hidden" name="item" value="<?= $loan['item']->id ?>"><button class="knop-zacht w-full"><?= icon('undo-2', 'size-4') ?> Teruggeven</button></form>
<?php elseif ($canLend): ?>
        <form method="post" action="/bende/wapens/terugnemen"><?= csrf_field() ?><input type="hidden" name="item" value="<?= $loan['item']->id ?>"><input type="hidden" name="member" value="<?= $loan['user_id'] ?>"><button class="knop-zacht w-full"><?= icon('undo-2', 'size-4') ?> Terugnemen</button></form>
<?php endif ?>
      </li>
<?php endforeach ?>
<?php if ($loans === []): ?>
      <li class="rij text-ash">Er is niets uitgeleend.</li>
<?php endif ?>
    </ul>
  </section>
</div>

<?php if ($events !== []): ?>
<section class="kaart mt-4">
  <h2 class="kop kaart-kop">Wie deed <b>wat</b></h2>
  <?= partial('pages/bendes/_gebeurtenissen', ['events' => $events]) ?>
</section>
<?php endif ?>
