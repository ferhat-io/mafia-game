<?php

/**
 * Titelblok van de krant.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

$days = ['zondag', 'maandag', 'dinsdag', 'woensdag', 'donderdag', 'vrijdag', 'zaterdag'];
$months = ['januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december'];
?>
<header class="border-b-4 border-double border-black/80 pb-3 text-center">
  <p class="font-serif text-4xl font-black tracking-tight sm:text-6xl"><?= e(config('gemeenschap.paper_name')) ?></p>
  <p class="mt-2 border-t border-black/60 pt-2 font-serif text-sm italic"><?= ucfirst($days[(int) date('w')]) ?> <?= date('j') ?> <?= $months[(int) date('n') - 1] ?> <?= date('Y') ?>. Alles wat de stad liever verzwijgt.</p>
</header>
