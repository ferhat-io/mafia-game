<?php

/**
 * Kader van het beheer: eigen menu links, het scherm rechts.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player $player
 * @var string $screen
 * @var int $open
 * @var array $inner
 */

?>
<link rel="stylesheet" href="<?= asset('css/beheer.css') ?>">
<div class="beheer grid grid-cols-[minmax(0,1fr)] items-start gap-x-5 lg:grid-cols-[11.5rem_minmax(0,1fr)]">
  <?= partial('pages/beheer/deel-menu', ['player' => $player, 'open' => $open]) ?>
  <div class="min-w-0"><?= partial("pages/beheer/{$screen}", $inner + ['player' => $player]) ?></div>
</div>
<script type="module" src="<?= asset('js/beheer.js') ?>"></script>
