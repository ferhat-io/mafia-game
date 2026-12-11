<?php

/**
 * Sterren van een bedrijf.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var int $stars 1 tot 5
 */

?>
<span class="inline-flex gap-0.5" role="img" aria-label="<?= $stars ?> van 5 sterren">
<?php for ($i = 1; $i <= 5; $i++): ?><?= icon('star', $i <= $stars ? 'size-4 text-gold' : 'size-4 text-coal-600') ?><?php endfor ?>
</span>
