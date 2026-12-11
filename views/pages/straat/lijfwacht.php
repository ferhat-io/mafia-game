<?php

/**
 * Een lijfwacht inhuren.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

use App\Game\{Bodyguard, Duration};

/**
 * @var App\Game\Player $player
 * @var list<int>       $hours
 */
$guard = $player->bodyguardSeconds;
?>
<?= partial('pages/straat/_tabs', ['group' => 'vechten']) ?>
<?= partial('partials/page-head', [
    'title' => 'Lijfwacht',
    'intro' => 'Wie je aanvalt, belandt meteen in het ziekenhuis. Ook een huurmoordenaar komt niet voorbij je lijfwacht.',
    'image' => 'gangster',
    'tiles' => [
        ['Bescherming', $guard > 0 ? 'Nog ' . Duration::text($guard) : 'Geen', 'shield'],
        ['Prijs per uur', cash(Bodyguard::cash($player, 1)), 'banknote'],
    ],
]) ?>

<div class="grid gap-4 md:grid-cols-3">
<?php foreach ($hours as $hour): $cash = Bodyguard::cash($player, $hour); $crystals = Bodyguard::crystals($hour); $until = day(date('Y-m-d H:i:s', time() + $guard + $hour * 3600)); ?>
  <section class="kaart flex flex-col p-5">
    <h2 class="flex items-center gap-2.5 text-xl"><?= icon('shield', 'size-5 text-blood-400') ?><?= $hour ?> uur</h2>
    <p class="mt-2 mb-4 text-ash"><?= $guard > 0 ? 'Dan ben je' : 'Je bent' ?> veilig tot <?= e($until) ?>.</p>
    <div class="mt-auto grid gap-2">
<?php if (!Bodyguard::fits($player, $hour)): ?>
      <p class="knop-slot"><?= icon('lock', 'size-4') ?>Hoogstens <?= num(config('straat.bodyguard.max_hours')) ?> uur op voorhand</p>
<?php else: ?>
<?php if ($player->cash >= $cash): ?>
      <form method="post" action="/lijfwacht" <?= $cash > 10000 ? 'data-confirm="Huur je een lijfwacht voor ' . $hour . ' uur en ' . cash($cash) . '?"' : '' ?>><?= csrf_field() ?><input type="hidden" name="uren" value="<?= $hour ?>"><input type="hidden" name="met" value="geld"><button class="knop w-full"><?= icon('banknote') ?> <?= cash($cash) ?></button></form>
<?php else: ?>
      <p class="knop-slot"><?= icon('lock', 'size-4') ?><span><?= cash($cash) ?><span class="block font-normal">Nog <?= cash($cash - $player->cash) ?> nodig</span></span></p>
<?php endif ?>
<?php if ($player->crystals >= $crystals): ?>
      <form method="post" action="/lijfwacht" data-confirm="Huur je een lijfwacht voor <?= $hour ?> uur en <?= num($crystals) ?> kristallen?"><?= csrf_field() ?><input type="hidden" name="uren" value="<?= $hour ?>"><input type="hidden" name="met" value="kristallen"><button class="knop-zacht w-full"><?= icon('gem') ?> <?= num($crystals) ?> kristallen</button></form>
<?php else: ?>
      <p class="knop-slot"><?= icon('lock', 'size-4') ?><span><?= num($crystals) ?> kristallen<span class="block font-normal">Nog <?= num($crystals - $player->crystals) ?> nodig</span></span></p>
<?php endif ?>
<?php endif ?>
    </div>
  </section>
<?php endforeach ?>
</div>
<p class="mt-4 text-sm text-ash">De prijs in geld hangt af van je level. Huur je er nog een, dan komt die tijd er gewoon bij.</p>
