<?php

/**
 * Lege lijst: uitleg en een volgende stap.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

/**
 * @var string      $icon
 * @var string      $text
 * @var string|null $href
 * @var string|null $label
 */
?>
<div class="kaart px-5 py-10 text-center">
  <?= icon($icon, 'mx-auto size-10 text-blood-400') ?>
  <p class="mx-auto mt-3 max-w-sm text-ash"><?= e($text) ?></p>
<?php if (!empty($href)): ?>
  <a href="<?= e($href) ?>" class="knop mt-4"><?= e($label) ?></a>
<?php endif ?>
</div>
