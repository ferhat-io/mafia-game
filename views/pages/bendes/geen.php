<?php

/**
 * Je zit nog niet in een bende: oprichten of solliciteren.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player      $player
 * @var list<array>          $applications
 * @var list<App\Game\Gang>  $gangs
 */

$price = (int) config('bendes.price');
$short = $price - $player->cash;
$max = (int) config('bendes.max_applications');
$pending = array_column($applications, null, 'gang_id');
?>
<?= partial('partials/page-head', ['title' => 'Bende', 'intro' => 'Een gedeelde kas, klussen waar je alleen niet aan begint en oorlog met wie in de weg staat.', 'image' => 'gangster', 'tiles' => [
    ['Een bende oprichten', cash($price), 'flag'],
    ['Jouw sollicitaties', count($applications) . " van {$max}", 'user-plus'],
]]) ?>
<?= partial('pages/bendes/_tabs') ?>

<div class="grid gap-4 md:grid-cols-2">
  <section class="kaart-rood flex flex-col p-5">
    <h2 class="kop text-xl">Zelf een bende <b>oprichten</b></h2>
    <p class="mt-1 text-bone/85">Jij wordt de leider. Je begint met <?= config('bendes.capacity_start') ?> plaatsen en <?= num(config('bendes.respect_start')) ?> respect.</p>
    <form method="post" action="/bende/oprichten" class="mt-4 flex flex-1 flex-col gap-3">
      <?= csrf_field() ?>
      <div>
        <label class="veld-label" for="name">Naam van de bende</label>
        <input class="veld" id="name" name="name" required minlength="3" maxlength="<?= config('bendes.name_max') ?>" value="<?= e(old('name')) ?>">
      </div>
      <div>
        <label class="veld-label" for="tag">Teken, hoogstens <?= config('bendes.tag_max') ?> letters</label>
        <input class="veld uppercase placeholder:normal-case" id="tag" name="tag" maxlength="<?= config('bendes.tag_max') ?>" pattern="[A-Za-z0-9]*" value="<?= e(old('tag')) ?>" placeholder="Mag leeg blijven">
      </div>
      <div class="flex flex-1 flex-col">
        <label class="veld-label" for="description">Waar staan jullie voor?</label>
        <textarea class="veld flex-1 py-2" id="description" name="description" rows="4" maxlength="<?= config('bendes.description_max') ?>"><?= e(old('description')) ?></textarea>
      </div>
<?php if ($short > 0): ?>
      <p class="knop-slot w-full"><?= icon('lock', 'size-4') ?>Nog <?= cash($short) ?> nodig</p>
<?php else: ?>
      <button class="knop w-full"><?= icon('flag') ?> Oprichten voor <?= cash($price) ?></button>
<?php endif ?>
    </form>
  </section>

  <section class="kaart flex flex-col">
    <h2 class="kop kaart-kop">Bij een bende <b>gaan</b></h2>
<?php if ($gangs === []): ?>
    <p class="px-4 py-3 text-ash">Er is nog geen enkele bende in de stad. Jij kan de eerste zijn.</p>
<?php else: ?>
    <p class="px-4 pt-3 text-ash">Kies een bende en solliciteer. De leiding beslist.</p>
    <ul>
<?php foreach ($gangs as $gang): ?>
      <li class="rij">
        <a href="/bende/<?= $gang->id ?>" class="flex min-h-11 items-center gap-3 hover:underline">
          <?= icon('flag', 'size-5 text-blood-400') ?>
          <span class="min-w-0 flex-1"><b class="block break-words"><?= e($gang->title()) ?></b><span class="text-sm text-ash"><?= $gang->size ?> van <?= $gang->capacity ?> leden, <?= num($gang->respect) ?> respect<?= isset($pending[$gang->id]) ? ', sollicitatie loopt' : '' ?></span></span>
          <?= icon('chevron-right', 'size-5 text-ash') ?>
        </a>
      </li>
<?php endforeach ?>
    </ul>
    <div class="mt-auto p-4"><a href="/bendes" class="knop-zacht w-full">Alle bendes bekijken</a></div>
<?php endif ?>
  </section>
</div>

<?php if ($applications !== []): ?>
<section class="kaart mt-4">
  <h2 class="kop kaart-kop">Jouw <b>sollicitaties</b></h2>
  <ul>
<?php foreach ($applications as $application): ?>
    <li class="rij flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <p class="min-w-0"><a href="/bende/<?= $application['gang_id'] ?>" class="font-semibold text-white hover:underline"><?= e($application['name']) ?></a><span class="block text-sm text-ash">Verstuurd op <?= day($application['created_at']) ?></span></p>
      <form method="post" action="/bende/sollicitatie/<?= $application['id'] ?>/intrekken"><?= csrf_field() ?><button class="knop-zacht w-full">Intrekken</button></form>
    </li>
<?php endforeach ?>
  </ul>
</section>
<?php endif ?>
