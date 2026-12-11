<?php

/**
 * Stand, rol, VIP, naam en account van een speler aanpassen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player $player
 * @var App\Game\Player $target
 * @var bool $mine mag dit crewlid aan deze speler komen
 * @var array $account
 * @var array<string, list<App\Game\Admin\Field>> $fields
 * @var list<string> $oldNames
 */

use App\Game\Admin\Rights;
use App\Game\Role;

?>
<?= partial('pages/beheer/deel-dossier', ['player' => $player, 'target' => $target]) ?>
<?php if (!$mine): ?>
<p class="knop-slot w-full"><?= icon('lock', 'size-4') ?>Even hoog of hoger bij de crew</p>
<?php else: ?>
<form method="post" action="/beheer/speler/<?= $target->id ?>/stand" class="kaart-rood p-5">
  <?= csrf_field() ?><input type="hidden" name="kept" value="1">
  <h2 class="kop text-xl">De <b>stand</b></h2>
  <p class="mt-1 text-bone/85">Alleen wat je verandert, wordt bewaard. Voor geld en kristallen met een reden gebruik je beter Geven.</p>
<?php foreach ($fields as $head => $list): ?>
  <fieldset class="mt-5">
    <legend class="mb-2 font-serif text-lg text-gold"><?= e($head) ?></legend>
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
<?php foreach ($list as $field): ?>
      <?= partial('pages/beheer/deel-veld', ['field' => $field, 'value' => $target->{$field->name}, 'was' => true]) ?>
<?php endforeach ?>
    </div>
  </fieldset>
<?php endforeach ?>
  <button class="knop mt-5 max-sm:w-full" data-confirm="Pas je de stand van <?= e($target->name) ?> aan?"><?= icon('save', 'size-4') ?> Stand bewaren</button>
</form>

<div class="mt-4 grid grid-cols-[minmax(0,1fr)] gap-4 md:grid-cols-2">
  <form method="post" action="/beheer/speler/<?= $target->id ?>/rol" class="kaart flex flex-col gap-3 p-5" data-zin="rol" data-naam="<?= e($target->name) ?>" data-confirm="Verander je de rol van <?= e($target->name) ?>?">
    <?= csrf_field() ?>
    <h2 class="kop text-xl">De <b>rol</b></h2>
    <p class="text-bone/85">Een assistent straft en leest mee. Een secretaris geeft ook geld en schrijft nieuws. Een beheerder mag alles.</p>
    <label class="sr-only" for="role">Rol</label>
    <select class="veld mt-auto" id="role" name="role">
<?php foreach (Role::cases() as $role): ?>
<?php if ($role !== Role::Npc): ?>
      <option value="<?= $role->value ?>" <?= $role === $target->role ? 'selected' : '' ?>><?= e(Rights::label($role)) ?></option>
<?php endif ?>
<?php endforeach ?>
    </select>
    <button class="knop-zacht"><?= icon('shield', 'size-4') ?> Rol bewaren</button>
  </form>

  <section class="kaart flex flex-col gap-3 p-5">
    <h2 class="kop text-xl">De <b>VIP</b></h2>
    <p class="text-bone/85"><?= $target->isVip ? 'Loopt tot ' . day($target->vipUntil) . '. Nieuwe dagen komen erbij.' : 'Heeft nu geen VIP.' ?></p>
    <form method="post" action="/beheer/speler/<?= $target->id ?>/vip" class="mt-auto grid grid-cols-[minmax(0,1fr)_auto] gap-2"><?= csrf_field() ?>
      <label class="sr-only" for="days">Dagen</label>
      <input class="veld" id="days" name="days" type="number" inputmode="numeric" min="1" max="3650" value="30" required>
      <button class="knop-zacht"><?= icon('crown', 'size-4') ?> Dagen geven</button>
    </form>
<?php if ($target->isVip): ?>
    <form method="post" action="/beheer/speler/<?= $target->id ?>/vip" class="grid" data-confirm="Zet je de VIP van <?= e($target->name) ?> stop?"><?= csrf_field() ?><input type="hidden" name="stop" value="1"><button class="knop-zacht">VIP stopzetten</button></form>
<?php endif ?>
  </section>

  <section class="kaart flex flex-col gap-3 p-5">
    <h2 class="kop text-xl">De <b>naam</b></h2>
    <form method="post" action="/beheer/speler/<?= $target->id ?>/naam" class="grid grid-cols-[minmax(0,1fr)_auto] gap-2" data-confirm="Verander je de naam van <?= e($target->name) ?>? Inloggen gaat dan met de nieuwe naam."><?= csrf_field() ?>
      <label class="sr-only" for="name">Nieuwe naam</label>
      <input class="veld" id="name" name="name" required minlength="4" maxlength="20" autocomplete="off" autocapitalize="off" value="<?= e(old('name') ?: $target->name) ?>">
      <button class="knop-zacht">Veranderen</button>
    </form>
    <p class="mt-auto text-bone/85"><?= $oldNames === [] ? '' : 'Vroeger: ' . e(implode(', ', $oldNames)) . '. ' ?>Na vrijgeven kan de speler meteen een nieuwe naam kiezen<?= $oldNames === [] ? '' : ', en is de oude naam weer voor iedereen' ?>.</p>
    <form method="post" action="/beheer/speler/<?= $target->id ?>/naam/vrijgeven" class="grid"><?= csrf_field() ?><button class="knop-zacht"><?= icon('lock-open', 'size-4') ?> Naam vrijgeven</button></form>
  </section>

  <form method="post" action="/beheer/speler/<?= $target->id ?>/email" class="kaart flex flex-col gap-3 p-5" data-confirm="Verander je het e-mailadres van <?= e($target->name) ?>?">
    <?= csrf_field() ?>
    <h2 class="kop text-xl">Het <b>e-mailadres</b></h2>
    <p class="text-bone/85">Wie zijn wachtwoord vergeet, krijgt hier een link.</p>
    <label class="sr-only" for="email">E-mailadres</label>
    <input class="veld mt-auto" id="email" name="email" type="email" required maxlength="190" autocomplete="off" value="<?= e(old('email') ?: $account['email']) ?>">
    <button class="knop-zacht"><?= icon('at-sign', 'size-4') ?> E-mail bewaren</button>
  </form>
</div>
<div class="mt-4"><?= partial('pages/beheer/deel-weg', ['action' => "/beheer/speler/{$target->id}/verwijderen", 'button' => 'Account verwijderen', 'name' => $target->name, 'text' => 'Alles van deze speler verdwijnt: geld, voorwerpen, post en profiel. Een eigen bedrijf sluit, een eigen bende krijgt een nieuwe leider.', 'ask' => false]) ?></div>
<?php endif ?>
