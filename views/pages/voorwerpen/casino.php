<?php

/**
 * Overzicht van het casino.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

use App\Game\Casino\{House, MagicSlots, Slots};

$today = House::today($player->id);
$games = [
    ['Gokkast', 'cherry', '/casino/gokkast', 'Drie rollen, een hendel. Je wint ' . round(Slots::odds()['won'] * 100) . ' van de 100 keer iets.', 'Inzet tot ' . cash(House::maxBet($player, 'gokkast'))],
    ['Roulette', 'circle-dot', '/casino/roulette', 'Kies een getal, een kleur of een vak. Een getal betaalt ' . config('casino.roulette.number') . ' keer je inzet.', 'Inzet tot ' . cash(House::maxBet($player, 'roulette'))],
    ['Blackjack', 'spade', '/casino/blackjack', 'Kom dichter bij 21 dan de bank, zonder erover te gaan.', 'Inzet tot ' . cash(House::maxBet($player, 'blackjack'))],
    ['Magische kasten', 'crown', '/casino/magisch', 'Alle spelers vullen dezelfde pot. Een van hen wint alles, 1 keer op ' . MagicSlots::oneIn() . '.', 'Grootste pot ' . cash($pot)],
    ['Geluksdoos', 'gift', '/casino/geluksdoos', 'Een man in een steegje verkoopt dozen voor ' . cash(config('casino.box.price')) . '. Geld, kristallen, iets zeldzaams of niets.', $boxes === 0 ? 'Morgen weer' : "Vandaag nog {$boxes}"],
];
?>
<?= partial('partials/page-head', [
    'title' => 'Casino',
    'intro' => 'Speel met verstand. Het huis wint altijd een beetje.',
    'image' => 'casino',
    'tiles' => [['Vandaag gespeeld', num($today['plays']) . ' keer', 'dices'], ['Stand van vandaag', House::balance($player->id)]],
]) ?>
<ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-6">
<?php foreach ($games as [$name, $icon, $href, $text, $info]): ?>
  <li class="kaart flex flex-col p-5 max-lg:last:col-span-full lg:col-span-2 lg:nth-4:col-span-3 lg:nth-5:col-span-3">
    <div class="flex items-center gap-3"><span class="grid size-14 shrink-0 place-items-center rounded-ui bg-blood-900 text-gold"><?= icon($icon, 'size-8') ?></span><h2 class="text-xl font-semibold"><?= $name ?></h2></div>
    <p class="mt-3 text-bone/85"><?= e($text) ?></p>
    <p class="mt-2 font-semibold text-gold"><?= e($info) ?></p>
    <div class="mt-auto pt-4"><a href="<?= $href ?>" class="knop w-full">Spelen</a></div>
  </li>
<?php endforeach ?>
</ul>
