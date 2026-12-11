<?php

/**
 * Links onderaan de pagina.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

?>
<nav class="mb-2 flex flex-wrap justify-center gap-x-5 gap-y-1 text-sm" aria-label="Meer">
<?php foreach (['Het verhaal' => '/verhaal', 'Regels' => '/regels', 'Hulp' => '/hulp', 'Contact' => '/contact'] as $label => $href): ?>
  <a href="<?= $href ?>" class="py-1 text-ash hover:text-white hover:underline"><?= $label ?></a>
<?php endforeach ?>
</nav>
