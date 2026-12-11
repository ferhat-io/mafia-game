<?php

/**
 * Een logboek met filters.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Admin\LogBook $log
 * @var array<string, App\Game\Admin\LogBook> $books
 * @var list<array> $rows
 * @var App\Core\Pager $pager
 * @var string $name
 * @var string $kind
 * @var int $days
 */

use App\Game\Admin\LogBook;

?>
<?= partial('partials/page-head', ['title' => 'Logboek: ' . lcfirst($log->label), 'intro' => $log->intro]) ?>
<?= partial('partials/tabs', ['tabs' => array_map(static fn (LogBook $b): array => [$b->label, "/beheer/logboek/{$b->key}"], array_values($books))]) ?>
<form method="get" class="kaart mb-4 grid gap-3 p-4 sm:grid-cols-[repeat(auto-fit,minmax(9rem,1fr))] sm:items-end">
  <div><label class="veld-label" for="naam"><?= e($log->search) ?></label><input class="veld" id="naam" name="naam" autocomplete="off" autocapitalize="off" value="<?= e($name) ?>"></div>
<?php if ($log->kinds !== []): ?>
  <div><label class="veld-label" for="soort">Soort</label>
    <select class="veld" id="soort" name="soort">
      <option value="">Alles</option>
<?php foreach ($log->kinds as $key => $label): ?>
      <option value="<?= e($key) ?>" <?= (string) $key === $kind ? 'selected' : '' ?>><?= e($label) ?></option>
<?php endforeach ?>
    </select>
  </div>
<?php endif ?>
  <div><label class="veld-label" for="dagen">Periode</label>
    <select class="veld" id="dagen" name="dagen">
<?php foreach (LogBook::PERIODS as $key => $label): ?>
      <option value="<?= $key ?>" <?= $key === $days ? 'selected' : '' ?>><?= $label ?></option>
<?php endforeach ?>
    </select>
  </div>
  <button class="knop"><?= icon('filter', 'size-4') ?> Filteren</button>
</form>
<?php if ($rows === []): ?>
<?= partial('partials/empty', ['icon' => $log->icon, 'text' => 'Niets gevonden. Kies een langere periode of een andere naam.']) ?>
<?php else: ?>
<p class="mb-2 text-sm text-ash"><?= num($pager->total) ?> <?= $pager->total === 1 ? 'regel' : 'regels' ?></p>
<section class="kaart overflow-hidden"><?= partial('pages/beheer/deel-logregels', ['rows' => $rows]) ?></section>
<?= $pager->links() ?>
<?php endif ?>
