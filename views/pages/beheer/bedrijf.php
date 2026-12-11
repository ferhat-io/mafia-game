<?php

/**
 * Een bedrijf in het beheer.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player $player
 * @var App\Game\Company $company
 * @var list<array> $members
 * @var list<array> $logs
 * @var list<App\Game\Admin\Field> $fields
 * @var string $once
 */

use App\Game\Admin\Rights;

?>
<?= partial('partials/page-head', ['title' => $company->name, 'intro' => "{$company->type} van {$company->director}, {$company->days} dagen oud.", 'tiles' => [['In de kas', cash($company->cash), 'vault'], ['Nog te betalen loon', cash($company->owed), 'banknote'], ['Klanten vannacht', num($company->customers), 'users'], ['Sterren', num($company->stars) . ' van 5', 'star']]]) ?>
<div class="mb-4 flex flex-wrap gap-2"><a href="/beheer/bedrijven" class="knop-zacht"><?= icon('arrow-left', 'size-4') ?> Bedrijven</a><a href="/bedrijf/<?= $company->id ?>" class="knop-zacht"><?= icon('eye', 'size-4') ?> Pagina bekijken</a></div>
<div class="grid grid-cols-[minmax(0,1fr)] gap-4 md:grid-cols-2">
  <?= partial('pages/beheer/deel-kas', ['action' => "/beheer/bedrijf/{$company->id}/kas", 'hasCrystals' => false, 'name' => $company->name, 'once' => $once]) ?>
  <section class="kaart overflow-hidden">
    <h2 class="kop kaart-kop">Wie er <b>werkt</b></h2>
    <ul class="max-h-96 overflow-y-auto">
      <li class="rij"><a href="/beheer/speler/<?= $company->directorId ?>" class="font-semibold text-white hover:underline"><?= e($company->director) ?></a><p class="text-sm text-ash">Directeur</p></li>
<?php foreach ($members as $member): ?>
      <li class="rij"><a href="/beheer/speler/<?= (int) $member['user_id'] ?>" class="font-semibold text-white hover:underline"><?= e($member['username']) ?></a><p class="text-sm text-ash"><?= e($member['rank_name']) ?>, <?= cash($member['wage']) ?> per dag</p></li>
<?php endforeach ?>
    </ul>
  </section>
  <form method="post" action="/beheer/bedrijf/<?= $company->id ?>/gegevens" class="kaart grid grid-cols-[minmax(0,1fr)] content-start gap-4 p-5 sm:grid-cols-2 md:col-span-2">
    <?= csrf_field() ?><input type="hidden" name="kept" value="1">
    <h2 class="kop text-xl sm:col-span-full">De <b>gegevens</b></h2>
<?php foreach ($fields as $field): ?>
    <?= partial('pages/beheer/deel-veld', ['field' => $field, 'value' => $company->{$field->name}]) ?>
<?php endforeach ?>
    <div class="sm:col-span-full"><button class="knop max-sm:w-full"><?= icon('save', 'size-4') ?> Bewaren</button></div>
  </form>
  <section class="kaart overflow-hidden md:col-span-2">
    <h2 class="kop kaart-kop">Wat er <b>gebeurde</b></h2>
<?php if ($logs === []): ?>
    <p class="p-4 text-ash">Nog niets.</p>
<?php endif ?>
    <ul>
<?php foreach ($logs as $log): ?>
      <li class="rij break-words"><?= e($log['message']) ?><span class="block text-sm text-ash"><?= day($log['created_at']) ?></span></li>
<?php endforeach ?>
    </ul>
  </section>
<?php if (Rights::can($player, 'delete')): ?>
  <div class="md:col-span-2"><?= partial('pages/beheer/deel-weg', ['action' => "/beheer/bedrijf/{$company->id}/sluiten", 'button' => 'Bedrijf sluiten', 'name' => $company->name, 'text' => 'Eerst wordt het achterstallige loon betaald, de rest van de kas gaat naar de directeur. Alle werknemers zijn hun werk kwijt.', 'ask' => true]) ?></div>
<?php endif ?>
</div>
