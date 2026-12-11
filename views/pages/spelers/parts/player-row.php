<?php

/**
 * Speler als regel in een lijst, hele regel klikbaar.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var array       $row   gegevens van PlayerSearch::ROW
 * @var int|null    $place plaats in een ranglijst
 * @var string|null $value cijfer in een ranglijst, in plaats van wanneer hij er laatst was
 * @var bool|null   $mine  de speler zelf
 */

use App\Game\PlayerSearch;

$online = PlayerSearch::isOnline($row['last_seen_at']);
$right = $value ?? PlayerSearch::seen($row['last_seen_at']);
$rightColor = isset($value) ? 'font-semibold text-gold' : ($online ? 'text-money' : 'text-ash');
?>
<li class="border-b border-coal-700 last:border-0 <?= !empty($mine) ? 'bg-blood-900' : '' ?>">
  <a href="<?= e(profile_url($row['username'])) ?>" class="flex items-center gap-3 px-4 py-3 hover:bg-white/5">
<?php if (isset($place)): ?>
    <b class="w-7 shrink-0 text-center font-serif text-xl <?= match ($place) { 1 => 'text-gold', 2 => 'text-bone', 3 => 'text-blood-400', default => 'text-ash' } ?>"><?= num($place) ?></b>
<?php endif ?>
    <span class="relative shrink-0">
      <img src="<?= e(avatar($row['avatar'])) ?>" alt="" class="size-12 rounded-full object-cover" loading="lazy">
<?php if ($online): ?>
      <span class="absolute right-0 bottom-0 size-3.5 rounded-full border-2 border-coal-900 bg-money"></span>
<?php endif ?>
    </span>
    <span class="min-w-0 flex-1">
      <span class="flex items-center gap-1.5"><b class="truncate text-white"><?= e($row['username']) ?></b><?= $row['vip_until'] !== null && strtotime($row['vip_until']) > time() ? icon('crown', 'size-4 text-gold') : '' ?><?= !empty($row['tag']) ? '<span class="text-sm whitespace-nowrap text-ash">[' . e($row['tag']) . ']</span>' : '' ?></span>
      <span class="block text-sm text-ash"><?= isset($value) && str_starts_with($value, 'Level') ? '' : 'Level ' . num($row['level']) . ', ' ?><?= e($row['city']) ?><?= isset($value) ? '' : ', ' . cash($row['cash']) ?></span>
<?php if ($right !== ''): ?>
      <span class="block text-sm sm:hidden <?= $rightColor ?>"><?= e($right) ?></span>
<?php endif ?>
    </span>
<?php if ($right !== ''): ?>
    <span class="shrink-0 text-sm max-sm:hidden <?= $rightColor ?>"><?= e($right) ?></span>
<?php endif ?>
  </a>
</li>
