<?php

/**
 * Bladeren door een lange lijst.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

/** @var App\Core\Pager $pager */
?>
<nav class="mt-4 flex items-center justify-center gap-3" aria-label="Bladeren">
<?php if ($pager->page > 1): ?><a href="<?= e($pager->url($pager->page - 1)) ?>" class="knop-zacht"><?= icon('chevron-left', 'size-4') ?> Vorige</a><?php endif ?>
  <span class="text-sm text-ash">Pagina <?= $pager->page ?> van <?= $pager->pages ?></span>
<?php if ($pager->page < $pager->pages): ?><a href="<?= e($pager->url($pager->page + 1)) ?>" class="knop-zacht">Volgende <?= icon('chevron-right', 'size-4') ?></a><?php endif ?>
</nav>
