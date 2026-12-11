<?php

/**
 * Het huis van iemand in brand steken.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

use App\Game\Duration;

/**
 * @var App\Game\Player    $player
 * @var App\Game\Target    $target
 * @var string|null        $lock
 * @var int                $chance
 * @var int                $cost
 * @var int                $protected
 */
$url = rawurlencode($target->name);
$jail = implode(' tot ', config('straat.arson.jail_minutes'));
$burn = implode(' tot ', config('straat.arson.burn_minutes'));
$confirm = "Steek je het huis van {$target->name} in brand voor " . cash($cost) . ' en ' . config('straat.arson.energy') . ' energie?' . ($protected > 0 ? ' Je eigen bescherming als nieuwe speler vervalt dan.' : '');
?>
<?= partial('pages/straat/_tabs', ['group' => 'vechten']) ?>
<?= partial('partials/page-head', [
    'title' => 'Brandstichting',
    'intro' => "{$target->name} woont in: {$target->house}. Een beetje benzine en het staat in lichterlaaie.",
    'image' => 'vastgoed',
    'tiles' => [
        ['Slaagkans', "{$chance}%", 'flame'],
        ['Benzine', cash($cost), 'fuel'],
        ['Energie', num(config('straat.arson.energy')), 'zap'],
        ['Minuten cel', str_replace(' tot ', '-', $jail), 'lock'],
    ],
]) ?>

<section class="kaart p-5">
  <h2 class="kop text-xl">Het plan voor <b><?= e($target->name) ?></b></h2>
  <ul class="mt-3 grid gap-2 text-ash">
    <li class="flex items-start gap-2.5"><?= icon('check', 'mt-1 size-4 text-money') ?><span>Lukt het, dan verliest je doelwit de helft van de wil. Trainen en misdaden gaan dan een tijdje slechter. Het huis zelf wordt hersteld.</span></li>
    <li class="flex items-start gap-2.5"><?= icon('lock', 'mt-1 size-4 text-blood-400') ?><span>Mislukt het, dan zit je <?= $jail ?> minuten in de cel of lig je <?= $burn ?> minuten met brandwonden in het ziekenhuis.</span></li>
    <li class="flex items-start gap-2.5"><?= icon('star', 'mt-1 size-4 text-gold') ?><span>Hoe meer misdaden je pleegt, hoe groter je kans. Een hoog level van je doelwit maakt het lastiger.</span></li>
  </ul>
<?php if ($lock === null): ?>
  <form method="post" action="/brandstichting/<?= $url ?>" class="mt-4" data-confirm="<?= e($confirm) ?>"><?= csrf_field() ?><button class="knop w-full sm:w-auto"><?= icon('flame') ?> Steek het in brand</button></form>
<?php else: ?>
  <p class="knop-slot mt-4 w-full sm:w-auto"><?= icon('lock', 'size-4') ?><?= e($lock) ?></p>
<?php endif ?>
</section>
<div class="mt-5"><a href="/aanvallen/<?= $url ?>" class="knop-zacht"><?= icon('swords', 'size-4') ?> Liever aanvallen</a></div>
