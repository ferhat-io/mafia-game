<?php

/**
 * Ranglijst van bendes.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var list<array> $rows
 * @var int|null    $place plaats van je eigen bende
 * @var int         $total
 */

?>
<?= partial('pages/spelers/parts/ranking-head', ['intro' => 'De bendes met het meeste respect. Dat win je met aanslagen en oorlogen.', 'tiles' => [
    ['Bendes', num($total), 'flag'],
    ['Jouw plaats', $place === null ? 'Geen bende' : num($place), 'medal'],
]]) ?>
<?php if ($rows === []): ?>
<?= partial('partials/empty', ['icon' => 'flag', 'text' => 'Er zijn nog geen bendes. Richt jij de eerste op?', 'href' => '/bendes', 'label' => 'Naar de bendes']) ?>
<?php else: ?>
<section class="kaart overflow-hidden">
  <h2 class="kop kaart-kop">De <b>top <?= (int) config('spelers.top_size') ?></b></h2>
  <ol>
<?php foreach ($rows as $i => $row): ?>
    <li class="border-b border-coal-700 last:border-0 <?= (int) $row['id'] === $player->gangId ? 'bg-blood-900' : '' ?>">
      <a href="/bende/<?= (int) $row['id'] ?>" class="flex items-center gap-3 px-4 py-3 hover:bg-white/5">
        <b class="w-7 shrink-0 text-center font-serif text-xl <?= match ($i) { 0 => 'text-gold', 1 => 'text-bone', 2 => 'text-blood-400', default => 'text-ash' } ?>"><?= $i + 1 ?></b>
        <span class="min-w-0 flex-1"><b class="block truncate text-white"><?= e($row['name']) ?><?= $row['tag'] !== '' ? ' <span class="text-sm font-normal text-ash">[' . e($row['tag']) . ']</span>' : '' ?></b><span class="block text-sm text-ash"><?= num($row['members']) ?> <?= (int) $row['members'] === 1 ? 'lid' : 'leden' ?></span></span>
        <span class="shrink-0 text-sm font-semibold text-gold"><?= num($row['respect']) ?> respect</span>
      </a>
    </li>
<?php endforeach ?>
  </ol>
</section>
<?php endif ?>
