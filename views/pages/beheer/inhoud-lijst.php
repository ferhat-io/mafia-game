<?php

/**
 * Lijst van een soort spelinhoud.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Admin\Sheet $sheet
 * @var array<string, list<array>> $groups
 * @var string $search
 */

$total = array_sum(array_map(count(...), $groups));
?>
<?= partial('partials/page-head', ['title' => $sheet->title, 'intro' => $sheet->intro]) ?>
<div class="mb-4 flex flex-wrap gap-2">
  <a href="/beheer/inhoud" class="knop-zacht"><?= icon('arrow-left', 'size-4') ?> Spelinhoud</a>
  <a href="/beheer/inhoud/<?= $sheet->key ?>/nieuw" class="knop max-sm:flex-1"><?= icon('plus', 'size-4') ?> Toevoegen</a>
<?php if ($search !== '' || $total > 12): ?>
  <form method="get" class="flex gap-2 max-sm:w-full sm:ml-auto"><label class="sr-only" for="zoek">Zoeken</label><input class="veld" id="zoek" name="zoek" value="<?= e($search) ?>" placeholder="Zoeken op naam" autocomplete="off"><button class="knop-zacht px-4" aria-label="Zoeken"><?= icon('search', 'size-4') ?></button></form>
<?php endif ?>
</div>
<?php if ($total === 0): ?>
<?= partial('partials/empty', ['icon' => $sheet->icon, 'text' => $search === '' ? 'Er is nog niets. Voeg het eerste toe.' : 'Niets gevonden met die naam.']) ?>
<?php endif ?>
<?php foreach ($groups as $head => $rows): ?>
<section class="kaart mb-4 overflow-hidden">
<?php if ($head !== ''): ?>
  <h2 class="kaart-kop"><?= e($head) ?></h2>
<?php endif ?>
  <ul class="sm:grid sm:grid-cols-2">
<?php foreach ($rows as $row): ?>
    <li class="border-b border-coal-700 max-sm:last:border-0">
      <a href="/beheer/inhoud/<?= $sheet->key ?>/<?= (int) $row['id'] ?>" class="flex h-full items-center gap-3 px-4 py-3 hover:bg-white/5">
        <?= icon($row['icon'] ?? $sheet->icon, 'size-5 text-blood-400') ?>
        <span class="min-w-0 flex-1"><b class="block break-words text-white"><?= e($row['name']) ?></b><span class="block text-sm break-words text-ash"><?= e($sheet->line($row)) ?></span></span>
        <?= icon('chevron-right', 'size-5 text-ash') ?>
      </a>
    </li>
<?php endforeach ?>
  </ul>
</section>
<?php endforeach ?>
