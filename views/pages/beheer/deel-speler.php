<?php

/**
 * Speler in een lijst van het beheer; de hele regel opent het dossier.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var array $row
 */

use App\Game\Admin\Dossier;
use App\Game\PlayerSearch;

$flags = Dossier::flags($row);
$roles = config('beheer.roles');
$isVip = $row['vip_until'] !== null && strtotime($row['vip_until']) > time();
?>
<li class="border-b border-coal-700 last:border-0">
  <a href="/beheer/speler/<?= (int) $row['id'] ?>" class="flex items-center gap-3 px-4 py-3 hover:bg-white/5">
    <img src="<?= e(avatar($row['avatar'])) ?>" alt="" class="size-11 shrink-0 rounded-full object-cover" loading="lazy">
    <span class="min-w-0 flex-1">
      <span class="flex flex-wrap items-center gap-x-2"><b class="text-white"><?= e($row['username']) ?></b><?= $isVip ? icon('crown', 'size-4 text-gold') : '' ?><?= $row['role'] !== 'member' ? '<span class="text-sm text-gold">' . e($roles[$row['role']]) . '</span>' : '' ?></span>
      <span class="block text-sm text-ash">Level <?= num($row['level']) ?>, <?= cash($row['wealth']) ?>, <?= e(lcfirst(PlayerSearch::seen($row['last_seen_at']))) ?></span>
<?php if ($flags !== []): ?>
      <span class="block text-sm font-semibold text-blood-400"><?= e(ucfirst(implode(', ', $flags))) ?></span>
<?php endif ?>
    </span>
    <?= icon('chevron-right', 'size-5 text-ash') ?>
  </a>
</li>
