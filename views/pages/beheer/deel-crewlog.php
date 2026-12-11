<?php

/**
 * Acties van de crew.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var list<array> $logs
 */

use App\Game\Admin\StaffLog;

?>
<ul>
<?php foreach ($logs as $log): ?>
  <li class="rij flex items-start gap-3">
    <?= icon(StaffLog::KINDS[$log['kind']][1] ?? 'shield', 'mt-1 size-4 text-blood-400') ?>
    <p class="min-w-0 flex-1 break-words"><b class="text-white"><?= e($log['staff_name']) ?></b> <?= e($log['message']) ?><span class="block text-sm text-ash"><?= day($log['created_at']) ?></span></p>
  </li>
<?php endforeach ?>
</ul>
