<?php

/**
 * Een bende in het beheer.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player $player
 * @var App\Game\Gang $gang
 * @var list<array> $members
 * @var list<array> $wars
 * @var list<array> $events
 * @var list<App\Game\Admin\Field> $fields
 * @var string $once
 */

use App\Game\Admin\Rights;

?>
<?= partial('partials/page-head', ['title' => $gang->title(), 'intro' => 'Opgericht op ' . day($gang->createdAt) . '. Leider: ' . ($gang->leader ?? 'niemand') . '.', 'tiles' => [['In de kas', cash($gang->cash), 'vault'], ['Kristallen', num($gang->crystals), 'gem'], ['Respect', num($gang->respect), 'trophy'], ['Leden', num($gang->size) . ' van ' . num($gang->capacity), 'users']]]) ?>
<div class="mb-4 flex flex-wrap gap-2"><a href="/beheer/bendes" class="knop-zacht"><?= icon('arrow-left', 'size-4') ?> Bendes</a><a href="/bende/<?= $gang->id ?>" class="knop-zacht"><?= icon('eye', 'size-4') ?> Pagina bekijken</a></div>
<div class="grid grid-cols-[minmax(0,1fr)] gap-4 md:grid-cols-2">
  <?= partial('pages/beheer/deel-kas', ['action' => "/beheer/bende/{$gang->id}/kas", 'hasCrystals' => true, 'name' => $gang->name, 'once' => $once]) ?>
  <section class="kaart overflow-hidden">
    <h2 class="kop kaart-kop">De <b>leden</b></h2>
    <ul class="max-h-96 overflow-y-auto">
<?php foreach ($members as $member): ?>
      <li class="rij"><a href="/beheer/speler/<?= $member['id'] ?>" class="font-semibold text-white hover:underline"><?= e($member['name']) ?></a><p class="text-sm text-ash"><?= $member['role'] ?>, level <?= num($member['level']) ?>, <?= num($member['days']) ?> <?= $member['days'] === 1 ? 'dag' : 'dagen' ?> lid</p></li>
<?php endforeach ?>
    </ul>
<?php if ($members === []): ?>
    <p class="p-4 text-ash">Deze bende heeft geen leden meer.</p>
<?php endif ?>
  </section>

  <form method="post" action="/beheer/bende/<?= $gang->id ?>/gegevens" class="kaart grid grid-cols-[minmax(0,1fr)] content-start gap-4 p-5 sm:grid-cols-2 md:col-span-2">
    <?= csrf_field() ?><input type="hidden" name="kept" value="1">
    <h2 class="kop text-xl sm:col-span-full">De <b>gegevens</b></h2>
<?php foreach ($fields as $field): ?>
    <?= partial('pages/beheer/deel-veld', ['field' => $field, 'value' => $gang->{$field->name}]) ?>
<?php endforeach ?>
    <div class="sm:col-span-full"><button class="knop max-sm:w-full"><?= icon('save', 'size-4') ?> Bewaren</button></div>
  </form>

  <section class="kaart overflow-hidden">
    <h2 class="kop kaart-kop">Lopende <b>oorlogen</b></h2>
<?php if ($wars === []): ?>
    <p class="p-4 text-ash">Geen oorlog.</p>
<?php endif ?>
    <ul>
<?php foreach ($wars as $war): ?>
      <li class="rij grid gap-2"><p>Tegen <b class="text-white"><?= e($war['enemy']) ?></b></p>
        <form method="post" action="/beheer/oorlog/<?= (int) $war['id'] ?>/stoppen" class="grid" data-confirm="Stop je deze oorlog zonder winnaar?"><?= csrf_field() ?><input type="hidden" name="back" value="<?= $gang->id ?>"><button class="knop-zacht"><?= icon('flag', 'size-4') ?> Oorlog stoppen</button></form></li>
<?php endforeach ?>
    </ul>
  </section>
  <section class="kaart overflow-hidden">
    <h2 class="kop kaart-kop">Wat er <b>gebeurde</b></h2>
<?php if ($events === []): ?>
    <p class="p-4 text-ash">Nog niets.</p>
<?php endif ?>
    <ul>
<?php foreach ($events as $event): ?>
      <li class="rij flex items-start gap-3"><?= icon($event['icon'], 'mt-1 size-4 text-gold') ?><p class="min-w-0 flex-1 break-words"><?= e($event['message']) ?><span class="block text-sm text-ash"><?= day($event['created_at']) ?></span></p></li>
<?php endforeach ?>
    </ul>
  </section>
<?php if (Rights::can($player, 'delete')): ?>
  <div class="md:col-span-2"><?= partial('pages/beheer/deel-weg', ['action' => "/beheer/bende/{$gang->id}/opheffen", 'button' => 'Bende opheffen', 'name' => $gang->name, 'text' => 'De kas wordt verdeeld onder de leden, de wapenkamer gaat naar de leider. Alle leden krijgen een melding.', 'ask' => true]) ?></div>
<?php endif ?>
</div>
