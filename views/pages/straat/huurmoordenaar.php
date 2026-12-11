<?php

/**
 * Een huurmoordenaar op iemand afsturen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

use App\Game\{Duration, HitJob};

/**
 * @var App\Game\Player         $player
 * @var string                  $name
 * @var App\Game\Target|null    $target
 * @var string|null             $lock
 * @var int                     $protected
 * @var list<array>             $jobs
 */
[$low, $high] = config('straat.hit.minutes');
$warn = $protected > 0 ? ' Je eigen bescherming als nieuwe speler vervalt dan.' : '';
?>
<?= partial('pages/straat/_tabs', ['group' => 'vechten']) ?>
<?= partial('partials/page-head', [
    'title' => 'Huurmoordenaar',
    'intro' => "Te sterk om zelf aan te vallen? Iemand anders doet het voor geld. Je doelwit ligt {$low} tot {$high} minuten in het ziekenhuis, waar het ook zit.",
    'image' => 'misdaad',
    'tiles' => [
        ['Prijs per level', cash(config('straat.hit.per_level')), 'crosshair'],
        ['Anoniem blijven', '+' . cash(config('straat.hit.anonymous')), 'venetian-mask'],
    ],
]) ?>

<section class="kaart p-5">
  <h2 class="kop text-xl">Kies je <b>doelwit</b></h2>
  <form method="get" action="/huurmoordenaar" class="mt-3 grid gap-3 sm:grid-cols-[1fr_auto] sm:items-end">
    <div><label class="veld-label" for="naam">Naam van de speler</label><input class="veld" id="naam" name="naam" maxlength="20" required value="<?= e($name) ?>" autocomplete="off"></div>
    <button class="<?= $target === null ? 'knop' : 'knop-zacht' ?>"><?= icon('search') ?> Toon de prijs</button>
  </form>
<?php if ($name !== '' && $target === null): ?>
  <p class="mt-3 text-gold">Niemand heet hier <?= e($name) ?>. Kijk de naam nog eens na.</p>
<?php endif ?>
</section>

<?php if ($target !== null): ?>
<section class="kaart-rood mt-5 p-5">
  <h2 class="kop text-xl">De klus: <b><?= e($target->name) ?></b></h2>
  <p class="mt-1 text-bone/90">Level <?= num($target->level) ?>. Heeft <?= e($target->name) ?> een lijfwacht, dan mislukt de klus en ben je je geld kwijt.</p>
<?php if ($lock !== null): ?>
  <p class="knop-slot mt-4 w-full"><?= icon('lock', 'size-4') ?><?= e($lock) ?></p>
<?php else: ?>
  <div class="mt-4 grid gap-3 md:grid-cols-2">
<?php foreach ([
    [false, 'In jouw naam', $target->name . ' krijgt te horen dat jij het was.', 'crosshair'],
    [true, 'Anoniem', 'Niemand komt te weten wie betaalde.', 'venetian-mask'],
] as [$anonymous, $label, $text, $icon]): $cost = HitJob::cost($target->level, $anonymous); ?>
    <form method="post" action="/huurmoordenaar" class="flex flex-col rounded-ui bg-black/55 p-4" data-confirm="Betaal je <?= cash($cost) ?> om <?= e($target->name) ?> te laten neerschieten?<?= $warn ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="naam" value="<?= e($target->name) ?>">
      <input type="hidden" name="anoniem" value="<?= $anonymous ? '1' : '0' ?>">
      <p class="mb-4"><b class="flex items-center gap-2"><?= icon($icon, 'size-4 text-blood-400') ?><?= $label ?></b><span class="text-bone/90"><?= e($text) ?></span></p>
<?php if ($player->cash >= $cost): ?>
      <button class="knop mt-auto w-full">Betaal <?= cash($cost) ?></button>
<?php else: ?>
      <p class="knop-slot mt-auto w-full"><?= icon('lock', 'size-4') ?><?= cash($cost) ?>, nog <?= cash($cost - $player->cash) ?> nodig</p>
<?php endif ?>
    </form>
<?php endforeach ?>
  </div>
<?php endif ?>
</section>
<?php endif ?>

<?php if ($jobs !== []): ?>
<section class="kaart mt-5 overflow-hidden">
  <h2 class="kop kaart-kop">Jouw <b>opdrachten</b></h2>
  <ul>
<?php foreach ($jobs as $job): ?>
    <li class="rij"><?= player_link($job['username']) ?> <?= (int) $job['minutes'] === 0 ? 'werd gered door een lijfwacht' : 'ging voor ' . num($job['minutes']) . ' minuten naar het ziekenhuis' ?><span class="block text-sm text-ash"><?= cash($job['cost']) ?><?= $job['is_anonymous'] ? ', anoniem' : '' ?>, <?= e(day($job['created_at'])) ?></span></li>
<?php endforeach ?>
  </ul>
</section>
<?php endif ?>
