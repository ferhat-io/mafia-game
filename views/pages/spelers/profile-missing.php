<?php

/**
 * Er is geen speler met deze naam.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

?>
<section class="kaart-rood mx-auto max-w-lg px-6 py-10 text-center">
  <?= icon('user-x', 'mx-auto size-12 text-blood-400') ?>
  <h1 class="mt-3 text-2xl font-semibold break-words"><?= e(mb_substr($name, 0, 30)) ?> woont hier niet</h1>
  <p class="mt-1 text-bone/85">Er is geen speler met deze naam. Kijk of je hem goed schreef, of zoek hem op.</p>
  <a href="/spelers?naam=<?= e(rawurlencode(mb_substr($name, 0, 20))) ?>" class="knop mt-5"><?= icon('search') ?> Speler zoeken</a>
</section>
