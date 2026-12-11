<?php

/**
 * De blackjacktafel met de kaarten en wat je kan doen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

/**
 * @var array|null      $last vorige beurt
 * @var App\Game\Player $player
 */

use App\Game\Casino\Blackjack;

$hand = Blackjack::hand($player->id);
$playing = $hand !== null;
$mine = $hand['hand'] ?? $last['hand'] ?? [];
$bank = $hand['dealer'] ?? $last['dealer'] ?? [];
$good = ($last['type'] ?? '') === 'good';
$rows = [
    ['De bank', $bank, $playing ? Blackjack::points(array_slice($bank, 0, 1)) : Blackjack::points($bank), $playing],
    ['Jij', $mine, Blackjack::points($mine), false],
];
$text = $last['text'] ?? ($playing ? 'Je hebt ' . Blackjack::points($mine) . '. Nog een kaart of passen?' : 'Zet in en de kaarten worden gedeeld.');
?>
<div data-wacht="<?= $mine === [] ? 0 : 400 ?>">
  <div class="rounded-ui border-2 border-gold/50 bg-[#0d3320] p-3 sm:p-5 <?= $good ? 'winst' : '' ?>">
<?php foreach ($rows as $r => [$who, $cards, $points, $hidden]): ?>
    <div class="<?= $r > 0 ? 'mt-4' : '' ?>">
      <p class="flex items-baseline justify-between font-semibold"><span><?= $who ?></span><span class="tabular-nums"><?= $cards === [] ? '' : $points . ($hidden ? ' + ?' : '') ?></span></p>
      <div class="mt-2 flex min-h-24 flex-wrap gap-2">
<?php foreach ($cards as $c => $card): [$rank, $suit, $red] = Blackjack::face($card); ?>
<?php if ($hidden && $c === 1): ?>
        <span class="grid h-24 w-16 place-items-center rounded-ui border border-gold/60 bg-blood-700 text-gold"><?= icon('skull', 'size-7') ?><span class="sr-only">Gesloten kaart</span></span>
<?php else: ?>
        <span class="speelkaart flex h-24 w-16 flex-col justify-between rounded-ui bg-bone p-1.5 font-serif text-2xl leading-none font-bold <?= $red ? 'text-blood-600' : 'text-black' ?>" style="--wacht:<?= $c * .08 ?>s"><?= $rank ?><span class="self-end"><?= icon($suit, 'size-7') ?></span></span>
<?php endif ?>
<?php endforeach ?>
<?php if ($cards === []): ?>
        <span class="h-24 w-16 rounded-ui border-2 border-dashed border-white/25"></span><span class="h-24 w-16 rounded-ui border-2 border-dashed border-white/25"></span>
<?php endif ?>
      </div>
    </div>
<?php endforeach ?>
  </div>
  <p class="uitslag my-3 flex min-h-14 items-center justify-center text-center text-xl font-semibold <?= $good ? 'text-gold' : 'text-bone' ?>" role="status" aria-live="polite"><?= e($text) ?></p>
<?php if ($playing): ?>
  <form method="post" action="/casino/blackjack" data-casino data-hand class="grid grid-cols-2 gap-2 sm:grid-cols-3">
    <?= csrf_field() ?>
    <button class="knop !min-h-14" name="move" value="kaart">Kaart</button>
    <button class="knop-zacht !min-h-14" name="move" value="passen">Passen</button>
<?php if (count($mine) === 2 && $player->cash >= $hand['bet']): ?>
    <button class="knop-zacht col-span-2 !min-h-14 sm:col-span-1" name="move" value="verdubbelen">Verdubbel met <?= cash($hand['bet']) ?></button>
<?php endif ?>
  </form>
<?php endif ?>
</div>
