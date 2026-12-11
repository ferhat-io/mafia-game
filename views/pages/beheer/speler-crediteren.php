<?php

/**
 * Geld, kristallen en voorwerpen geven of afnemen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player $player
 * @var App\Game\Player $target
 * @var bool $mine mag dit crewlid aan deze speler komen
 * @var list<array> $items
 * @var array<string, array<int, string>> $choices
 * @var string $once
 */

?>
<?= partial('pages/beheer/deel-dossier', ['player' => $player, 'target' => $target]) ?>
<?php if (!$mine): ?>
<p class="knop-slot w-full"><?= icon('lock', 'size-4') ?>Even hoog of hoger bij de crew</p>
<?php else: ?>
<div class="grid grid-cols-[minmax(0,1fr)] gap-4 md:grid-cols-2">
  <form method="post" action="/beheer/speler/<?= $target->id ?>/geld" class="kaart flex flex-col gap-3 p-5" data-zin="geld" data-naam="<?= e($target->name) ?>" data-confirm="Verander je het geld of de kristallen van <?= e($target->name) ?>?">
    <h2 class="kop text-xl">Geld en <b>kristallen</b></h2>
    <?= csrf_field() ?><input type="hidden" name="once" value="<?= e($once) ?>">
    <?= partial('pages/beheer/deel-kant') ?>
    <div class="grid grid-cols-2 gap-3">
      <div><label class="veld-label" for="cash">Bedrag</label><input class="veld" id="cash" name="cash" inputmode="numeric" autocomplete="off" placeholder="0" value="<?= e(old('cash')) ?>"></div>
      <div><label class="veld-label" for="crystals">Kristallen</label><input class="veld" id="crystals" name="crystals" inputmode="numeric" autocomplete="off" placeholder="0" value="<?= e(old('crystals')) ?>"></div>
    </div>
    <div><label class="veld-label" for="reason-geld">Waarom</label><input class="veld" id="reason-geld" name="reason" required minlength="3" maxlength="150" value="<?= e(old('reason')) ?>" placeholder="De speler krijgt dit te lezen"></div>
    <button class="knop mt-auto">Bevestigen</button>
  </form>

  <form method="post" action="/beheer/speler/<?= $target->id ?>/voorwerp" class="kaart flex flex-col gap-3 p-5" data-zin="voorwerp" data-naam="<?= e($target->name) ?>" data-confirm="Verander je de inventaris van <?= e($target->name) ?>?">
    <h2 class="kop text-xl">Een <b>voorwerp</b></h2>
    <?= csrf_field() ?><input type="hidden" name="once" value="<?= e($once) ?>">
    <?= partial('pages/beheer/deel-kant') ?>
    <div class="grid grid-cols-[minmax(0,1fr)_6rem] gap-3">
      <div><label class="veld-label" for="item">Voorwerp</label>
        <select class="veld" id="item" name="item" required>
          <option value="">Kies</option>
<?php foreach ($choices as $type => $list): ?>
          <optgroup label="<?= e($type) ?>">
<?php foreach ($list as $id => $name): ?>
            <option value="<?= $id ?>" <?= old('item') === (string) $id ? 'selected' : '' ?>><?= e($name) ?></option>
<?php endforeach ?>
          </optgroup>
<?php endforeach ?>
        </select>
      </div>
      <div><label class="veld-label" for="quantity">Aantal</label><input class="veld" id="quantity" name="quantity" inputmode="numeric" autocomplete="off" value="<?= e(old('quantity') ?: '1') ?>"></div>
    </div>
    <div><label class="veld-label" for="reason-ding">Waarom</label><input class="veld" id="reason-ding" name="reason" required minlength="3" maxlength="150" value="<?= e(old('reason')) ?>" placeholder="De speler krijgt dit te lezen"></div>
    <button class="knop mt-auto">Bevestigen</button>
  </form>
</div>
<?php endif ?>

<section class="kaart mt-4 overflow-hidden">
  <h2 class="kop kaart-kop">Wat <?= e($target->name) ?> <b>bij heeft</b></h2>
<?php if ($items === []): ?>
  <p class="p-4 text-ash">Niets.</p>
<?php endif ?>
  <ul class="sm:grid sm:grid-cols-2">
<?php foreach ($items as ['item' => $item, 'quantity' => $quantity, 'worn' => $worn]): ?>
    <li class="rij flex items-center gap-3"><?= icon($item->icon, 'size-5 text-blood-400') ?><span class="min-w-0 flex-1"><b class="text-white"><?= e($item->name) ?></b><span class="block text-sm text-ash"><?= $worn !== '' ? 'Gedragen als ' . e(lcfirst($worn)) : num($quantity) . ' stuks' ?></span></span></li>
<?php endforeach ?>
  </ul>
</section>
