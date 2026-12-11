<?php

/**
 * Speler in de federale gevangenis.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

?>
<section class="kaart-rood mx-auto max-w-lg px-6 py-10 text-center">
  <?= icon('gavel', 'mx-auto size-12 text-blood-400') ?>
  <h1 class="mt-3 text-2xl font-semibold">Je zit in de federale gevangenis</h1>
  <p class="mt-1 text-bone/85">Reden: <?= e($player->fedJailReason) ?></p>
  <p class="mt-4 text-3xl font-bold"><?= countdown($player->fedSeconds) ?></p>
  <p class="mt-2 text-ash">Je kan niet spelen tot je straf erop zit.</p>
  <form method="post" action="/uitloggen" class="mt-5"><?= csrf_field() ?><button class="knop-zacht">Uitloggen</button></form>
</section>
