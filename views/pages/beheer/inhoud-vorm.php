<?php

/**
 * Spelinhoud toevoegen of wijzigen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Admin\Sheet $sheet
 * @var array|null $row
 */

$path = "/beheer/inhoud/{$sheet->key}/" . ($row === null ? 'nieuw' : (int) $row['id']);
$ties = $row === null ? [] : $sheet->ties($row);
$lost = $row === null ? null : $sheet->lost($row);
?>
<?= partial('partials/page-head', ['title' => $row === null ? 'Nieuw: ' . $sheet->noun() : $row['name'], 'intro' => $row === null ? $sheet->intro : $sheet->line($row)]) ?>
<div class="mb-4"><a href="/beheer/inhoud/<?= $sheet->key ?>" class="knop-zacht"><?= icon('arrow-left', 'size-4') ?> <?= e($sheet->title) ?></a></div>
<form method="post" action="<?= e($path) ?>" class="kaart grid grid-cols-[minmax(0,1fr)] gap-4 p-5 sm:grid-cols-2" novalidate>
  <?= csrf_field() ?><input type="hidden" name="kept" value="1">
<?php foreach ($sheet->fields as $field): ?>
<?php if ($row === null || !$field->once): ?>
  <?= partial('pages/beheer/deel-veld', ['field' => $field, 'value' => $row[$field->name] ?? null]) ?>
<?php endif ?>
<?php endforeach ?>
<?php if ($sheet->panel !== ''): ?>
  <?= partial("pages/beheer/{$sheet->panel}", ['row' => $row]) ?>
<?php endif ?>
  <div class="sm:col-span-full"><button class="knop max-sm:w-full"><?= icon('save', 'size-4') ?> Bewaren</button></div>
</form>
<?php if ($row !== null): ?>
<section class="kaart mt-4 p-5" id="verwijderen">
  <h2 class="kop text-xl"><?= e($row['name']) ?> <b>verwijderen</b></h2>
<?php if ($ties !== []): ?>
  <p class="mt-1 text-bone/85"><?= e(implode(' ', $ties)) ?></p>
  <p class="knop-slot mt-4 max-sm:w-full"><?= icon('lock', 'size-4') ?>Er hangt nog iets aan vast</p>
<?php else: ?>
  <form method="post" action="<?= e($path) ?>/verwijderen" class="mt-2 grid gap-3" data-confirm="Verwijder je <?= e($row['name']) ?> uit het spel? Dat kan je niet terugdraaien."><?= csrf_field() ?>
<?php if ($lost !== null): ?>
    <label class="flex min-h-11 items-start gap-3 py-1"><input type="checkbox" name="accept" value="1" required class="mt-0.5 size-5 shrink-0 scheme-dark accent-blood-500"><span>Dit mag mee verdwijnen: <?= e($lost) ?></span></label>
<?php endif ?>
    <div><button class="knop-zacht max-sm:w-full"><?= icon('trash-2', 'size-4') ?> Verwijderen</button></div>
  </form>
<?php endif ?>
</section>
<?php endif ?>
