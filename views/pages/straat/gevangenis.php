<?php

/**
 * De gevangenis: wie zit vast.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

use App\Game\{Duration, Jail};

/**
 * @var App\Game\Player    $player
 * @var list<array>        $inmates
 * @var App\Core\Pager     $pager
 * @var string|null        $bustLock
 */
$bail = Jail::bail($player->level);
$energy = config('straat.jail.bust_energy');
?>
<?= partial('pages/straat/_tabs', ['group' => 'tralies']) ?>
<?= partial('partials/page-head', [
    'title' => 'Gevangenis',
    'intro' => "Bevrijd iemand voor {$energy} energie, of betaal de borg. Mislukt een bevrijding, dan zit je zelf vast.",
    'image' => 'cel',
    'tiles' => [
        ['Opgesloten', num($pager->total), 'lock'],
        ['Jouw energie', num($player->energy) . ' van ' . num($player->energyMax), 'zap'],
    ],
]) ?>

<?php if ($player->jailSeconds > 0): ?>
<section class="kaart-rood mb-5 p-5">
  <h2 class="kop text-xl">Jij zit <b>vast</b></h2>
  <p class="mt-1 text-bone/90">Nog <b class="text-white"><?= Duration::text($player->jailSeconds) ?></b>. Wacht tot je straf erop zit, hoop op een vriend of betaal je borg. Trainen in de sportschool kan ook hier, maar het levert maar de helft op.</p>
  <div class="mt-4 grid gap-3 sm:flex">
<?php if ($player->cash >= $bail): ?>
    <form method="post" action="/gevangenis/<?= rawurlencode($player->name) ?>/borg" <?= $bail > 10000 ? 'data-confirm="Betaal je ' . cash($bail) . ' borg voor jezelf?"' : '' ?>><?= csrf_field() ?><button class="knop w-full"><?= icon('banknote') ?> Betaal <?= cash($bail) ?> borg</button></form>
<?php else: ?>
    <p class="knop-slot"><?= icon('lock', 'size-4') ?>Borg <?= cash($bail) ?>, nog <?= cash($bail - $player->cash) ?> nodig</p>
<?php endif ?>
    <a href="/sportschool" class="knop-zacht"><?= icon('dumbbell') ?> Ga trainen</a>
  </div>
</section>
<?php endif ?>

<?php if ($inmates === []): ?>
<?= partial('partials/empty', ['icon' => 'lock-open', 'text' => 'De cellen staan leeg. Niemand is vandaag tegen de lamp gelopen.']) ?>
<?php else: ?>
<section class="kaart overflow-hidden">
  <h2 class="kop kaart-kop">Achter <b>tralies</b></h2>
  <ul>
<?php foreach ($inmates as $row):
    $self = (int) $row['user_id'] === $player->id;
    $cost = Jail::bail((int) $row['level']);
    $chance = Jail::chance($player, (int) $row['level']);
    $path = '/gevangenis/' . rawurlencode($row['username']);
?>
    <li class="rij grid gap-3 md:grid-cols-[minmax(0,1fr)_auto] md:items-center">
      <div class="flex min-w-0 items-start gap-3">
        <img src="<?= e(avatar($row['avatar'])) ?>" alt="" class="size-11 rounded-full">
        <div class="min-w-0">
          <p><?= player_link($row['username']) ?> <span class="text-sm text-ash">level <?= num($row['level']) ?><?= $row['gang'] !== null ? ', ' . e($row['gang']) : '' ?></span></p>
          <p class="text-ash"><?= e($row['jail_reason'] ?: 'Opgepakt') ?></p>
          <p class="text-sm text-ash">Nog <b class="text-bone"><?= Duration::text(strtotime($row['jail_until']) - time()) ?></b></p>
        </div>
      </div>
<?php if (!$self): ?>
      <div class="grid gap-2 sm:grid-cols-2">
<?php if ($bustLock === null): ?>
        <form method="post" action="<?= e($path) ?>/bevrijden"><?= csrf_field() ?><button class="knop w-full"><?= icon('lock-open', 'size-4') ?> Bevrijden (<?= $chance ?>%)</button></form>
<?php else: ?>
        <p class="knop-slot"><?= icon('lock', 'size-4') ?><?= e($bustLock) ?></p>
<?php endif ?>
<?php if ($player->blocked !== null): ?>
        <p class="knop-slot"><?= icon('lock', 'size-4') ?>Borg kan nu niet</p>
<?php elseif ($player->cash >= $cost): ?>
        <form method="post" action="<?= e($path) ?>/borg" <?= $cost > 10000 ? 'data-confirm="Betaal je ' . cash($cost) . ' borg voor ' . e($row['username']) . '?"' : '' ?>><?= csrf_field() ?><button class="knop-zacht w-full"><?= icon('banknote', 'size-4') ?> Borg <?= cash($cost) ?></button></form>
<?php else: ?>
        <p class="knop-slot"><?= icon('lock', 'size-4') ?>Borg <?= cash($cost) ?></p>
<?php endif ?>
      </div>
<?php endif ?>
    </li>
<?php endforeach ?>
  </ul>
</section>
<?= $pager->links() ?>
<p class="mt-4 text-sm text-ash">Je kans stijgt met elke misdaad die je pleegt en daalt met het level van de gevangene. Bij een mislukking zit je per level van de gevangene <?= num(config('straat.jail.caught_per_level')) ?> minuten vast, hoogstens <?= num(config('straat.jail.caught_max')) ?>.</p>
<?php endif ?>
