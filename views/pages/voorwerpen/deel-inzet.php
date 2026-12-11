<?php

/**
 * Inzet kiezen: veld met knoppen voor de helft en het meeste.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

/**
 * @var App\Game\Player $player
 * @var string          $game
 * @var int|null        $bet
 * @var bool|null       $compact op gsm alles op een rij
 */

use App\Game\Casino\House;

$top = max(1, min($player->cash, House::maxBet($player, $game)));
$start = max(1, min($top, $bet ?? max(10, intdiv($top, 10))));
?>
<label class="veld-label" for="bet">Jouw inzet, tot <?= cash(House::maxBet($player, $game)) ?></label>
<div class="grid gap-2 <?= empty($compact) ? 'grid-cols-2 sm:grid-cols-[minmax(0,1fr)_auto_auto]' : 'grid-cols-[minmax(0,1fr)_auto_auto]' ?>">
  <input class="veld <?= empty($compact) ? 'max-sm:col-span-2' : '' ?>" id="bet" name="bet" inputmode="numeric" value="<?= $start ?>" required autocomplete="off">
  <button type="button" class="knop-zacht !px-4" data-fill="bet:<?= max(1, intdiv($top, 2)) ?>">Helft</button>
  <button type="button" class="knop-zacht !px-4" data-fill="bet:<?= $top ?>">Max</button>
</div>
