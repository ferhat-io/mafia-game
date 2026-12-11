<?php

/**
 * Tabbladen binnen een onderdeel.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

/** @var list<array{0: string, 1: string}> $tabs label en pad */
?>
<nav class="geen-balk -mx-4 mb-4 flex gap-2 overflow-x-auto px-4 lg:mx-0 lg:flex-wrap lg:px-0" aria-label="Onderdelen">
<?php foreach ($tabs as [$label, $href]): $on = $href === App\Core\View::path(); ?>
  <a href="<?= e($href) ?>" <?= $on ? 'aria-current="page"' : '' ?> class="tab"><?= e($label) ?></a>
<?php endforeach ?>
</nav>
