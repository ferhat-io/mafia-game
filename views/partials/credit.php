<?php

/**
 * Voetregel met de vermelding van ferhat.io.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

?>
<p class="flex flex-wrap items-baseline justify-center gap-x-2 gap-y-1 text-sm text-ash">
  <span>© <?= date('Y') ?> <?= e(config('name')) ?></span>
  <span aria-hidden="true">·</span>
  <?= partial('partials/vermelding') ?>
</p>
