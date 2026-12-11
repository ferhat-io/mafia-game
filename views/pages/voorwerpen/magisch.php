<?php

/**
 * Magische kasten.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

use App\Game\Casino\MagicSlots;

$wins = config('casino.magic.wins');
?>
<?= partial('pages/voorwerpen/deel-casino-kop', [
    'title' => 'Magische kasten',
    'intro' => 'Wat spelers verliezen, gaat in de pot. Wie ' . implode(', ', array_slice($wins, 0, -1)) . ' of ' . end($wins) . ' draait, krijgt de hele pot.',
    'tiles' => [['Kans op de pot', '1 op ' . num(MagicSlots::oneIn()), 'dices'], ['Van elke inzet naar de pot', round(config('casino.magic.pot_share') * 100) . '%', 'piggy-bank']],
]) ?>
<div id="scherm" class="scroll-mt-32"><?= partial('pages/voorwerpen/scherm-magisch', ['last' => $last, 'player' => $player]) ?></div>
<script type="module" src="<?= asset('js/casino.js') ?>"></script>
