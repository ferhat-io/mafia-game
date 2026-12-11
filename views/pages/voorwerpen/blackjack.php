<?php

/**
 * Blackjack.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

use App\Game\Casino\House;

$stand = (int) config('casino.blackjack.stand_on');
$rules = [
    ['Dichtst bij 21 wint', 'Je krijgt je inzet dubbel terug. Boven 21 ben je alles kwijt.'],
    ['Blackjack', 'Een aas met een kaart van 10 betaalt ' . number_format(config('casino.blackjack.natural'), 1, ',', '.') . ' keer je inzet.'],
    ['Verdubbelen', 'Na twee kaarten kan je je inzet verdubbelen. Je krijgt dan nog precies een kaart.'],
    ['De bank', "Neemt kaarten tot {$stand}. Bij gelijke punten krijg je je inzet terug."],
];
?>
<?= partial('pages/voorwerpen/deel-casino-kop', [
    'title' => 'Blackjack',
    'intro' => 'Kom dichter bij 21 dan de bank. Elke hand begint met een vers spel kaarten.',
    'tiles' => [['Hoogste inzet', cash(House::maxBet($player, 'blackjack'))], ['De bank stopt op', (string) $stand, 'spade']],
]) ?>
<div class="grid gap-5 md:grid-cols-[minmax(0,1fr)_18rem]">
  <section class="kaart-rood p-4 sm:p-6">
    <div class="group mx-auto max-w-xl">
      <div id="scherm" class="scroll-mt-32"><?= partial('pages/voorwerpen/scherm-blackjack', ['last' => $last, 'player' => $player]) ?></div>
      <form method="post" action="/casino/blackjack" data-casino class="group-has-[[data-hand]]:hidden">
        <?= csrf_field() ?><input type="hidden" name="move" value="delen">
        <?= partial('pages/voorwerpen/deel-inzet', ['player' => $player, 'game' => 'blackjack', 'bet' => $last['bet'] ?? null]) ?>
        <button class="knop mt-3 w-full !min-h-14 text-lg">Delen</button>
      </form>
    </div>
  </section>
  <section class="kaart overflow-hidden">
    <h2 class="kop kaart-kop">Zo speel <b>je</b></h2>
    <ul>
<?php foreach ($rules as [$name, $text]): ?>
      <li class="rij"><b class="block"><?= $name ?></b><span class="text-ash"><?= $text ?></span></li>
<?php endforeach ?>
    </ul>
  </section>
</div>
<script type="module" src="<?= asset('js/casino.js') ?>"></script>
