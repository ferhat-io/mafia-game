<?php

/**
 * Het ziekenhuis: wie ligt er, en jezelf laten oplappen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

use App\Game\{Duration, Hospital};

/**
 * @var App\Game\Player                                    $player
 * @var list<array>                                        $patients
 * @var App\Core\Pager                                     $pager
 * @var list<array{item: App\Game\Item, quantity: int}>    $medicine
 * @var int                                                $doctor
 */
$lies = $player->hospitalSeconds > 0;
$hurt = $lies || $player->health < $player->healthMax;
?>
<?= partial('pages/straat/_tabs', ['group' => 'tralies']) ?>
<?= partial('partials/page-head', [
    'title' => 'Ziekenhuis',
    'intro' => $lies ? 'Je ligt hier tot je genezen bent. Een verband of de dokter maakt het korter.' : 'Hier komt iedereen terecht die een gevecht verliest.',
    'image' => 'ziekenhuis',
    'tiles' => [
        $lies ? ['Nog te liggen', Duration::text($player->hospitalSeconds), 'clock'] : ['Patiënten', num($pager->total), 'bed'],
        ['Jouw leven', num($player->health) . ' van ' . num($player->healthMax), 'heart'],
    ],
]) ?>

<div class="grid gap-5 <?= $lies ? 'md:grid-cols-2' : '' ?>">
<?php if ($lies): ?>
  <section class="kaart-rood flex flex-col p-5">
    <h2 class="kop text-xl">De <b>dokter</b></h2>
    <p class="mt-2 text-bone/90">Voor genoeg geld naait hij je meteen dicht en sta je weer buiten. Hoe langer je wacht, hoe goedkoper het wordt.</p>
    <div class="mt-auto pt-4">
<?php if ($player->cash >= $doctor): ?>
      <form method="post" action="/ziekenhuis/dokter" <?= $doctor > 10000 ? 'data-confirm="Betaal je de dokter ' . cash($doctor) . ' om meteen buiten te zijn?"' : '' ?>><?= csrf_field() ?><button class="knop w-full"><?= icon('stethoscope') ?> Betaal <?= cash($doctor) ?></button></form>
<?php else: ?>
      <p class="knop-slot w-full"><?= icon('lock', 'size-4') ?><?= cash($doctor) ?>, nog <?= cash($doctor - $player->cash) ?> nodig</p>
<?php endif ?>
    </div>
  </section>
<?php endif ?>

  <section class="kaart p-5">
    <h2 class="kop text-xl">Zelf <b>oplappen</b></h2>
<?php if ($medicine === []): ?>
    <p class="mt-2 text-ash">Je hebt geen medische spullen op zak. Een verband of een EHBO-kist geeft je leven terug en maakt je verblijf hier korter.</p>
    <a href="/winkels" class="knop-zacht mt-4 w-full"><?= icon('store') ?> Naar de winkels</a>
<?php else: ?>
    <p class="mt-2 text-ash"><?= $hurt ? 'Gebruik wat je op zak hebt.' : 'Je bent kerngezond. Dit hou je beter bij voor later.' ?></p>
    <div class="mt-4 grid gap-3">
<?php foreach ($medicine as ['item' => $item, 'quantity' => $quantity]): ?>
      <div class="tegel grid gap-3 p-4 sm:grid-cols-[1fr_auto] sm:items-center">
        <p><b><?= e($item->name) ?></b> <span class="text-ash">x <?= num($quantity) ?></span><span class="block text-sm text-ash"><?= e(ucfirst($item->power())) ?><?= $lies ? ' en ' . Hospital::minutes($item) . ' min vroeger buiten' : '' ?></span></p>
<?php if ($hurt): ?>
        <form method="post" action="/ziekenhuis/<?= $item->id ?>"><?= csrf_field() ?><button class="knop-zacht w-full"><?= icon('bandage') ?> Gebruiken</button></form>
<?php else: ?>
        <p class="knop-slot"><?= icon('lock', 'size-4') ?>Niet nodig</p>
<?php endif ?>
      </div>
<?php endforeach ?>
    </div>
<?php endif ?>
  </section>
</div>

<section class="kaart mt-5 overflow-hidden">
  <h2 class="kop kaart-kop">Wie ligt <b>hier</b></h2>
<?php if ($patients === []): ?>
  <p class="px-4 py-8 text-center text-ash">Alle bedden zijn vrij. Iedereen is gezond.</p>
<?php else: ?>
  <ul>
<?php foreach ($patients as $row): ?>
    <li class="rij flex items-start gap-3">
      <img src="<?= e(avatar($row['avatar'])) ?>" alt="" class="size-11 rounded-full">
      <div class="min-w-0">
        <p><?= player_link($row['username']) ?> <span class="text-sm text-ash">level <?= num($row['level']) ?><?= $row['gang'] !== null ? ', ' . e($row['gang']) : '' ?></span></p>
        <p class="text-ash"><?= e($row['hospital_reason'] ?: 'Gewond') ?></p>
        <p class="text-sm text-ash">Nog <b class="text-bone"><?= Duration::text(strtotime($row['hospital_until']) - time()) ?></b></p>
      </div>
    </li>
<?php endforeach ?>
  </ul>
<?php endif ?>
</section>
<?= $pager->links() ?>
