<?php

/**
 * Regels uit een logboek.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var list<array{icon: string, html: string, small: string, date: string}> $rows
 */

?>
<ul>
<?php foreach ($rows as $row): ?>
  <li class="rij flex items-start gap-3">
    <?= icon($row['icon'], 'mt-1 size-4 text-blood-400') ?>
    <div class="min-w-0 flex-1 break-words"><?= $row['html'] ?><p class="text-sm text-ash"><?= day($row['date']) ?><?= $row['small'] === '' ? '' : ', ' . e($row['small']) ?></p></div>
  </li>
<?php endforeach ?>
</ul>
