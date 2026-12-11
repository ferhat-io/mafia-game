<?php

/**
 * Layout buiten het spel: verhaal, contact, wachtwoord vergeten.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

?>
<div class="rook flex min-h-dvh flex-col">
  <header class="mx-auto flex w-full max-w-5xl items-center justify-between gap-3 px-5 py-4">
    <a href="/"><?= partial('partials/logo', ['size' => 'text-2xl sm:text-4xl']) ?></a>
    <nav class="flex items-center gap-3" aria-label="Hoofdmenu"><a href="/?inloggen" class="knop-zacht !min-h-10 !px-4"><?= icon('log-in', 'size-4') ?> Inloggen</a><a href="/?meedoen" class="knop !min-h-10 !px-4 max-sm:hidden">Speel gratis</a></nav>
  </header>
  <main class="mx-auto w-full max-w-5xl flex-1 px-5 py-6">
    <?= partial('partials/flash', ['flash' => $flash]) ?>
    <?= $body ?>
  </main>
  <footer class="border-t border-blood-700 bg-black px-4 py-4"><?= partial('partials/footer-links') ?><?= partial('partials/credit') ?></footer>
</div>
