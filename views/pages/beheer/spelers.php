<?php

/**
 * Spelers zoeken in het beheer.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player $player
 * @var list<array> $rows
 * @var App\Core\Pager $pager
 * @var string $name
 * @var string $filter
 */

use App\Game\Admin\{Dossier, Rights};

?>
<?= partial('partials/page-head', ['title' => 'Spelers', 'intro' => 'Zoek een speler en open zijn dossier.']) ?>
<form method="get" action="/beheer/spelers" class="kaart mb-4 grid gap-3 p-4 sm:grid-cols-[minmax(0,1fr)_13rem_auto] sm:items-end">
  <div><label class="veld-label" for="naam"><?= Rights::can($player, 'edit') ? 'Naam of e-mail' : 'Naam' ?></label><input class="veld" id="naam" name="naam" autocomplete="off" autocapitalize="off" value="<?= e($name) ?>"></div>
  <div><label class="veld-label" for="toon">Toon</label>
    <select class="veld" id="toon" name="toon">
<?php foreach (Dossier::FILTERS as $key => [$label]): ?>
      <option value="<?= $key ?>" <?= $key === $filter ? 'selected' : '' ?>><?= $label ?></option>
<?php endforeach ?>
    </select>
  </div>
  <button class="knop"><?= icon('search', 'size-4') ?> Zoeken</button>
</form>
<?php if ($rows === []): ?>
<?= partial('partials/empty', ['icon' => 'search', 'text' => 'Niemand gevonden.', 'href' => '/beheer/spelers', 'label' => 'Toon iedereen']) ?>
<?php else: ?>
<p class="mb-2 text-sm text-ash"><?= num($pager->total) ?> <?= $pager->total === 1 ? 'speler' : 'spelers' ?></p>
<ul class="kaart overflow-hidden">
<?php foreach ($rows as $row): ?>
  <?= partial('pages/beheer/deel-speler', ['row' => $row]) ?>
<?php endforeach ?>
</ul>
<?= $pager->links() ?>
<?php endif ?>
<div class="mt-4 flex flex-wrap gap-2">
  <a href="/beheer/ip" class="knop-zacht max-sm:w-full"><?= icon('map-pin', 'size-4') ?> Zoeken op IP-adres</a>
<?php if (Rights::can($player, 'edit')): ?>
  <a href="/beheer/spelers/nieuw" class="knop-zacht max-sm:w-full"><?= icon('user-plus', 'size-4') ?> Nieuw account</a>
<?php endif ?>
</div>
