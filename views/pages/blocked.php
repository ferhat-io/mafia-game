<?php

/**
 * Pagina die nu niet kan omdat de speler vastzit, gewond is of reist.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

/** @var array{text: string, reason: string, icon: string, seconds: int} $blocked */
?>
<section class="kaart-rood mx-auto max-w-lg px-6 py-10 text-center">
  <?= icon($blocked['icon'], 'mx-auto size-12 text-blood-400') ?>
  <h1 class="mt-3 text-2xl font-semibold"><?= e($blocked['text']) ?></h1>
  <p class="mt-1 text-bone/85"><?= e($blocked['reason']) ?></p>
  <p class="mt-4 text-3xl font-bold"><?= countdown($blocked['seconds']) ?></p>
  <p class="mt-2 text-ash">Deze plek gaat daarna weer open. Intussen kan je je post lezen of met anderen praten.</p>
  <div class="mt-5 flex flex-wrap justify-center gap-3">
<?php if ($blocked['icon'] !== 'plane'): ?>
    <a href="<?= $blocked['icon'] === 'lock' ? '/gevangenis' : '/ziekenhuis' ?>" class="knop"><?= icon('door-open') ?> <?= $blocked['icon'] === 'lock' ? 'Naar de gevangenis' : 'Naar het ziekenhuis' ?></a>
<?php endif ?>
    <a href="/postvak" class="knop-zacht"><?= icon('mail') ?> Postvak</a><a href="/forum" class="knop-zacht"><?= icon('messages-square') ?> Forum</a></div>
</section>
