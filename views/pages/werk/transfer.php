<?php

/**
 * Geld en kristallen sturen naar een speler.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player $to
 * @var list<array>     $recent
 */

use App\Game\MoneyTransfer;

$kinds = [
    ['cash', 'Geld sturen', 'banknote', $player->cash, 'Bedrag', 'Je hebt geen geld op zak'],
    ['crystals', 'Kristallen sturen', 'gem', $player->crystals, 'Aantal', 'Je hebt geen kristallen'],
];
?>
<?= partial('partials/page-head', [
    'title' => "Stuur naar {$to->name}",
    'intro' => "{$to->name} krijgt het meteen. Terughalen kan niet.",
    'image' => 'straat',
    'tiles' => [['Op zak', cash($player->cash), 'wallet'], ['Kristallen', num($player->crystals), 'gem']],
]) ?>
<div class="grid gap-4 md:grid-cols-2">
<?php foreach ($kinds as [$kind, $label, $icon, $have, $field, $empty]): ?>
  <section class="kaart overflow-hidden">
    <h2 class="kaart-kop flex items-center gap-2.5"><?= icon($icon, 'size-5 text-blood-400') ?><?= $label ?></h2>
    <div class="p-4">
<?php if ($have > 0): ?>
      <form method="post" action="/overmaken/<?= e(rawurlencode($to->name)) ?>" class="grid gap-2" data-confirm="Geef je dit aan <?= e($to->name) ?>? Je kan het niet terughalen.">
        <?= csrf_field() ?>
        <input type="hidden" name="kind" value="<?= $kind ?>">
        <label class="sr-only" for="veld-<?= $kind ?>"><?= $field ?></label>
        <div class="grid grid-cols-[1fr_auto] gap-2"><input class="veld" id="veld-<?= $kind ?>" name="amount" inputmode="numeric" autocomplete="off" placeholder="<?= $field ?>" required><button type="button" class="knop-zacht" data-fill="amount:<?= $have ?>">Alles</button></div>
        <button class="knop"><?= $label ?></button>
      </form>
<?php else: ?>
      <p class="knop-slot w-full"><?= icon('lock', 'size-4') ?><?= $empty ?></p>
<?php endif ?>
    </div>
  </section>
<?php endforeach ?>
</div>
<?php if ($recent !== []): ?>
<section class="kaart mt-4 overflow-hidden">
  <h2 class="kop kaart-kop">Laatst <b>verstuurd</b></h2>
  <ul>
<?php foreach ($recent as $row): ?>
    <li class="rij flex items-center gap-3">
      <?= icon($row['kind'] === 'cash' ? 'banknote' : 'gem', 'size-4 text-ash') ?>
      <span class="min-w-0 flex-1">Naar <?= player_link($row['username']) ?><span class="block text-sm text-ash"><?= day($row['created_at']) ?></span></span>
      <b class="tabular-nums"><?= MoneyTransfer::text($row['kind'], (int) $row['amount']) ?></b>
    </li>
<?php endforeach ?>
  </ul>
</section>
<?php endif ?>
