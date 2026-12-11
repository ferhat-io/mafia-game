<?php

/**
 * Waarschuwing met aftelling als de speler vastzit.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player $player
 */

?>
<?php if ($player->blocked !== null): $b = $player->blocked; ?>
<div class="mb-4 flex items-start gap-3 rounded-ui border border-blood-500 bg-blood-900/80 px-4 py-3">
  <?= icon($b['icon'], 'mt-0.5 size-5 text-blood-400') ?>
  <p class="min-w-0"><?= e($b['text']) ?><?= $b['reason'] !== '' ? ': ' . e(lcfirst($b['reason'])) : '' ?>. Nog <b class="text-white"><?= countdown($b['seconds']) ?></b>.</p>
</div>
<?php endif ?>
