<?php

/**
 * De vechttent met vaste tegenstanders.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

/**
 * @var App\Game\Player                                           $player
 * @var list<array{App\Game\TentFighter, array{string, string}}>  $fighters
 * @var string|null                                               $lock
 * @var int                                                       $cost
 */
$open = array_filter($fighters, static fn (array $f): bool => !$f[0]->isBeaten);
$beaten = array_filter($fighters, static fn (array $f): bool => $f[0]->isBeaten);
?>
<?= partial('pages/straat/_tabs', ['group' => 'vechten']) ?>
<?= partial('partials/page-head', [
    'title' => 'Vechttent',
    'intro' => 'Versla elke vechter een keer en strijk de beloning op. Verlies je, dan lig je even in het ziekenhuis.',
    'image' => 'sportschool',
    'tiles' => [
        ['Verslagen', num(count($beaten)) . ' van ' . num(count($fighters)), 'trophy'],
        ['Energie per gevecht', num($cost), 'zap'],
    ],
]) ?>

<?php if ($lock === 'Draag eerst een wapen'): ?>
<section class="kaart mb-5 p-5">
  <p class="flex items-start gap-3"><?= icon('sword', 'mt-0.5 size-5 text-gold') ?><span>Met blote handen kom je de ring niet in. Koop een wapen en neem het in de hand.</span></p>
  <div class="mt-4 grid gap-3 sm:flex"><a href="/winkels" class="knop">Naar de winkels</a><a href="/inventaris" class="knop-zacht">Naar je inventaris</a></div>
</section>
<?php endif ?>

<?php if ($open === []): ?>
<?= partial('partials/empty', ['icon' => 'trophy', 'text' => 'Je hebt iedereen in de tent verslagen. Niemand durft nog tegen jou in de ring.', 'href' => '/ladder', 'label' => 'Naar de vechtladder']) ?>
<?php endif ?>
<div class="grid gap-4 md:grid-cols-2">
<?php foreach ($open as [$fighter, $estimate]): ?>
  <section class="kaart flex flex-col p-5">
    <h2 class="text-xl"><?= e($fighter->name) ?></h2>
    <p class="text-sm text-ash">Level <?= num($fighter->level) ?>, vecht met <?= e($fighter->weapon) ?></p>
    <p class="mt-2 text-bone/85"><?= e($fighter->description) ?></p>
    <dl class="my-4 grid grid-cols-2 gap-2">
      <div class="tegel"><dd class="font-bold text-money"><?= cash($fighter->reward) ?></dd><dt class="text-sm text-ash">Beloning, met <?= num($fighter->xp()) ?> ervaring</dt></div>
      <div class="tegel"><dd class="font-bold <?= $estimate[1] ?>"><?= $estimate[0] ?></dd><dt class="text-sm text-ash">Jouw inschatting</dt></div>
    </dl>
<?php if ($lock !== null): ?>
    <p class="knop-slot mt-auto w-full"><?= icon('lock', 'size-4') ?><?= e($lock) ?></p>
<?php else: ?>
    <form method="post" action="/vechttent/<?= $fighter->id ?>" class="mt-auto"><?= csrf_field() ?><button class="knop w-full"><?= icon('swords') ?> Uitdagen</button></form>
<?php endif ?>
  </section>
<?php endforeach ?>
</div>

<?php if ($beaten !== []): ?>
<section class="kaart mt-5 overflow-hidden">
  <h2 class="kop kaart-kop">Al <b>verslagen</b></h2>
  <ul>
<?php foreach ($beaten as [$fighter]): ?>
    <li class="rij flex items-start gap-3"><?= icon('check', 'mt-0.5 size-5 text-money') ?><span><b><?= e($fighter->name) ?></b><span class="block text-sm text-ash">Level <?= num($fighter->level) ?>, je kreeg <?= cash($fighter->reward) ?></span></span></li>
<?php endforeach ?>
  </ul>
</section>
<?php endif ?>
