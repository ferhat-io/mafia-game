<?php

/**
 * Een doelwit van dichtbij, met de knop om aan te vallen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

use App\Game\{Arson, Duration, HitJob};

/**
 * @var App\Game\Player       $player
 * @var App\Game\Target       $target
 * @var App\Game\Fighter      $me
 * @var string|null           $lock
 * @var array{string, string} $estimate
 * @var int                   $cost
 * @var array|null            $pending
 * @var int                   $protected
 */
$self = $target->id === $player->id;
$url = '/aanvallen/' . rawurlencode($target->name);
$confirm = $protected > 0 ? 'Je bent zelf nog ' . Duration::text($protected) . " beschermd. Val je {$target->name} aan, dan vervalt die bescherming." : '';
?>
<?= partial('pages/straat/_tabs', ['group' => 'vechten']) ?>
<?= partial('partials/page-head', [
    'title' => $self ? 'Dat ben jij' : $target->name,
    'intro' => ($target->gang === null ? 'Zit in geen enkele bende' : "Lid van {$target->gang}") . ($target->isOnline ? ' en is nu online.' : ' en is nu niet online.'),
    'image' => 'wapens',
    'tiles' => [
        ['Level', num($target->level), 'star'],
        ['Leven', $target->healthPercent . '%', 'heart'],
        ['Gewonnen', num($target->won), 'trophy'],
        ['Verloren', num($target->lost), 'skull'],
    ],
]) ?>

<div class="grid gap-5 md:grid-cols-2">
  <section class="kaart p-5">
    <h2 class="kop text-xl">Het <b>gevecht</b></h2>
    <p class="mt-2">Jouw inschatting van de tegenstander: <b class="<?= $estimate[1] ?>"><?= lcfirst($estimate[0]) ?></b></p>
    <div class="mt-4">
<?php if ($pending !== null): ?>
      <a href="/gevecht/<?= (int) $pending['id'] ?>" class="knop w-full whitespace-normal">Kies eerst wat je met <?= e($pending['defender']) ?> doet</a>
<?php elseif ($lock === null): ?>
      <form method="post" action="<?= e($url) ?>" <?= $confirm !== '' ? 'data-confirm="' . e($confirm) . '"' : '' ?>><?= csrf_field() ?><button class="knop w-full"><?= icon('swords') ?> Aanvallen</button></form>
<?php else: ?>
      <p class="knop-slot w-full"><?= icon('lock', 'size-4') ?><?= e($lock) ?></p>
<?php if ($lock === 'Draag eerst een wapen'): ?>
      <a href="/inventaris" class="knop-zacht mt-3 w-full">Naar je inventaris</a>
<?php endif ?>
<?php endif ?>
    </div>
    <ul class="mt-5 grid gap-2 text-ash">
      <li class="flex items-start gap-2.5"><?= icon('zap', 'mt-1 size-4 text-energy') ?><span>Kost <?= num($cost) ?> energie, de helft van wat je kan hebben.</span></li>
      <li class="flex items-start gap-2.5"><?= icon('trophy', 'mt-1 size-4 text-gold') ?><span>Win je, dan kies je: beroven, in elkaar slaan of achterlaten voor ervaring.</span></li>
      <li class="flex items-start gap-2.5"><?= icon('cross', 'mt-1 size-4 text-blood-400') ?><span>Verlies je, dan lig je <?= implode(' tot ', config('straat.fight.lost_minutes')) ?> minuten in het ziekenhuis en verlies je <?= round(config('straat.fight.lost_xp') * 100) ?>% van je ervaring.</span></li>
      <li class="flex items-start gap-2.5"><?= icon('shield', 'mt-1 size-4 text-will') ?><span>Een lijfwacht zie je niet vooraf. Heeft je doelwit er een, dan verlies je meteen.</span></li>
    </ul>
  </section>

  <section class="kaart flex flex-col p-5">
    <h2 class="kop text-xl">Wat jij <b>meebrengt</b></h2>
    <dl class="mt-3 grid grid-cols-2 gap-3">
<?php foreach ([
    ['Kracht', num($me->strength)],
    ['Snelheid', num($me->agility)],
    ['Verdediging', num($me->guard)],
    ['Leven', num($me->health) . ' / ' . num($me->healthMax)],
] as [$label, $value]): ?>
      <div class="tegel"><dd class="text-lg font-bold tabular-nums"><?= e($value) ?></dd><dt class="text-sm text-ash"><?= $label ?></dt></div>
<?php endforeach ?>
    </dl>
    <dl class="mt-4 grid gap-2">
      <div><dt class="text-sm text-ash">Wapen</dt><dd class="font-semibold"><?= e($me->weapons === [] ? 'Geen' : implode(' en ', $me->weapons)) ?></dd></div>
      <div><dt class="text-sm text-ash">Pantser</dt><dd class="font-semibold"><?= e($me->armor) ?></dd></div>
    </dl>
    <p class="mt-auto pt-4 text-ash">Kracht en je wapen maken je klappen harder. Verdediging en pantser vangen ze op. Wie sneller is, raakt vaker.</p>
  </section>
</div>

<?php if (!$self): ?>
<section class="kaart mt-5 p-5">
  <h2 class="kop text-xl">Of doe het <b>anders</b></h2>
  <div class="mt-3 grid gap-4 md:grid-cols-2">
    <div class="flex flex-col"><p class="mb-3 text-ash">Een huurmoordenaar vecht voor jou. Vanaf <?= cash(HitJob::cost($target->level, false)) ?>.</p><a href="/huurmoordenaar?naam=<?= rawurlencode($target->name) ?>" class="knop-zacht mt-auto"><?= icon('crosshair') ?> Huurmoordenaar</a></div>
    <div class="flex flex-col"><p class="mb-3 text-ash">Steek het huis in brand en neem de helft van de wil weg. Vanaf <?= cash(Arson::cost($target->level)) ?>.</p><a href="/brandstichting/<?= rawurlencode($target->name) ?>" class="knop-zacht mt-auto"><?= icon('flame') ?> Brandstichting</a></div>
  </div>
</section>
<?php endif ?>
